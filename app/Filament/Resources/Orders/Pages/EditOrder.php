<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ManualOrderService;
use App\Services\OrderStatusService;
use App\Services\ProductTaxCalculationService;
use App\Services\ShopSettingsService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('update_status')
                ->label('Update status')
                ->icon('heroicon-m-arrow-path')
                ->color('primary')
                ->form(fn (Order $record): array => [
                    Select::make('status')
                        ->label('New Order Status')
                        ->options(app(OrderStatusService::class)->adminAvailableTransitions($record))
                        ->default(match ($record->status) {
                            'delivered', 'return_requested' => 'returned',
                            'cancellation_requested' => 'cancelled',
                            'shipped' => 'delivered',
                            'processing', 'confirmed', 'placed' => 'shipped',
                            'pending_payment' => 'confirmed',
                            'returned' => 'refund_pending',
                            'refund_pending' => 'refunded',
                            default => 'cancelled',
                        })
                        ->required()
                        ->live(),
                    Select::make('return_reason')
                        ->label('Return / Cancellation Reason')
                        ->options([
                            'Accidentally placed order' => 'Accidentally placed order',
                            'Discovered a cheaper price elsewhere' => 'Discovered a cheaper price elsewhere',
                            'No longer want the item' => 'No longer want the item',
                            'Order was placed by mistake' => 'Order was placed by mistake',
                            'Shipping is delayed' => 'Shipping is delayed',
                            'Other (please specify)' => 'Other (please specify)',
                        ])
                        ->default('Accidentally placed order')
                        ->visible(function (Get $get, Order $record): bool {
                            $currentOrNew = $get('status') ?? match ($record->status) {
                                'delivered', 'return_requested' => 'returned',
                                'cancellation_requested' => 'cancelled',
                                default => $record->status,
                            };

                            return in_array($currentOrNew, ['return_requested', 'returned', 'cancellation_requested', 'cancelled'], true);
                        })
                        ->required(function (Get $get, Order $record): bool {
                            $currentOrNew = $get('status') ?? match ($record->status) {
                                'delivered', 'return_requested' => 'returned',
                                'cancellation_requested' => 'cancelled',
                                default => $record->status,
                            };

                            return in_array($currentOrNew, ['return_requested', 'returned', 'cancellation_requested', 'cancelled'], true);
                        })
                        ->live(),
                    Textarea::make('note')
                        ->label(fn (Get $get): string => $get('return_reason') === 'Other (please specify)' ? 'Reason Details (Required)' : 'Note / Comments')
                        ->placeholder(fn (Get $get): string => $get('return_reason') === 'Other (please specify)' ? 'Please specify the exact reason...' : 'Optional audit note')
                        ->rows(2)
                        ->required(fn (Get $get): bool => $get('return_reason') === 'Other (please specify)'),
                    Textarea::make('customer_note')
                        ->label('Customer notes (Optional)')
                        ->placeholder('Optional notes attached to the order record')
                        ->rows(2)
                        ->default(fn (Order $record): ?string => $record->customer_note),
                ])
                ->action(function (Order $record, array $data): void {
                    $status = $data['status'];
                    $reason = $data['return_reason'] ?? null;
                    $note = $data['note'] ?? null;
                    $finalNote = in_array($status, ['return_requested', 'returned', 'cancellation_requested', 'cancelled'], true) && $reason
                        ? ($reason === 'Other (please specify)' ? ($note ?: 'Other') : ($note ? "{$reason} - {$note}" : $reason))
                        : $note;
                    if (array_key_exists('customer_note', $data)) {
                        $record->customer_note = $data['customer_note'];
                        $record->save();
                    }
                    app(OrderStatusService::class)->transition($record, $status, $finalNote, Auth::id(), true);
                    Notification::make()->title('Order status updated')->success()->send();
                })
                ->visible(fn (Order $record): bool => app(OrderStatusService::class)->adminAvailableTransitions($record) !== []),
            Action::make('downloadInvoice')
                ->label('Download invoice')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (Order $record): string => route('admin.orders.invoice.download', ['order' => $record]))
                ->openUrlInNewTab(),
            DeleteAction::make()
                ->using(fn (Order $record): bool => app(ManualOrderService::class)->deletePending($record, (int) auth()->id())),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $subtotalMinor = 0;
        $taxMinor = 0;
        $calc = app(ProductTaxCalculationService::class);

        $data['manual_items'] = $this->record->items
            ->filter(fn ($item): bool => $item->product_id !== null)
            ->map(function ($item) use (&$subtotalMinor, &$taxMinor, $calc): array {
                $product = $item->product;
                $unitPrice = $item->unit_price_minor ?? ($product?->sale_price_minor ?? $product?->price_minor ?? 0);
                $lineSubtotal = (int) ($unitPrice * $item->quantity);
                $effectiveBps = $product ? $product->effectiveTaxRateBasisPoints() : (int) round(($item->tax_rate_percent ?? 5.0) * 100);
                $line = $calc->calculateLine($unitPrice, $item->quantity, $effectiveBps);
                $subtotalMinor += $lineSubtotal;
                $taxMinor += $line['line_tax_minor'];

                return [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name ?? $product?->name,
                    'sku' => $item->sku ?? $product?->sku,
                    'quantity' => $item->quantity,
                    'stock_quantity' => $product?->stock_quantity ?? 0,
                    'price_display' => '₹ '.number_format($unitPrice / 100, 2),
                ];
            })
            ->values()
            ->all();

        $shippingMinor = (int) ($this->record->shipping_minor ?? app(ShopSettingsService::class)->shippingMinor($subtotalMinor) ?? 0);
        $totalMinor = $subtotalMinor + $taxMinor + $shippingMinor;

        $shippingMinor = (int) ($this->record->shipping_minor ?? app(ShopSettingsService::class)->shippingMinor($subtotalMinor) ?? 0);
        $totalMinor = $subtotalMinor + $taxMinor + $shippingMinor;

        $data['financial_subtotal'] = '₹ '.number_format($subtotalMinor / 100, 2);
        $data['financial_tax'] = '₹ '.number_format($taxMinor / 100, 2);
        $data['financial_total'] = '₹ '.number_format($totalMinor / 100, 2);

        $addr = $this->record->shipping_address_snapshot ?? [];
        $data['shipping_recipient_name'] = $addr['recipient_name'] ?? null;
        $data['shipping_phone'] = $addr['phone'] ?? null;
        $data['shipping_line_1'] = $addr['line_1'] ?? null;
        $data['shipping_city'] = $addr['city'] ?? null;
        $data['shipping_state'] = $addr['state'] ?? null;
        $data['shipping_pincode'] = $addr['pincode'] ?? $addr['postal_code'] ?? null;
        $data['shipping_country'] = $addr['country'] ?? 'India';

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Order $record */
        $items = $data['manual_items'] ?? null;

        // Delivery address is customer-submitted and strictly read-only on order edit

        unset(
            $data['manual_items'],
            $data['financial_subtotal'],
            $data['financial_tax'],
            $data['financial_total'],
            $data['shipping_recipient_name'],
            $data['shipping_phone'],
            $data['shipping_line_1'],
            $data['shipping_city'],
            $data['shipping_state'],
            $data['shipping_pincode'],
            $data['shipping_country']
        );
        $record->update(array_intersect_key($data, array_flip(['payment_status', 'shipping_carrier', 'tracking_number', 'customer_note'])));

        if (isset($data['payment_status'])) {
            if ($data['payment_status'] === 'paid') {
                $payment = $record->payments()->latest()->first();
                if ($payment) {
                    $payment->update(['status' => 'completed', 'verified_at' => now()]);
                } else {
                    $record->payments()->create([
                        'provider' => 'manual',
                        'provider_reference' => Payment::generateTransactionId(),
                        'method' => 'manual_admin',
                        'status' => 'completed',
                        'amount_minor' => $record->total_minor,
                        'currency' => $record->currency ?: 'INR',
                        'verified_at' => now(),
                    ]);
                }
            } elseif ($data['payment_status'] === 'pending') {
                $payment = $record->payments()->latest()->first();
                if ($payment) {
                    $payment->update(['status' => 'pending', 'verified_at' => null]);
                }
            }
        }

        if (is_array($items) && $items !== []) {
            $record = app(ManualOrderService::class)->replaceItems($record, $items, (int) auth()->id());
        }

        return $record->refresh();
    }
}
