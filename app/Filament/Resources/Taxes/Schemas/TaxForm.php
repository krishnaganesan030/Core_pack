<?php

namespace App\Filament\Resources\Taxes\Schemas;

use App\Models\Setting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class TaxForm
{
    public static function configure(Schema $schema): Schema
    {
        $indianStates = [
            'Andhra Pradesh' => 'Andhra Pradesh',
            'Arunachal Pradesh' => 'Arunachal Pradesh',
            'Assam' => 'Assam',
            'Bihar' => 'Bihar',
            'Chhattisgarh' => 'Chhattisgarh',
            'Delhi' => 'Delhi',
            'Goa' => 'Goa',
            'Gujarat' => 'Gujarat',
            'Haryana' => 'Haryana',
            'Himachal Pradesh' => 'Himachal Pradesh',
            'Jharkhand' => 'Jharkhand',
            'Karnataka' => 'Karnataka',
            'Kerala' => 'Kerala',
            'Madhya Pradesh' => 'Madhya Pradesh',
            'Maharashtra' => 'Maharashtra',
            'Manipur' => 'Manipur',
            'Meghalaya' => 'Meghalaya',
            'Mizoram' => 'Mizoram',
            'Nagaland' => 'Nagaland',
            'Odisha' => 'Odisha',
            'Punjab' => 'Punjab',
            'Rajasthan' => 'Rajasthan',
            'Sikkim' => 'Sikkim',
            'Tamil Nadu' => 'Tamil Nadu',
            'Telangana' => 'Telangana',
            'Tripura' => 'Tripura',
            'Uttar Pradesh' => 'Uttar Pradesh',
            'Uttarakhand' => 'Uttarakhand',
            'West Bengal' => 'West Bengal',
        ];

        return $schema
            ->components([
                Section::make('GST tax profile')
                    ->description('Evaluated against the order total value (< ₹2,500 -> 5%, >= ₹2,500 -> 18%).')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(120),
                        TextInput::make('rate_basis_points')
                            ->label('IGST / Total GST Rate (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->live(onBlur: true)
                            ->formatStateUsing(fn ($state): ?string => $state === null ? null : number_format(((int) $state) / 100, 2, '.', ''))
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $rate = is_numeric($state) ? (float) $state : 0.0;
                                $half = number_format($rate / 2, 2, '.', '');
                                $set('cgst_rate', $half);
                                $set('sgst_rate', $half);
                            })
                            ->dehydrateStateUsing(function ($state): int {
                                $rate = (string) $state;
                                if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $rate)) {
                                    throw new \InvalidArgumentException('Enter a tax rate with no more than two decimal places.');
                                }
                                [$whole, $fraction] = array_pad(explode('.', $rate, 2), 2, '');

                                return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
                            }),
                        TextInput::make('min_order_amount')
                            ->label('Min. Order Total (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('max_order_amount')
                            ->label('Max. Order Total (₹)')
                            ->numeric()
                            ->minValue(0)
                            ->nullable()
                            ->helperText('Inclusive upper bound. Leave blank for no upper limit.'),
                        TextInput::make('cgst_rate')
                            ->label('CGST Rate (%)')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (TextInput $component, $record): void {
                                $rate = $record ? ($record->rate_basis_points / 100) : 0;
                                $component->state(number_format($rate / 2, 2, '.', ''));
                            })
                            ->helperText('Half of total GST rate for same-state orders.'),
                        TextInput::make('sgst_rate')
                            ->label('SGST Rate (%)')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (TextInput $component, $record): void {
                                $rate = $record ? ($record->rate_basis_points / 100) : 0;
                                $component->state(number_format($rate / 2, 2, '.', ''));
                            })
                            ->helperText('Half of total GST rate for same-state orders.'),
                        Toggle::make('is_active')
                            ->label('Is active')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
