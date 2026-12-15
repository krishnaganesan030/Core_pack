<?php

namespace App\Actions;

use App\Mail\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewsletterCampaign
{
    /**
     * @param  string|array<string, mixed>  $body
     * @return array{sent: int, failed: int, total: int}
     */
    public function handle(string $title, string|array $body): array
    {
        $sentCount = 0;
        $failedCount = 0;

        $subscribersQuery = NewsletterSubscriber::query()->whereNull('unsubscribed_at');
        $total = $subscribersQuery->count();

        $subscribersQuery->orderBy('id')
            ->chunkById(100, function (Collection $subscribers) use ($title, $body, &$sentCount, &$failedCount): void {
                foreach ($subscribers as $subscriber) {
                    try {
                        Mail::to($subscriber->email)->send(new NewsletterCampaign($title, $body));
                        $sentCount++;
                    } catch (\Throwable $e) {
                        Log::error("Newsletter dispatch failed for subscriber {$subscriber->email}: ".$e->getMessage());
                        $failedCount++;
                    }
                }
            });

        return [
            'sent' => $sentCount,
            'failed' => $failedCount,
            'total' => $total,
        ];
    }
}
