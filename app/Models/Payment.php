<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = ['order_id', 'provider', 'provider_reference', 'method', 'status', 'amount_minor', 'currency', 'idempotency_key', 'provider_payload', 'verified_at'];

    protected function casts(): array
    {
        return ['provider_payload' => 'array', 'verified_at' => 'datetime'];
    }

    public static function generateTransactionId(): string
    {
        $year = date('Y');
        $randomHex = strtoupper(bin2hex(random_bytes(6)));

        return sprintf('TXN-%s-%s', $year, $randomHex);
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            if (empty($payment->provider_reference) || $payment->provider_reference === $payment->order?->number) {
                $payment->provider_reference = static::generateTransactionId();
            }
            if (empty($payment->idempotency_key)) {
                $payment->idempotency_key = (string) Str::uuid();
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
