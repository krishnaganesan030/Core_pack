<?php

namespace App\Services\Payment;

use App\Contracts\PaymentProvider;
use App\Models\Order;
use App\Models\Payment;

class MockPaymentProvider implements PaymentProvider
{
    /**
     * @param  array<string, mixed>  $options
     * @return array{
     *     provider: string,
     *     reference: string,
     *     amount: float,
     *     formatted_amount: string,
     *     amount_minor: int,
     *     currency: string,
     *     status: string,
     *     payment_url: ?string,
     *     instructions: ?string,
     *     payload: array<string, mixed>
     * }
     */
    public function initiatePayment(Order $order, Payment $payment, array $options = []): array
    {
        $reference = ($payment->provider_reference && $payment->provider_reference !== $order->number)
            ? $payment->provider_reference
            : Payment::generateTransactionId();

        $payload = array_merge($payment->provider_payload ?? [], [
            'mode' => 'simulated',
            'order_number' => $order->number,
            'initiated_at' => now()->toIso8601String(),
            'method' => $payment->method,
            'test_outcomes' => ['success', 'failure', 'pending'],
            'environment' => config('shestyle.payment.mode', 'mock'),
        ]);

        $payment->update([
            'provider' => 'mock',
            'provider_reference' => $reference,
            'status' => 'pending',
            'provider_payload' => $payload,
        ]);

        $amountRupees = round(((int) $payment->amount_minor) / 100, 2);

        return [
            'provider' => 'mock',
            'reference' => $reference,
            'amount' => $amountRupees,
            'formatted_amount' => '₹'.number_format($amountRupees, 0),
            'amount_minor' => (int) $payment->amount_minor,
            'currency' => $payment->currency,
            'status' => 'pending',
            'payment_url' => url('/api/customer/orders/'.$order->id.'/mock-pay'),
            'instructions' => 'Simulated demo payment provider. Call POST /api/customer/orders/'.$order->id.'/mock-pay with action=success|failure|pending to simulate outcomes.',
            'payload' => $payload,
        ];
    }

    /**
     * @return array{
     *     provider: string,
     *     reference: string,
     *     status: string,
     *     amount: float,
     *     formatted_amount: string,
     *     amount_minor: int,
     *     payload: array<string, mixed>
     * }
     */
    public function getPaymentStatus(Payment $payment): array
    {
        $amountRupees = round(((int) $payment->amount_minor) / 100, 2);

        return [
            'provider' => 'mock',
            'reference' => (string) $payment->provider_reference,
            'status' => $payment->status,
            'amount' => $amountRupees,
            'formatted_amount' => '₹'.number_format($amountRupees, 0),
            'amount_minor' => (int) $payment->amount_minor,
            'payload' => $payment->provider_payload ?? [],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     reference: string,
     *     status: string,
     *     raw_payload: array<string, mixed>
     * }
     */
    public function processCallback(array $payload): array
    {
        $status = match ($payload['action'] ?? $payload['status'] ?? $payload['outcome'] ?? 'success') {
            'success', 'paid' => 'paid',
            'failure', 'failed' => 'failed',
            default => 'pending',
        };

        return [
            'reference' => (string) ($payload['reference'] ?? $payload['provider_reference'] ?? ''),
            'status' => $status,
            'raw_payload' => $payload,
        ];
    }
}
