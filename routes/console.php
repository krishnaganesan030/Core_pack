<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Mailtrap\Helper\ResponseHelper;
use Mailtrap\MailtrapClient;
use Mailtrap\Mime\MailtrapEmail;
use Symfony\Component\Mime\Address;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('send-mail {to=barath19231@gmail.com : The recipient email address}', function (string $to) {
    $apiKey = config('services.mailtrap.api_key');

    if (empty($apiKey) || $apiKey === '<YOUR_API_TOKEN>') {
        $this->error('Missing Mailtrap API Token! Please set MAILTRAP_API_KEY in your .env file.');
        $this->line('Get your API token from: https://mailtrap.io/sending/domains');

        return 1;
    }

    $fromAddress = config('services.mailtrap.from_address', 'hello@demomailtrap.co');
    $fromName = config('services.mailtrap.from_name', config('app.name', 'Accessories'));

    $this->info('Sending Mailtrap Email via Official SDK...');
    $this->line("From: {$fromName} <{$fromAddress}>");
    $this->line("To: {$to}");

    try {
        $email = (new MailtrapEmail)
            ->from(new Address($fromAddress, $fromName))
            ->to(new Address($to))
            ->subject('You are awesome!')
            ->category('Integration Test')
            ->text('Congrats for sending test email with Mailtrap!');

        $response = MailtrapClient::initSendingEmails(apiKey: $apiKey)->send($email);
        $result = ResponseHelper::toArray($response);

        $this->info('✓ Email sent successfully via Mailtrap API!');
        $this->table(['Key', 'Value'], collect($result)->map(fn ($val, $key) => [
            'Key' => $key,
            'Value' => is_array($val) ? json_encode($val) : (string) $val,
        ])->values()->all());

        $this->line('Check your sent email logs at: https://mailtrap.io/sending/email_logs');

        return 0;
    } catch (Throwable $e) {
        $this->error("Failed to send email: {$e->getMessage()}");
        $this->line('Check your Mailtrap Sending logs at: https://mailtrap.io/sending/email_logs');

        return 1;
    }
})->purpose('Send test email with Mailtrap Sending API');

Schedule::command('orders:advance-statuses')->everyMinute()->withoutOverlapping();
