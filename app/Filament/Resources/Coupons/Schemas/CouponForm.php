<?php

namespace App\Filament\Resources\Coupons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Coupon rules')->schema([
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(100)->dehydrateStateUsing(fn ($state): string => strtoupper((string) $state))->extraInputAttributes(['style' => 'text-transform: uppercase']),
                    Select::make('discount_type')->options(['fixed' => 'Fixed amount', 'percent' => 'Percentage'])->required(),
                    TextInput::make('discount_value')->numeric()->minValue(1)->required()
                        ->helperText('Fixed discount: paise. Percentage discount: basis points (100 = 1%).'),
                    TextInput::make('minimum_subtotal_minor')->label('Minimum subtotal (paise)')->numeric()->minValue(0)->default(0),
                    TextInput::make('maximum_discount_minor')->label('Maximum discount (paise)')->numeric()->minValue(0),
                    TextInput::make('usage_limit')->numeric()->minValue(1),
                    TextInput::make('per_customer_limit')->numeric()->minValue(1),
                    DateTimePicker::make('starts_at'),
                    DateTimePicker::make('ends_at'),
                    Toggle::make('is_active')->default(true),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
