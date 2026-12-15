<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = ['user_id', 'label', 'email', 'full_name', 'phone', 'address_line1', 'address_line2', 'city', 'district', 'state', 'postal_code', 'country', 'is_default'];

    protected $appends = ['formatted_address'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function getFormattedAddressAttribute(): string
    {
        return implode(', ', array_filter([
            $this->address_line1,
            $this->address_line2,
            $this->city,
            $this->district,
            $this->state,
            $this->postal_code,
            $this->country,
        ]));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
