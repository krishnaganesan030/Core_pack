<?php

namespace App\Contracts;

use App\Models\Order;
use App\Models\Payment;

interface PaymentProvider
{
    /**
     * @param  array<string, mixed>  $options
     * @return array{
     *     provider: string,
     *     reference: string,
     *     amount_minor: int,
     *     currency: string,
     *     status: string,
     *     payment_url: ?string,
     *     instructions: ?string,
     *     payload: array<string, mixed>
     * }
     */
    public function initiatePayment(Order $order, Payment $payment, array $options = []): array;

    /**
     * @return array{
     *     provider: string,
     *     reference: string,
     *     status: string,
     *     amount_minor: int,
     *     payload: array<string, mixed>
     * }
     */
    public function getPaymentStatus(Payment $payment): array;

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     reference: string,
     *     status: string,
     *     raw_payload: array<string, mixed>
     * }
     */
    public function processCallback(array $payload): array;
}
