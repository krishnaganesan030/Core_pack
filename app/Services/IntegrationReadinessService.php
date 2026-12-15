<?php

namespace App\Services;

use App\Models\CmsPage;
use App\Models\EmailTemplate;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Tax;

class IntegrationReadinessService
{
    /**
     * @return array<int, array{area: string, status: string, detail: string}>
     */
    public function statuses(): array
    {
        $paymentMode = (string) config('shestyle.payment.mode', 'mock');
        $mailMailer = (string) config('mail.default', 'log');
        $hasSmtpHost = filled(config('mail.mailers.smtp.host'));
        $hasSmtpUsername = filled(config('mail.mailers.smtp.username'));
        $hasSmtpPassword = filled(config('mail.mailers.smtp.password'));
        $smtpReady = $hasSmtpHost && $hasSmtpUsername && $hasSmtpPassword
            && filled(config('mail.from.address'));
        $requiredPolicySlugs = [
            'terms-and-conditions',
            'privacy-policy',
            'shipping-and-delivery-policy',
            'return-and-refund-policy',
            'cancellation-policy',
            'grievance-redressal-policy',
            'risk-factor-policy',
            'cookie-policy',
        ];
        $existingPolicyCount = CmsPage::query()->whereIn('slug', $requiredPolicySlugs)->count();
        $requiredEmailTemplateKeys = [
            'welcome', 'password-reset-success', 'password-reset', 'password-changed', 'order-shipped',
            'order-return-requested', 'order-delivered', 'order-confirmed', 'order-cancelled', 'newsletter',
            'email-verification', 'contact-reply', 'contact-confirmation',
        ];
        $emailTemplates = EmailTemplate::query()->whereIn('key', $requiredEmailTemplateKeys);
        $emailTemplateCount = (clone $emailTemplates)->count();
        $activeEmailTemplateCount = (clone $emailTemplates)->where('is_active', true)->count();
        $taxConfigured = Tax::query()->where('is_active', true)->exists()
            || Product::query()->whereNotNull('tax_rate_basis_points')->exists();
        $shippingConfigured = Setting::query()->where('key', 'shipping_flat_minor')
            ->where('is_pending', false)->whereNotNull('value')->exists();

        return [
            [
                'area' => 'Payment',
                'status' => $paymentMode === 'mock' ? 'Demo' : ($paymentMode === 'sandbox' ? 'Test mode' : 'Pending verification'),
                'detail' => $paymentMode === 'mock'
                    ? 'Mock mode is selected. It cannot confirm a real payment.'
                    : 'Live payment activation remains disabled until provider credentials and callback verification are approved.',
            ],
            [
                'area' => 'Shipping',
                'status' => $shippingConfigured ? 'Configured, unverified' : 'Pending configuration',
                'detail' => 'Flat charges can be stored in Settings; delivery regions, pincode checks, and provider tracking are not implemented.',
            ],
            [
                'area' => 'Tax',
                'status' => $taxConfigured ? 'Configured, unverified' : 'Pending company details',
                'detail' => 'Approved reusable tax rates can be managed in Sales → Taxes. Legacy per-product rates remain supported; company validation is still required.',
            ],
            [
                'area' => 'Invoices',
                'status' => 'Pending implementation and company details',
                'detail' => 'PDF generation, numbering configuration, and invoice history are not implemented.',
            ],
            [
                'area' => 'Email / SMTP',
                'status' => $mailMailer === 'smtp' && $smtpReady ? 'Configured, not tested' : 'Demo / pending credentials',
                'detail' => $mailMailer === 'log'
                    ? 'The current mailer writes to application logs; this does not deliver email.'
                    : ($mailMailer === 'array'
                        ? 'The current mailer captures messages in memory; this does not deliver email.'
                        : 'A configured SMTP transport still needs a successful test-email send.'),
            ],
            [
                'area' => 'Email templates',
                'status' => "{$emailTemplateCount}/13 present; {$activeEmailTemplateCount} active",
                'detail' => 'Review the 13 base templates in Email → Email Templates, update copy and placeholders if needed, then activate the templates approved for use. SMTP delivery is checked separately.',
            ],
            [
                'area' => 'Policies',
                'status' => $existingPolicyCount.'/8 required pages found',
                'detail' => 'Cms Pages supports independent pages. Create/review each policy as a draft and publish only after company/legal approval.',
            ],
            [
                'area' => 'Location lookup',
                'status' => 'Missing',
                'detail' => 'State, city, and pincode lookup endpoints and provider adapters are not implemented.',
            ],
        ];
    }
}
