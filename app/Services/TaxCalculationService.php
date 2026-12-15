<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Tax;

class TaxCalculationService
{
    /**
     * Calculate order-total slab GST and CGST/SGST vs IGST split.
     *
     * @return array<string, mixed>
     */
    public function calculateForOrder(float $orderTotal, ?string $customerState = null): array
    {
        $taxableAmount = round(max(0, $orderTotal), 2);

        $slab = Tax::query()
            ->where('is_active', true)
            ->where('min_order_amount', '<=', $taxableAmount)
            ->where(function ($q) use ($taxableAmount): void {
                $q->whereNull('max_order_amount')->orWhere('max_order_amount', '>=', $taxableAmount);
            })
            ->orderByDesc('min_order_amount')
            ->first();

        $taxRate = $slab
            ? round($slab->rate_basis_points / 100, 2)
            : ($taxableAmount < 2500 ? 5.0 : 18.0);

        $storeState = trim((string) (Setting::query()->where('key', 'store_state')->value('value') ?? 'Karnataka'));
        $resolvedCustomerState = trim((string) ($customerState ?? ''));

        $normalizeState = static fn (string $s): string => (string) preg_replace('/[^a-z0-9]/', '', strtolower($s));

        $isSameState = $resolvedCustomerState !== ''
            && $normalizeState($storeState) === $normalizeState($resolvedCustomerState);

        $totalTaxAmount = round($taxableAmount * ($taxRate / 100), 2);

        if ($isSameState) {
            $cgstRate = round($taxRate / 2, 2);
            $sgstRate = round($taxRate / 2, 2);
            $igstRate = 0.0;
            $cgstAmount = round($totalTaxAmount / 2, 2);
            $sgstAmount = round($totalTaxAmount - $cgstAmount, 2);
            $igstAmount = 0.0;
            $taxMode = 'cgst_sgst';
        } else {
            $cgstRate = 0.0;
            $sgstRate = 0.0;
            $igstRate = $taxRate;
            $cgstAmount = 0.0;
            $sgstAmount = 0.0;
            $igstAmount = $totalTaxAmount;
            $taxMode = 'igst';
        }

        $grandTotal = round($taxableAmount + $totalTaxAmount, 2);

        return [
            'order_total' => $taxableAmount,
            'taxable_amount' => $taxableAmount,
            'tax_rate' => $taxRate,
            'tax_mode' => $taxMode,
            'is_same_state' => $isSameState,
            'store_state' => $storeState,
            'customer_state' => $resolvedCustomerState,
            'cgst_rate' => $cgstRate,
            'cgst_amount' => $cgstAmount,
            'sgst_rate' => $sgstRate,
            'sgst_amount' => $sgstAmount,
            'igst_rate' => $igstRate,
            'igst_amount' => $igstAmount,
            'total_tax_amount' => $totalTaxAmount,
            'grand_total' => $grandTotal,
            'payable_total' => $grandTotal,
        ];
    }
}
