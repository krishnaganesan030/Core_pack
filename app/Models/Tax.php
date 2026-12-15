<?php

namespace App\Models;

use Database\Factories\TaxFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tax extends Model
{
    /** @use HasFactory<TaxFactory> */
    use HasFactory;

    protected $fillable = ['name', 'rate_basis_points', 'min_order_amount', 'max_order_amount', 'is_active', 'is_inclusive'];

    protected function casts(): array
    {
        return [
            'rate_basis_points' => 'integer',
            'min_order_amount' => 'float',
            'max_order_amount' => 'float',
            'is_active' => 'boolean',
            'is_inclusive' => 'boolean',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
