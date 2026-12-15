<?php

namespace App\Services\Payment;

use App\Contracts\PaymentProvider;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Services\OrderStatusService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected PaymentProvider $provider,
        protected OrderStatusService $orderStatusService,
    ) {}

    public function getProvider(): PaymentProvider
    {
        return $this->provider;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function initiate(Order $order, string $method = 'mock_card', ?string $idempotencyKey = null, array $options = []): array
    {
        return DB::transaction(function () use ($order, $method, $idempotencyKey, $options): array {
            $payment = $order->payments()->where('status', 'pending')->latest()->first();

            if (! $payment) {
                $payment = Payment::query()->create([
                    'order_id' => $order->id,
                    'provider' => 'mock',
                    'method' => $method,
                    'status' => 'pending',
                    'amount_minor' => $order->total_minor,
                    'currency' => $order->currency ?: 'INR',
                    'idempotency_key' => $idempotencyKey ?: (string) Str::uuid(),
                ]);
            } else {
                $payment->update([
                    'method' => $method,
                    'amount_minor' => $order->total_minor,
                ]);
            }

            return $this->provider->initiatePayment($order, $payment, $options);
        });
    }

    public function simulate(Order $order, string $outcome = 'success', ?string $note = null): Order
    {
        if (config('shestyle.payment.mode') !== 'mock') {
            throw ValidationException::withMessages([
                'payment' => 'Mock payment simulation is disabled when SHESTYLE_PAYMENT_MODE is not mock.',
            ]);
        }

        return DB::transaction(function () use ($order, $outcome, $note): Order {
            $lockedOrder = Order::query()->with(['payments', 'items'])->lockForUpdate()->findOrFail($order->id);

            $payment = $lockedOrder->payments()->latest()->first();
            if (! $payment) {
                $payment = Payment::query()->create([
                    'order_id' => $lockedOrder->id,
                    'provider' => 'mock',
                    'provider_reference' => Payment::generateTransactionId(),
                    'method' => 'mock_card',
                    'status' => 'pending',
                    'amount_minor' => $lockedOrder->total_minor,
                    'currency' => $lockedOrder->currency ?: 'INR',
                    'idempotency_key' => (string) Str::uuid(),
                ]);
            }

            if ($outcome === 'success') {
                $payment->update([
                    'status' => 'paid',
                    'verified_at' => now(),
                    'provider_payload' => array_merge($payment->provider_payload ?? [], [
                        'simulation' => 'success',
                        'simulated_at' => now()->toIso8601String(),
                        'note' => $note,
                    ]),
                ]);

                $lockedOrder->update(['payment_status' => 'paid']);

                if ($lockedOrder->status === 'pending_payment') {
                    $this->orderStatusService->transition(
                        $lockedOrder,
                        'confirmed',
                        $note ?: 'Payment confirmed via mock provider.',
                        $lockedOrder->user_id
                    );
                }
            } elseif ($outcome === 'failure') {
                $payment->update([
                    'status' => 'failed',
                    'provider_payload' => array_merge($payment->provider_payload ?? [], [
                        'simulation' => 'failure',
                        'simulated_at' => now()->toIso8601String(),
                        'note' => $note,
                    ]),
                ]);

                $lockedOrder->update(['payment_status' => 'failed']);

                OrderStatusHistory::query()->create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $lockedOrder->user_id,
                    'from_status' => $lockedOrder->status,
                    'to_status' => $lockedOrder->status,
                    'note' => $note ?: 'Payment attempt failed.',
                    'visible_to_customer' => true,
                ]);
            } else { // pending
                $payment->update([
                    'status' => 'pending',
                    'provider_payload' => array_merge($payment->provider_payload ?? [], [
                        'simulation' => 'pending',
                        'simulated_at' => now()->toIso8601String(),
                        'note' => $note,
                    ]),
                ]);

                $lockedOrder->update(['payment_status' => 'pending']);

                OrderStatusHistory::query()->create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $lockedOrder->user_id,
                    'from_status' => $lockedOrder->status,
                    'to_status' => $lockedOrder->status,
                    'note' => $note ?: 'Payment pending verification.',
                    'visible_to_customer' => true,
                ]);
            }

            return $lockedOrder->fresh(['items', 'payments', 'statusHistory']);
        });
    }
}
