<?php

namespace App\Providers;

use App\Contracts\PaymentProvider;
use App\Models\Banner;
use App\Models\Blog;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Collection;
use App\Models\ContentSection;
use App\Models\Coupon;
use App\Models\EmailTemplate;
use App\Models\Faq;
use App\Models\InventoryMovement;
use App\Models\NavigationItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\User;
use App\Observers\ShopActivityObserver;
use App\Services\Payment\MockPaymentProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentProvider::class, function ($app): PaymentProvider {
            $provider = config('shestyle.payment.provider', 'mock');

            return match ($provider) {
                'mock' => $app->make(MockPaymentProvider::class),
                default => $app->make(MockPaymentProvider::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Banner::class, Blog::class, Category::class, CmsPage::class, Collection::class, ContentSection::class, Coupon::class, EmailTemplate::class, Faq::class, InventoryMovement::class, NavigationItem::class, Order::class, OrderItem::class, Product::class, ProductAttribute::class, Setting::class, Tax::class, User::class] as $model) {
            $model::observe(ShopActivityObserver::class);
        }

        try {
            $smtpDbSettings = Setting::query()
                ->whereIn('key', [
                    'smtp_host', 'smtp_port', 'smtp_username',
                    'smtp_password', 'smtp_encryption', 'smtp_from_address', 'smtp_from_name',
                ])
                ->where('is_pending', false)
                ->whereNotNull('value')
                ->pluck('value', 'key');

            if ($smtpDbSettings->isNotEmpty()) {
                $overrideConfig = [];
                if (! empty($smtpDbSettings['smtp_host'])) {
                    $overrideConfig['mail.mailers.smtp.host'] = $smtpDbSettings['smtp_host'];
                }
                if (! empty($smtpDbSettings['smtp_port'])) {
                    $overrideConfig['mail.mailers.smtp.port'] = (int) $smtpDbSettings['smtp_port'];
                }
                if (! empty($smtpDbSettings['smtp_username'])) {
                    $overrideConfig['mail.mailers.smtp.username'] = $smtpDbSettings['smtp_username'];
                }
                if (! empty($smtpDbSettings['smtp_password'])) {
                    $overrideConfig['mail.mailers.smtp.password'] = $smtpDbSettings['smtp_password'];
                }
                if (! empty($smtpDbSettings['smtp_encryption'])) {
                    $overrideConfig['mail.mailers.smtp.encryption'] = $smtpDbSettings['smtp_encryption'];
                }
                if (! empty($smtpDbSettings['smtp_from_address'])) {
                    $overrideConfig['mail.from.address'] = $smtpDbSettings['smtp_from_address'];
                }
                if (! empty($smtpDbSettings['smtp_from_name'])) {
                    $overrideConfig['mail.from.name'] = $smtpDbSettings['smtp_from_name'];
                }

                if ($overrideConfig !== []) {
                    config($overrideConfig);
                }
            }
        } catch (\Throwable) {
            // DB not ready or running during early bootstrap
        }

        Mail::extend('smtp', function (array $config = []) {
            $host = $config['host'] ?? '127.0.0.1';
            $port = (int) ($config['port'] ?? 2525);
            $stream = null;

            if (str_contains($host, 'mailtrap.io')) {
                $knownIps = ['54.80.103.13', '3.209.246.195', '54.158.84.126', '3.86.141.192', '18.215.44.90', '3.219.2.182'];
                $records = @dns_get_record($host, DNS_A);
                $ip = ! empty($records) && isset($records[0]['ip']) ? $records[0]['ip'] : gethostbyname($host);
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ip = $knownIps[0];
                }

                $stream = new SocketStream;
                $stream->setHost($ip);
                $stream->setPort($port);
                $stream->setStreamOptions([
                    'ssl' => [
                        'peer_name' => $host,
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true,
                    ],
                ]);
            }

            $transport = new EsmtpTransport(
                $stream ? $stream->getHost() : $host,
                $port,
                false,
                null,
                null,
                $stream
            );
            $transport->setUsername($config['username'] ?? '');
            $transport->setPassword($config['password'] ?? '');

            return $transport;
        });
    }
}
