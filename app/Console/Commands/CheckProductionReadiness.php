<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Console\Command\Command as CommandStatus;

class CheckProductionReadiness extends Command
{
    protected $signature = 'shestyle:check-production-readiness';

    protected $description = 'Report missing SheStyle production configuration without displaying secrets.';

    public function handle(): int
    {
        $checks = [
            ['APP_ENV is production', config('app.env') === 'production'],
            ['APP_DEBUG is disabled', config('app.debug') === false],
            ['APP_KEY is configured', filled(config('app.key'))],
            ['SMTP transport has required settings', $this->smtpIsConfigured()],
            ['Payment provider lifecycle is implemented and verified', false],
            ['Shipping coverage and provider lifecycle are configured', false],
            ['Tax identity and approved rules are configured', filled(config('shestyle.invoice.legal_name'))
                && filled(config('shestyle.invoice.gstin'))
                && config('shestyle.tax.mode') === 'approved'],
            ['Invoice numbering and PDF generation are implemented', false],
            ['Location provider is configured', config('shestyle.location.provider') !== 'none'
                && filled(config('shestyle.location.api_url'))],
        ];

        $rows = array_map(
            fn (array $check): array => [$check[0], $check[1] ? 'Configured' : 'Missing / not verified'],
            $checks,
        );

        $this->table(['Production requirement', 'Status'], $rows);
        $this->newLine();
        $this->line('This check never prints secret values. A configured SMTP transport still requires a successful admin test and inbox verification.');

        $isReady = collect($checks)->every(fn (array $check): bool => $check[1]);

        if (! $isReady) {
            $this->error('Production readiness is not established. Do not enable live commerce integrations based on this report.');

            return CommandStatus::FAILURE;
        }

        $this->info('Configuration checks passed. Integration workflows still require end-to-end verification.');

        return CommandStatus::SUCCESS;
    }

    private function smtpIsConfigured(): bool
    {
        return config('mail.default') === 'smtp'
            && filled(config('mail.mailers.smtp.host'))
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'))
            && filled(config('mail.from.address'));
    }
}
