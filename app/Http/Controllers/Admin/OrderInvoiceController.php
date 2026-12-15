<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderStatusSchedulerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;

class OrderInvoiceController extends Controller
{
    public function download(Request $request, Order $order): Response
    {
        $this->authorizeAccess();

        $order->load(['items', 'payments']);

        $format = $request->query('format');

        if ($format !== 'pdf') {
            return response()->view('filament.invoices.order', array_merge($this->invoiceData($order), ['autoPrint' => true]), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        $pdf = $this->renderOrderPdf($order);
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"invoice-{$order->number}.pdf\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function downloadSelected(Request $request): Response|BinaryFileResponse
    {
        $this->authorizeAccess();

        $data = $request->validate([
            'orders' => ['required', 'array', 'min:1', 'max:100'],
            'orders.*' => ['required', 'integer', 'distinct', 'exists:orders,id'],
        ]);
        $orders = Order::query()->with(['items', 'payments'])->whereKey($data['orders'])->get();

        abort_if($orders->count() !== count($data['orders']), 404);

        if ($request->query('format') !== 'pdf') {
            $chunks = [];
            foreach ($orders as $index => $order) {
                $html = view('filament.invoices.order', array_merge(
                    $this->invoiceData($order),
                    ['autoPrint' => $index === $orders->count() - 1]
                ))->render();
                $chunks[] = '<div style="'.($index < $orders->count() - 1 ? 'page-break-after: always; break-after: page;' : '').'">'.$html.'</div>';
            }

            return response(implode("\n", $chunks), 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]);
        }

        $archivePath = tempnam(sys_get_temp_dir(), 'shestyle-invoices-');
        abort_if($archivePath === false, 500, 'Unable to prepare the invoice download.');

        $archive = new \ZipArchive;
        abort_unless($archive->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true, 500, 'Unable to create the invoice archive.');

        foreach ($orders as $order) {
            $pdf = $this->renderOrderPdf($order);
            $archive->addFromString('invoice-'.$order->number.'.pdf', $pdf);
        }

        $archive->close();

        return response()->download($archivePath, 'shestyle-invoices-'.now()->format('Ymd-His').'.zip')->deleteFileAfterSend(true);
    }

    public function renderOrderPdf(Order $order): string
    {
        $html = view('filament.invoices.order', $this->invoiceData($order))->render();

        return $this->htmlToPdf($html);
    }

    protected function htmlToPdf(string $html): string
    {
        $chromeBinary = $this->findChromeBinary();
        abort_if(! $chromeBinary, 500, 'Unable to generate PDF invoice: Chrome binary was not found on this system.');

        $tempHtml = tempnam(sys_get_temp_dir(), 'shestyle-inv-').'.html';
        $tempPdf = tempnam(sys_get_temp_dir(), 'shestyle-pdf-').'.pdf';

        try {
            $html = $this->inlineLocalImages($html);
            file_put_contents($tempHtml, $html);

            $process = new Process([
                $chromeBinary,
                '--headless=new',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--no-pdf-header-footer',
                '--run-all-compositor-stages-before-draw',
                '--virtual-time-budget=5000',
                "--print-to-pdf={$tempPdf}",
                $tempHtml,
            ]);

            $process->setTimeout(60);
            $process->run();

            if (! $process->isSuccessful() || ! file_exists($tempPdf) || filesize($tempPdf) === 0) {
                logger()->error('Chrome PDF invoice generation failed', [
                    'exit_code' => $process->getExitCode(),
                    'error' => $process->getErrorOutput(),
                ]);
                abort(500, 'Failed to generate PDF invoice.');
            }

            return (string) file_get_contents($tempPdf);
        } finally {
            if (file_exists($tempHtml)) {
                @unlink($tempHtml);
            }
            if (file_exists($tempPdf)) {
                @unlink($tempPdf);
            }
        }
    }

    protected function inlineLocalImages(string $html): string
    {
        return (string) preg_replace_callback(
            '/(src=["\'])(https?:\/\/(?:127\.0\.0\.1|localhost)(?::\d+)?)?(\/storage\/[^"\']+)(["\'])/i',
            function (array $matches): string {
                $relativePath = ltrim($matches[3], '/');
                $publicPath = public_path($relativePath);

                if (! is_file($publicPath)) {
                    return $matches[0];
                }

                $mime = mime_content_type($publicPath) ?: 'image/png';
                $data = base64_encode((string) file_get_contents($publicPath));

                return $matches[1]."data:{$mime};base64,{$data}".$matches[4];
            },
            $html
        );
    }

    protected function findChromeBinary(): ?string
    {
        $candidates = [
            config('shestyle.chrome_path'),
            env('CHROME_PATH'),
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/snap/bin/chromium',
        ];

        foreach ($candidates as $candidate) {
            if (! empty($candidate) && is_string($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        $systemPath = trim((string) shell_exec('which google-chrome 2>/dev/null || which chromium 2>/dev/null'));
        if (! empty($systemPath) && is_executable($systemPath)) {
            return $systemPath;
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function invoiceData(Order $order): array
    {
        $scheduler = app(OrderStatusSchedulerService::class);
        $deliveryDays = $scheduler->configuredDeliveryDays() ?? 6;
        $estimatedDelivery = ($order->placed_at ?? $order->created_at)->copy()->addDays($deliveryDays)->format('d F Y');

        return [
            'order' => $order,
            'estimatedDeliveryDate' => $estimatedDelivery,
            'merchant' => [
                'name' => $this->activeSetting('company_name') ?? config('app.name'),
                'address' => $this->activeSetting('company_address'),
                'email' => $this->activeSetting('contact_email'),
                'phone' => $this->activeSetting('contact_phone'),
                'gstin' => $this->activeSetting('gstin') ?: (config('shestyle.invoice.gstin') ?: '27AATCM9687K1Z7'),
                'logo' => $this->activeSetting('invoice_logo'),
            ],
        ];
    }

    private function activeSetting(string $key): ?string
    {
        return Setting::query()->where('key', $key)->where('is_pending', false)->value('value');
    }

    private function authorizeAccess(): void
    {
        abort_unless(Auth::user()?->canManage('orders.manage'), 403);
    }
}
