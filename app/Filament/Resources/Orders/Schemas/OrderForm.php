<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\ProductTaxCalculationService;
use App\Services\ShopSettingsService;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Customer and delivery')
                    ->visibleOn('create')
                    ->schema([
                        Select::make('manual_customer_id')->label('Existing customer')->required()->searchable()->live()
                            ->getSearchResultsUsing(fn (string $search): array => User::query()
                                ->where('role', 'customer')
                                ->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                                ->orderBy('name')->limit(50)->get()->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} — {$user->email}"])->all())
                            ->getOptionLabelUsing(fn ($value): ?string => ($customer = User::query()->where('role', 'customer')->find($value))
                                ? "{$customer->name} — {$customer->email}"
                                : null),
                        Select::make('manual_address_id')->label('Saved delivery address')->required()->searchable()->live()
                            ->options(fn (Get $get): array => Address::query()->where('user_id', $get('manual_customer_id'))
                                ->orderByDesc('is_default')->get()->mapWithKeys(fn (Address $address): array => [
                                    $address->id => ($address->label ? "[{$address->label}] " : '').implode(', ', array_filter([$address->recipient_name, $address->line_1, $address->city, $address->postal_code])),
                                ])->all())
                            ->disabled(fn (Get $get): bool => blank($get('manual_customer_id'))),
                        Placeholder::make('address_preview')
                            ->label('Delivery Address (Read-only)')
                            ->columnSpanFull()
                            ->visible(fn (Get $get): bool => filled($get('manual_address_id')))
                            ->content(function (Get $get): HtmlString {
                                $address = Address::find($get('manual_address_id'));
                                if (! $address) {
                                    return new HtmlString('');
                                }

                                return new HtmlString(
                                    '<div style="background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 8px; padding: 10px 14px; font-size: 13px; color: #334155;">'
                                    .'<div><strong>Recipient:</strong> '.e($address->recipient_name).' ('.e($address->phone).')</div>'
                                    .'<div><strong>Address:</strong> '.e($address->line_1).($address->line_2 ? ', '.e($address->line_2) : '').', '.e($address->city).', '.e($address->state).' - '.e($address->postal_code).', '.e($address->country_code ?? 'IN').'</div>'
                                    .'</div>'
                                );
                            }),
                        Select::make('billing_address_type')
                            ->label('Billing Address')
                            ->options([
                                'same_as_shipping' => 'Same as delivery address',
                                'custom' => 'Choose a different billing address',
                            ])
                            ->default('same_as_shipping')
                            ->live(),
                        Select::make('manual_billing_address_id')
                            ->label('Saved billing address')
                            ->visible(fn (Get $get): bool => $get('billing_address_type') === 'custom')
                            ->options(fn (Get $get): array => Address::query()->where('user_id', $get('manual_customer_id'))
                                ->orderByDesc('is_default')->get()->mapWithKeys(fn (Address $address): array => [
                                    $address->id => ($address->label ? "[{$address->label}] " : '').implode(', ', array_filter([$address->recipient_name, $address->line_1, $address->city, $address->postal_code])),
                                ])->all())
                            ->live(),
                        Select::make('payment_method')
                            ->label('Payment method')
                            ->options([
                                'manual' => 'Manual payment',
                            ])
                            ->required()
                            ->default('manual'),
                        Select::make('payment_status')
                            ->label('Payment status')
                            ->options([
                                'paid' => 'Paid',
                                'pending' => 'Not paid',
                            ])
                            ->required()
                            ->default('paid'),
                    ])->columns(2)->columnSpanFull(),
                Section::make('Order products')
                    ->description('Only active products with available stock can be ordered. Tax is added using the unit price slab: 5% below ₹2,500 and 18% at or above ₹2,500. Totals and inventory are recalculated on save.')
                    ->visibleOn('create')
                    ->schema([
                        Repeater::make('manual_items')->label('Products')->required()->minItems(1)->schema([
                            Select::make('product_id')->label('Product')->required()->searchable()->preload()
                                ->options(fn (): array => Product::query()->where('status', 'active')
                                    ->orderBy('name')->get()->mapWithKeys(fn (Product $product): array => [
                                        $product->id => "{$product->name} (Available Stock: {$product->stock_quantity}) — ₹".number_format($product->price_minor / 100, 2),
                                    ])->all())
                                ->getOptionLabelUsing(fn ($value): ?string => ($product = Product::query()->find($value))
                                    ? "{$product->name} (Available Stock: {$product->stock_quantity}) — ₹".number_format($product->price_minor / 100, 2)
                                    : null)
                                ->live()
                                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                    if ($state) {
                                        $product = Product::find($state);
                                        if ($product) {
                                            $unitPrice = (int) ($product->sale_price_minor ?? $product->price_minor);
                                            $set('stock_quantity', $product->stock_quantity);
                                            $set('price_display', '₹ '.number_format($unitPrice / 100, 2));
                                        }
                                    } else {
                                        $set('stock_quantity', null);
                                        $set('price_display', null);
                                    }
                                    self::recalculateFinancials($set, $get);
                                })
                                ->columnSpanFull(),
                            TextInput::make('quantity')->label('Quantity')->integer()->minValue(1)->default(1)->required()->live(debounce: 300)
                                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                    self::recalculateFinancials($set, $get);
                                }),
                            TextInput::make('price_display')->label('Unit Price')->disabled()->dehydrated(false),
                            TextInput::make('stock_quantity')->label('Available stock')->disabled()->dehydrated(false),
                        ])->columns(3)->addActionLabel('Add product')->columnSpanFull()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                self::recalculateFinancials($set, $get);
                            }),
                    ])->columns(2)->columnSpanFull(),
                Section::make('Order summary')->schema([
                    TextInput::make('number')->disabled(),
                    TextInput::make('email')->disabled(),
                    TextInput::make('status')
                        ->formatStateUsing(fn (?string $state): string => match ($state) {
                            'pending_payment' => 'Pending Payment',
                            'cancellation_requested' => 'Cancellation Requested',
                            'return_requested' => 'Return Requested',
                            'refund_pending' => 'Refund Pending',
                            'partially_refunded' => 'Partially Refunded',
                            default => str($state ?? '')->replace('_', ' ')->title()->toString(),
                        })
                        ->disabled()
                        ->helperText('Change order state with the audited status action in the order list.'),
                    Select::make('payment_status')
                        ->label('Payment status')
                        ->options([
                            'pending' => 'Not paid',
                            'paid' => 'Paid',
                        ])
                        ->required(),
                    TextInput::make('total_minor')->label('Total (₹)')->formatStateUsing(fn ($state) => '₹'.number_format(((int) $state) / 100, 2))->disabled(),
                    TextInput::make('tax_minor')->label('Tax (₹)')->formatStateUsing(fn ($state) => '₹'.number_format(((int) $state) / 100, 2))->disabled(),
                    TextInput::make('shipping_carrier')
                        ->label('Shipping carrier')
                        ->default(fn (): string => (string) (Setting::query()->where('key', 'shipping_carrier_default')->where('is_pending', false)->value('value') ?: 'Standard Delivery (Expected arrival within 3 days)'))
                        ->maxLength(120),
                    TextInput::make('tracking_number')
                        ->label('Tracking number')
                        ->placeholder('e.g. 25487722')
                        ->maxLength(255),
                ])->columns(2)->visibleOn('edit')->columnSpanFull(),
                Section::make('Delivery address')
                    ->description('Customer-submitted delivery address (Read-only)')
                    ->visibleOn('edit')
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('shipping_recipient_name')->label('Recipient Name')->maxLength(120)->readOnly(),
                        TextInput::make('shipping_phone')->label('Phone')->tel()->maxLength(30)->readOnly(),
                        TextInput::make('shipping_line_1')->label('Street address')->maxLength(255)->columnSpan(2)->readOnly(),
                        TextInput::make('shipping_city')->label('City')->maxLength(100)->readOnly(),
                        TextInput::make('shipping_state')->label('State')->maxLength(100)->readOnly(),
                        TextInput::make('shipping_pincode')->label('PIN / Postal code')->maxLength(20)->readOnly(),
                        TextInput::make('shipping_country')->label('Country')->default('India')->maxLength(100)->readOnly(),
                    ])->columns(2),
                Section::make('Order items')->visibleOn('edit')->columnSpanFull()->schema([
                    Repeater::make('manual_items')->label('Items')->minItems(1)->schema([
                        Select::make('product_id')->label('Product')->required()->searchable()->preload()
                            ->options(fn (): array => Product::query()->where('status', 'active')
                                ->orderBy('name')->get()->mapWithKeys(fn (Product $product): array => [
                                    $product->id => "{$product->name} — {$product->sku}",
                                ])->all())
                            ->getOptionLabelUsing(fn ($value): ?string => ($product = Product::query()->find($value))
                                ? "{$product->name} — {$product->sku}"
                                : null)
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ($state) {
                                    $product = Product::find($state);
                                    if ($product) {
                                        $unitPrice = (int) ($product->sale_price_minor ?? $product->price_minor);
                                        $set('product_name', $product->name);
                                        $set('sku', $product->sku);
                                        $set('stock_quantity', $product->stock_quantity);
                                        $set('price_display', '₹ '.number_format($unitPrice / 100, 2));
                                    }
                                } else {
                                    $set('product_name', null);
                                    $set('sku', null);
                                    $set('stock_quantity', null);
                                    $set('price_display', null);
                                }
                                self::recalculateFinancials($set, $get);
                            })
                            ->columnSpanFull(),
                        TextInput::make('quantity')->label('Quantity')->integer()->minValue(1)->required()->live(debounce: 300)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                self::recalculateFinancials($set, $get);
                            }),
                        TextInput::make('price_display')->label('Price')->disabled()->dehydrated(false),
                        TextInput::make('sku')->label('SKU')->disabled()->dehydrated(),
                        TextInput::make('stock_quantity')->label('Available stock')->disabled()->dehydrated(false),
                        TextInput::make('product_name')->label('Product name')->disabled()->dehydrated()->hidden(),
                    ])->columns(2)->columnSpanFull()
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            self::recalculateFinancials($set, $get);
                        })
                        ->addActionLabel('Add product')
                        ->disabled(fn (?Order $record): bool => ! $record || $record->status !== 'pending_payment' || $record->payment_status !== 'pending')
                        ->helperText('Items can be adjusted only while payment is pending. Stock and order totals update together.'),
                ]),
                Section::make('Financials')->columnSpanFull()->schema([
                    TextInput::make('financial_subtotal')
                        ->label('Subtotal')
                        ->disabled()
                        ->dehydrated(false)
                        ->afterStateHydrated(function (TextInput $component, $state, ?Order $record) {
                            if ($state) {
                                $component->state($state);

                                return;
                            }
                            if ($record) {
                                $subtotal = $record->subtotal_minor ?? max(0, $record->total_minor - $record->tax_minor - $record->shipping_minor);
                                $component->state('₹ '.number_format($subtotal / 100, 2));
                            }
                        })
                        ->placeholder('₹ 0.00'),
                    TextInput::make('financial_tax')
                        ->label('Tax (total)')
                        ->disabled()
                        ->dehydrated(false)
                        ->afterStateHydrated(function (TextInput $component, $state, ?Order $record) {
                            if ($state) {
                                $component->state($state);

                                return;
                            }
                            if ($record) {
                                $component->state('₹ '.number_format(($record->tax_minor ?? 0) / 100, 2));
                            }
                        })
                        ->placeholder('₹ 0.00'),
                    TextInput::make('financial_total')
                        ->label('Total')
                        ->disabled()
                        ->dehydrated(false)
                        ->afterStateHydrated(function (TextInput $component, $state, ?Order $record) {
                            if ($state) {
                                $component->state($state);

                                return;
                            }
                            if ($record) {
                                $component->state('₹ '.number_format(($record->total_minor ?? 0) / 100, 2));
                            }
                        })
                        ->placeholder('₹ 0.00'),
                ])->columns(3),
            ]);
    }

    public static function recalculateFinancials(callable $set, callable $get): void
    {
        $items = $get('manual_items') ?? [];
        $subtotalMinor = 0;
        $taxMinor = 0;
        $calc = app(ProductTaxCalculationService::class);
        foreach ($items as $item) {
            $pid = $item['product_id'] ?? null;
            $qty = (int) ($item['quantity'] ?? 0);
            if ($pid && $qty > 0) {
                $prod = Product::find($pid);
                if ($prod) {
                    $unitPrice = (int) ($prod->sale_price_minor ?? $prod->price_minor);
                    $subtotalMinor += ($unitPrice * $qty);
                    $line = $calc->calculateLine($unitPrice, $qty, $prod->effectiveTaxRateBasisPoints());
                    $taxMinor += $line['line_tax_minor'];
                }
            }
        }
        $shippingMinor = (int) (app(ShopSettingsService::class)->shippingMinor($subtotalMinor) ?? 0);
        $totalMinor = $subtotalMinor + $taxMinor + $shippingMinor;

        $set('financial_subtotal', '₹ '.number_format($subtotalMinor / 100, 2));
        $set('financial_tax', '₹ '.number_format($taxMinor / 100, 2));
        $set('financial_total', '₹ '.number_format($totalMinor / 100, 2));

        // Sync with Order summary card
        $set('total_minor', $totalMinor);
        $set('tax_minor', $taxMinor);
    }
}
