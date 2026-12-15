<?php

namespace App\Filament\Pages;

use App\Mail\SmtpTestEmail;
use App\Models\Setting;
use App\Services\OrderStatusSchedulerService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class StoreSettings extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.store-settings';

    protected static ?string $title = 'Settings';

    protected static ?string $slug = 'settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    /** @var array<string, mixed> */
    public array $settings = [];

    /** @var array<string, mixed> */
    public array $uploads = [];

    public string $testEmail = '';

    public ?string $activeLogoPickerKey = null;

    public string $mediaPickerSearch = '';

    public string $mediaPickerPath = '';

    public function openPickerFolder(string $path): void
    {
        $this->mediaPickerPath = trim($path, '/');
    }

    #[\Livewire\Attributes\Computed]
    public function pickerBrowserData(): array
    {
        $prefix = $this->mediaPickerPath !== '' ? $this->mediaPickerPath.'/' : '';
        $prefixLen = strlen($prefix);

        $subfolders = [];
        $directIds = [];

        $rows = \App\Models\MediaAsset::query()
            ->where('mime_type', 'like', 'image/%')
            ->when($prefix !== '', fn ($q) => $q->where('original_filename', 'like', $prefix.'%'))
            ->when($this->mediaPickerSearch !== '', fn ($q) => $q->where('original_filename', 'like', '%'.$this->mediaPickerSearch.'%'))
            ->get(['id', 'original_filename']);

        foreach ($rows as $row) {
            $orig = ltrim(str_replace('\\', '/', (string) $row->original_filename), '/');
            if ($prefix !== '' && ! str_starts_with(strtolower($orig), strtolower($prefix))) {
                continue;
            }
            $rest = substr($orig, $prefixLen);
            if ($rest === '' || $rest === false) {
                continue;
            }
            if (str_contains($rest, '/') && $this->mediaPickerSearch === '') {
                $nextFolder = explode('/', $rest)[0];
                if ($nextFolder !== '') {
                    $key = $prefix.$nextFolder;
                    $subfolders[$key] = ($subfolders[$key] ?? 0) + 1;
                }
            } else {
                $directIds[] = $row->id;
            }
        }

        ksort($subfolders);

        $files = $directIds !== []
            ? \App\Models\MediaAsset::query()->whereIn('id', $directIds)->latest('id')->limit(30)->get()
            : collect();

        $breadcrumbs = [];
        if ($this->mediaPickerPath !== '') {
            $acc = '';
            foreach (explode('/', $this->mediaPickerPath) as $seg) {
                $acc = $acc === '' ? $seg : $acc.'/'.$seg;
                $breadcrumbs[] = ['label' => $seg, 'path' => $acc];
            }
        }

        return [
            'subfolders' => $subfolders,
            'files' => $files,
            'breadcrumbs' => $breadcrumbs,
        ];
    }

    public function openLogoMediaPicker(string $key): void
    {
        $this->activeLogoPickerKey = $key;
        $this->mediaPickerSearch = '';
    }

    public function closeLogoMediaPicker(): void
    {
        $this->activeLogoPickerKey = null;
    }

    public function selectMediaForLogo(int $assetId): void
    {
        if (! $this->activeLogoPickerKey) {
            return;
        }

        $asset = \App\Models\MediaAsset::query()->find($assetId);
        $relPath = $asset?->relativePublicPath();
        if ($relPath) {
            $this->settings[$this->activeLogoPickerKey] = $relPath;
            \App\Models\Setting::query()->updateOrCreate(
                ['key' => $this->activeLogoPickerKey],
                ['value' => $relPath]
            );
        }

        $this->activeLogoPickerKey = null;

        \Filament\Notifications\Notification::make()
            ->title('Logo updated from Media Library')
            ->success()
            ->send();
    }

    public function removeLogo(string $key): void
    {
        $this->settings[$key] = '';
        \App\Models\Setting::query()->where('key', $key)->update(['value' => '']);

        \Filament\Notifications\Notification::make()
            ->title('Logo removed')
            ->success()
            ->send();
    }

    public function syncStoreDetailsToPlaceholders(): void
    {
        $map = [
            'site_name' => ['label' => 'Store / Site Name', 'value' => $this->settings['site_name'] ?? ''],
            'company_name' => ['label' => 'Company Name', 'value' => $this->settings['company_name'] ?? ''],
            'support_email' => ['label' => 'Support Email', 'value' => $this->settings['contact_email'] ?? ''],
            'support_phone' => ['label' => 'Support Phone', 'value' => $this->settings['contact_phone'] ?? ''],
            'company_address' => ['label' => 'Company Address', 'value' => $this->settings['company_address'] ?? ''],
            'support_hours' => ['label' => 'Support Hours', 'value' => $this->settings['support_hours'] ?? ''],
        ];

        $created = 0;
        $updated = 0;
        foreach ($map as $key => $item) {
            $val = trim((string) $item['value']);
            if ($val === '') {
                continue;
            }

            $existing = \App\Models\PlaceholderVariable::query()->where('key', $key)->first();
            if ($existing && $existing->sample_value === $val && $existing->label === $item['label']) {
                continue;
            }

            \App\Models\PlaceholderVariable::query()->updateOrCreate(
                ['key' => $key],
                [
                    'label' => $item['label'],
                    'category' => 'general',
                    'sample_value' => $val,
                    'default_fallback' => $val,
                    'resolver_type' => 'static_setting',
                    'resolver_config' => ['setting_key' => $key, 'default' => $val],
                    'is_active' => true,
                    'is_system' => false,
                ]
            );
            $existing ? $updated++ : $created++;
        }

        if ($created === 0 && $updated === 0) {
            \Filament\Notifications\Notification::make()
                ->title('Already these variables have been added')
                ->body('All store detail placeholder variables are already up to date.')
                ->warning()
                ->send();

            return;
        }

        \Filament\Notifications\Notification::make()
            ->title('Placeholder Variables Updated')
            ->body("Added {$created} new and updated {$updated} store detail(s) in Placeholder Variables.")
            ->success()
            ->send();
    }

    /** @var array<string, string> */
    private const TEXT_SETTING_RULES = [
        'site_name' => 'required|string|max:120',
        'company_name' => 'nullable|string|max:160',
        'contact_email' => 'nullable|email|max:255',
        'contact_phone' => 'nullable|string|max:30',
        'company_address' => 'nullable|string|max:2000',
        'support_availability' => 'nullable|string|max:120',
        'support_hours' => 'nullable|string|max:120',
        'support_message' => 'nullable|string|max:1000',
        'copyright_text' => 'nullable|string|max:255',
        'footer_about_text' => 'nullable|string|max:2000',
        'footer_address' => 'nullable|string|max:2000',
        'social_facebook' => 'nullable|url|max:500',
        'social_instagram' => 'nullable|url|max:500',
        'social_x' => 'nullable|url|max:500',
        'social_linkedin' => 'nullable|url|max:500',
        'social_youtube' => 'nullable|url|max:500',
        'social_pinterest' => 'nullable|url|max:500',
        'currency_code' => 'required|in:INR',
        'currency_symbol' => 'required|string|max:5',
        'gstin' => 'nullable|string|max:20',
        'order_prefix' => 'nullable|string|max:10',
        'shipping_carrier_default' => 'nullable|string|max:120',
        'store_state' => 'required|string|max:100',
        'shipping_delivery_days' => 'nullable|integer|min:1|max:60',
        'order_scheduler_enabled' => 'nullable|in:0,1,true,false',
        'order_scheduler_unit' => 'nullable|in:days,minutes',
        'minimum_order_amount' => 'nullable|numeric|min:0|max:10000000',
        'free_shipping_threshold' => 'nullable|numeric|min:0|max:10000000',
        'shipping_flat' => 'nullable|numeric|min:0|max:10000000',
        'bank_name' => 'nullable|string|max:160',
        'bank_account_name' => 'nullable|string|max:160',
        'bank_account_number' => 'nullable|string|max:64',
        'bank_ifsc' => 'nullable|string|max:20',
        'upi_id' => 'nullable|string|max:120',
        'primary_color' => 'nullable|string|max:30',
        'secondary_color' => 'nullable|string|max:30',
        'font_family_base' => 'nullable|string|max:100',
        'font_family_heading' => 'nullable|string|max:100',
        'custom_css' => 'nullable|string|max:50000',
        'custom_js_enabled' => 'nullable|in:0,1,true,false',
        'custom_js' => 'nullable|string|max:50000',
        'frontend_custom_css' => 'nullable|string|max:50000',
        'frontend_custom_js' => 'nullable|string|max:50000',
        'smtp_enabled' => 'nullable|in:0,1,true,false',
        'smtp_host' => 'nullable|string|max:255',
        'smtp_port' => 'nullable|string|max:10',
        'smtp_username' => 'nullable|string|max:255',
        'smtp_password' => 'nullable|string|max:255',
        'smtp_encryption' => 'nullable|string|max:10',
        'smtp_from_address' => 'nullable|email|max:255',
        'smtp_from_name' => 'nullable|string|max:255',
    ];

    /** @var array<string, string> */
    private const MONEY_SETTING_KEYS = [
        'minimum_order_amount' => 'minimum_order_amount_minor',
        'free_shipping_threshold' => 'free_shipping_threshold_minor',
        'shipping_flat' => 'shipping_flat_minor',
    ];

    /** @var array<string, string> */
    private const LOGO_SETTING_KEYS = [
        'frontend_header_logo' => 'Header logo',
        'footer_logo' => 'Footer logo',
        'admin_logo' => 'Admin logo',
        'favicon' => 'Favicon',
        'checkout_logo' => 'Checkout logo',
        'manual_payment_logo' => 'Manual payment logo',
        'invoice_logo' => 'Invoice logo',
    ];

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->authorizeSettingsAccess();

        $savedSettings = Setting::query()
            ->whereIn('key', [...$this->allSettingKeys(), ...array_values(self::MONEY_SETTING_KEYS)])
            ->where('is_pending', false)
            ->pluck('value', 'key');

        foreach ($this->allSettingKeys() as $key) {
            $this->settings[$key] = (string) ($savedSettings->get($key) ?? $this->defaultValue($key));
        }

        $this->settings['minimum_order_amount'] = $this->formatMinorAmount($savedSettings->get('minimum_order_amount_minor'));
        $this->settings['free_shipping_threshold'] = $this->formatMinorAmount($savedSettings->get('free_shipping_threshold_minor'));
        $this->settings['shipping_flat'] = $this->formatMinorAmount($savedSettings->get('shipping_flat_minor'));
        $this->settings['order_scheduler_enabled'] = $this->isSchedulerEnabled();
        $this->testEmail = (string) Auth::user()?->email;
    }

    public function save(): void
    {
        $this->authorizeSettingsAccess();
        $this->normalizeBooleanSettings();
        $this->validate($this->validationRules());

        foreach ($this->uploads as $key => $upload) {
            if (! isset(self::LOGO_SETTING_KEYS[$key]) || ! $upload) {
                continue;
            }

            $this->validate(["uploads.{$key}" => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
            $this->settings[$key] = $upload->storePublicly('store-settings/logos', 'public');
        }

        $allowedSettings = array_intersect_key($this->settings, array_flip($this->allSettingKeys()));

        foreach ($allowedSettings as $key => $value) {
            if ($key === 'smtp_password' && blank($value)) {
                continue;
            }

            if (array_key_exists($key, self::MONEY_SETTING_KEYS)) {
                $key = self::MONEY_SETTING_KEYS[$key];
                $value = $this->toMinorUnits((string) $value) ?? '';
            }

            $this->storeSetting($key, (string) $value);
        }

        \Illuminate\Support\Facades\Cache::forget('site_design_settings_payload');

        // Keep custom_css and frontend_custom_css in sync for backward compatibility
        if (isset($allowedSettings['custom_css'])) {
            $this->storeSetting('frontend_custom_css', (string) $allowedSettings['custom_css']);
        }
        if (isset($allowedSettings['custom_js'])) {
            $this->storeSetting('frontend_custom_js', (string) $allowedSettings['custom_js']);
        }

        Cache::forget('site_design_settings_payload');
        Cache::forget('site_shipping_methods_payload');
        $this->settings['order_scheduler_enabled'] = $this->isSchedulerEnabled();

        Notification::make()->success()->title('Store settings saved')->send();
    }

    public function runOrderSchedulerNow(): void
    {
        $this->authorizeSettingsAccess();
        $this->normalizeBooleanSettings();
        $this->validate([
            'settings.order_scheduler_enabled' => explode('|', self::TEXT_SETTING_RULES['order_scheduler_enabled']),
            'settings.shipping_delivery_days' => explode('|', self::TEXT_SETTING_RULES['shipping_delivery_days']),
            'settings.order_scheduler_unit' => explode('|', self::TEXT_SETTING_RULES['order_scheduler_unit']),
            'settings.shipping_carrier_default' => explode('|', self::TEXT_SETTING_RULES['shipping_carrier_default']),
        ]);

        if (! $this->isSchedulerEnabled()) {
            Notification::make()
                ->warning()
                ->title('Order scheduler is currently Inactive')
                ->body('Enable the Order Status Auto-Scheduler and save changes before running it manually.')
                ->send();

            return;
        }

        $deliveryDays = (string) max(1, min(60, (int) ($this->settings['shipping_delivery_days'] ?: 6)));
        $unit = ($this->settings['order_scheduler_unit'] ?? 'days') === 'minutes' ? 'minutes' : 'days';
        $carrier = (string) ($this->settings['shipping_carrier_default'] ?? '');

        $this->storeSetting('order_scheduler_enabled', '1');
        $this->storeSetting('shipping_delivery_days', $deliveryDays);
        $this->storeSetting('order_scheduler_unit', $unit);
        $this->storeSetting('shipping_carrier_default', $carrier);
        Cache::forget('site_shipping_methods_payload');

        $result = app(OrderStatusSchedulerService::class)->advanceDueOrders();
        $this->settings['order_scheduler_enabled'] = true;

        Notification::make()
            ->success()
            ->title('Order scheduler executed')
            ->body("Checked {$result['checked']} active order(s), updated {$result['updated']} order(s).")
            ->send();
    }

    public function sendTestEmail(): void
    {
        $this->authorizeSettingsAccess();
        $this->validate(['testEmail' => ['required', 'email', 'max:255']]);

        $smtpEnabled = in_array(strtolower(trim((string) ($this->settings['smtp_enabled'] ?? '1'))), ['1', 'true', 'yes', 'on'], true);

        if (! $smtpEnabled) {
            Notification::make()
                ->warning()
                ->title('SMTP is currently Inactive')
                ->body('Enable SMTP in Settings and save changes before sending a test message.')
                ->send();

            return;
        }

        $host = $this->settings['smtp_host'] ?: config('mail.mailers.smtp.host');
        $port = (int) ($this->settings['smtp_port'] ?: config('mail.mailers.smtp.port', 2525));
        $username = $this->settings['smtp_username'] ?: config('mail.mailers.smtp.username');
        $password = $this->settings['smtp_password'] ?: config('mail.mailers.smtp.password');
        $encryption = $this->settings['smtp_encryption'] ?: config('mail.mailers.smtp.encryption');
        $fromAddress = $this->settings['smtp_from_address'] ?: config('mail.from.address');
        $fromName = $this->settings['smtp_from_name'] ?: config('mail.from.name');

        if (blank($host) || blank($username) || blank($password) || blank($fromAddress)) {
            Notification::make()
                ->warning()
                ->title('SMTP credentials incomplete')
                ->body('Set host, username, password and from-address before sending a test email.')
                ->send();

            return;
        }

        config([
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => $port,
            'mail.mailers.smtp.username' => $username,
            'mail.mailers.smtp.password' => $password,
            'mail.mailers.smtp.encryption' => $encryption,
            'mail.from.address' => $fromAddress,
            'mail.from.name' => $fromName,
        ]);
        Mail::purge('smtp');

        try {
            Mail::mailer('smtp')->to($this->testEmail)->send(new SmtpTestEmail(
                recipientEmail: $this->testEmail,
                smtpHost: (string) $host,
                fromEmail: (string) $fromAddress,
                fromSenderName: (string) $fromName,
            ));
        } catch (Throwable $e) {
            Log::error('SMTP Test Failed: '.$e->getMessage());

            Notification::make()
                ->danger()
                ->title('SMTP could not accept the test message')
                ->body($e->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('SMTP accepted the test message')
            ->body('Transport acceptance does not guarantee inbox delivery. Check the recipient mailbox.')
            ->send();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $smtpEnabled = in_array(strtolower(trim((string) ($this->settings['smtp_enabled'] ?? '1'))), ['1', 'true', 'yes', 'on'], true);
        $schedulerEnabled = $this->isSchedulerEnabled();
        $rawDays = $this->settings['shipping_delivery_days'] ?? 6;
        $deliveryDays = max(1, min(60, is_numeric($rawDays) ? (int) $rawDays : 6));
        $schedulerUnit = ($this->settings['order_scheduler_unit'] ?? 'days') === 'minutes' ? 'minutes' : 'days';
        $schedulerCarrier = filled($this->settings['shipping_carrier_default'] ?? null)
            ? trim((string) $this->settings['shipping_carrier_default'])
            : OrderStatusSchedulerService::DEFAULT_CARRIER;

        return [
            'logoSettings' => self::LOGO_SETTING_KEYS,
            'socialSettings' => [
                'social_facebook' => 'Facebook',
                'social_instagram' => 'Instagram',
                'social_x' => 'X / Twitter',
                'social_linkedin' => 'LinkedIn',
                'social_youtube' => 'YouTube',
                'social_pinterest' => 'Pinterest',
            ],
            'scheduler' => [
                'enabled' => $schedulerEnabled,
                'status_label' => $schedulerEnabled ? 'Active (Auto-updating)' : 'Inactive',
                'delivery_days' => $deliveryDays,
                'unit' => $schedulerUnit,
                'carrier' => $schedulerCarrier,
                'stages' => app(OrderStatusSchedulerService::class)->stageSchedule($deliveryDays, $schedulerUnit),
            ],
            'smtp' => [
                'enabled' => $smtpEnabled,
                'status_label' => $smtpEnabled ? 'Active' : 'Inactive',
                'mailer' => (string) config('mail.default'),
                'host' => (string) ($this->settings['smtp_host'] ?: config('mail.mailers.smtp.host')),
                'port' => (string) ($this->settings['smtp_port'] ?: config('mail.mailers.smtp.port')),
                'username' => (string) ($this->settings['smtp_username'] ?: config('mail.mailers.smtp.username')),
                'from_address' => (string) ($this->settings['smtp_from_address'] ?: config('mail.from.address')),
                'configured' => $smtpEnabled
                    && filled($this->settings['smtp_host'] ?: config('mail.mailers.smtp.host'))
                    && filled($this->settings['smtp_username'] ?: config('mail.mailers.smtp.username'))
                    && (filled($this->settings['smtp_password']) || filled(config('mail.mailers.smtp.password')))
                    && filled($this->settings['smtp_from_address'] ?: config('mail.from.address')),
            ],
            'paymentMode' => (string) config('shestyle.payment.mode', 'mock'),
        ];
    }

    /** @return array<string, array<int, string>> */
    private function validationRules(): array
    {
        $rules = [];

        foreach (self::TEXT_SETTING_RULES as $key => $rule) {
            $rules["settings.{$key}"] = explode('|', $rule);
        }

        foreach (self::LOGO_SETTING_KEYS as $key => $label) {
            $rules["settings.{$key}"] = ['nullable', 'string', 'max:500'];
            $rules["uploads.{$key}"] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        }

        return $rules;
    }

    /** @return list<string> */
    private function allSettingKeys(): array
    {
        return array_values(array_unique([
            ...array_keys(self::TEXT_SETTING_RULES),
            ...array_keys(self::LOGO_SETTING_KEYS),
        ]));
    }

    private function defaultValue(string $key): string
    {
        return match ($key) {
            'site_name' => (string) config('app.name', 'Accessories'),
            'company_name' => 'Creative Company',
            'contact_email' => 'career@accessories.com',
            'contact_phone' => '+91 80 4567 8900',
            'company_address' => '123 Harmony Avenue, Green Park, Bengaluru, Karnataka 560001, India',
            'support_availability' => 'Monday–Saturday',
            'support_hours' => '10 AM–6 PM IST',
            'support_message' => 'Our care team is available Monday–Saturday, 10 AM–6 PM IST. We usually reply within one working day.',
            'copyright_text' => '© '.now()->year.' Accessories. All rights reserved.',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'order_prefix' => 'ACC',
            'shipping_carrier_default' => 'Standard Delivery (Expected arrival within 3 days)',
            'store_state' => 'Tamil Nadu',
            'shipping_delivery_days' => '6',
            'order_scheduler_enabled' => '0',
            'order_scheduler_unit' => 'days',
            'smtp_enabled' => '1',
            'smtp_host' => (string) config('mail.mailers.smtp.host', 'sandbox.smtp.mailtrap.io'),
            'smtp_port' => (string) config('mail.mailers.smtp.port', '2525'),
            'smtp_username' => (string) config('mail.mailers.smtp.username', ''),
            'smtp_encryption' => (string) config('mail.mailers.smtp.encryption', 'tls'),
            'smtp_from_address' => (string) config('mail.from.address', 'hello@example.com'),
            'smtp_from_name' => (string) config('mail.from.name', 'Accessories'),
            'primary_color' => '#111111',
            'secondary_color' => '#1F4D1A',
            'font_family_base' => 'Inter',
            'font_family_heading' => 'Montserrat',
            'custom_css' => '',
            'custom_js_enabled' => '1',
            'custom_js' => '',
            default => '',
        };
    }

    private function formatMinorAmount(mixed $minor): string
    {
        if ($minor === null || $minor === '') {
            return '';
        }

        return number_format(((int) $minor) / 100, 2, '.', '');
    }

    private function toMinorUnits(string $amount): ?int
    {
        $amount = trim($amount);

        if ($amount === '') {
            return null;
        }

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $amount, $matches)) {
            throw ValidationException::withMessages(['settings' => 'Enter money amounts with no more than two decimal places.']);
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function storeSetting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'is_pending' => false],
        );
    }

    private function authorizeSettingsAccess(): void
    {
        abort_unless(Auth::user()?->isAdmin(), 403);
    }

    private function normalizeBooleanSettings(): void
    {
        foreach (['order_scheduler_enabled', 'smtp_enabled', 'custom_js_enabled'] as $boolKey) {
            if (array_key_exists($boolKey, $this->settings)) {
                $val = $this->settings[$boolKey];
                $this->settings[$boolKey] = filter_var($val, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            }
        }
    }

    private function isSchedulerEnabled(): bool
    {
        $raw = $this->settings['order_scheduler_enabled'] ?? '0';

        if (is_bool($raw)) {
            return $raw;
        }

        return in_array(strtolower(trim((string) $raw)), ['1', 'true', 'yes', 'on'], true);
    }
}
