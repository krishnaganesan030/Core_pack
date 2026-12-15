<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class ProductTaxCalculationService
{
    public const LOWER_RATE_BASIS_POINTS = 500;

    public const HIGHER_RATE_BASIS_POINTS = 1800;

    public const HIGHER_RATE_THRESHOLD_MINOR = 250000;

    /** @return array{tax_rate_basis_points: int, unit_tax_minor: int, line_subtotal_minor: int, line_tax_minor: int, line_total_with_tax_minor: int} */
    public function calculateLine(int $unitPriceMinor, int $quantity, ?int $customRateBasisPoints = null): array
    {
        if ($unitPriceMinor < 0 || $quantity < 1 || $unitPriceMinor > intdiv(PHP_INT_MAX, $quantity)) {
            throw ValidationException::withMessages(['cart' => 'The selected product price or quantity is invalid.']);
        }

        $rate = $customRateBasisPoints ?? $this->rateForUnitPrice($unitPriceMinor);
        $lineSubtotal = $unitPriceMinor * $quantity;
        $unitTax = $this->roundBasisPoints($unitPriceMinor, $rate);

        if ($unitTax > intdiv(PHP_INT_MAX, $quantity)) {
            throw ValidationException::withMessages(['cart' => 'The selected product line total is too large to calculate safely.']);
        }

        $lineTax = $unitTax * $quantity;

        if ($lineTax > PHP_INT_MAX - $lineSubtotal) {
            throw ValidationException::withMessages(['cart' => 'The selected product line total is too large to calculate safely.']);
        }

        return [
            'tax_rate_basis_points' => $rate,
            'unit_tax_minor' => $unitTax,
            'line_subtotal_minor' => $lineSubtotal,
            'line_tax_minor' => $lineTax,
            'line_total_with_tax_minor' => $lineSubtotal + $lineTax,
        ];
    }

    public function rateForUnitPrice(int $unitPriceMinor): int
    {
        if ($unitPriceMinor < 0) {
            throw ValidationException::withMessages(['price' => 'Product price cannot be negative.']);
        }

        return $unitPriceMinor >= self::HIGHER_RATE_THRESHOLD_MINOR
            ? self::HIGHER_RATE_BASIS_POINTS
            : self::LOWER_RATE_BASIS_POINTS;
    }

    private function roundBasisPoints(int $amountMinor, int $rateBasisPoints): int
    {
        $whole = intdiv($amountMinor, 10000) * $rateBasisPoints;
        $remainder = ($amountMinor % 10000) * $rateBasisPoints;

        return $whole + intdiv($remainder + 5000, 10000);
    }
}
