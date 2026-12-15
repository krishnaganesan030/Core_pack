<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ManualOrderService;
use App\Services\OrderStatusService;
use App\Services\ProductTaxCalculationService;
use App\Services\ShopSettingsService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'confirmed', 'placed' => 'Order Placed',
                        'shipped' => 'Shipped',
                        'delivered' => 'Delivered',
                        'pending_payment' => 'Pending Payment',
                        'cancellation_requested' => 'Cancellation Requested',
                        'return_requested' => 'Return Requested',
                        'refund_pending' => 'Refund Pending',
                        'partially_refunded' => 'Partially Refunded',
                        default => str($state ?? '')->replace('_', ' ')->title()->toString(),
                    }),
                TextColumn::make('payment_status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'paid' ? 'Paid' : 'Not paid')
                    ->color(fn (?string $state): string => $state === 'paid' ? 'success' : 'warning'),
                TextColumn::make('items_count')->counts('items')->label('Items'),
                TextColumn::make('tax_minor')->label('Tax (₹)')->formatStateUsing(fn (int $state): string => '₹'.number_format($state / 100, 2)),
                TextColumn::make('total_minor')->label('Total (₹)')->formatStateUsing(fn (int $state): string => '₹'.number_format($state / 100, 2)),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['pending_payment' => 'Awaiting payment', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'return_requested' => 'Return requested', 'returned' => 'Returned', 'refund_pending' => 'Refund pending', 'refunded' => 'Refunded']),
                SelectFilter::make('payment_status')->options(['paid' => 'Paid', 'pending' => 'Not paid']),
                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ])
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('download_invoice')
                    ->label('Download invoice')
                    ->tooltip('Download invoice')
                    ->icon('heroicon-m-arrow-down-tray')
                    ->iconButton()
                    ->color('gray')
                    ->url(fn (Order $record): string => route('admin.orders.invoice.download', ['order' => $record]))
                    ->openUrlInNewTab(),
                EditAction::make()
                    ->label('Edit order')
                    ->tooltip('Edit order')
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->color('primary')
                    ->slideOver()
                    ->modalWidth('4xl')
                    ->mutateRecordDataUsing(function (Order $record, array $data): array {
                        $subtotalMinor = 0;
                        $taxMinor = 0;
                        $calc = app(ProductTaxCalculationService::class);

                        $data['manual_items'] = $record->items
                            ->filter(fn ($item): bool => $item->product_id !== null)
                            ->map(function ($item) use (&$subtotalMinor, &$taxMinor, $calc): array {
                                $product = $item->product;
                                $unitPrice = $item->unit_price_minor ?? ($product?->sale_price_minor ?? $product?->price_minor ?? 0);
                                $lineSubtotal = (int) ($unitPrice * $item->quantity);
                                $effectiveBps = $product ? $product->effectiveTaxRateBasisPoints() : (int) round(($item->tax_rate_percent ?? 5.0) * 100);
                                $line = $calc->calculateLine($unitPrice, $item->quantity, $effectiveBps);
                                $subtotalMinor += $lineSubtotal;
                                $taxMinor += $line['line_tax_minor'];

                                return [
                                    'product_id' => $item->product_id,
                                    'product_name' => $item->product_name ?? $product?->name,
                                    'sku' => $item->sku ?? $product?->sku,
                                    'quantity' => $item->quantity,
                                    'stock_quantity' => $product?->stock_quantity ?? 0,
                                    'price_display' => '₹ '.number_format($unitPrice / 100, 2),
                                ];
                            })
                            ->values()
                            ->all();

                        $shippingMinor = (int) ($record->shipping_minor ?? app(ShopSettingsService::class)->shippingMinor($subtotalMinor) ?? 0);
                        $totalMinor = $subtotalMinor + $taxMinor + $shippingMinor;

                        $shippingMinor = (int) ($record->shipping_minor ?? app(ShopSettingsService::class)->shippingMinor($subtotalMinor) ?? 0);
                        $totalMinor = $subtotalMinor + $taxMinor + $shippingMinor;

                        $data['financial_subtotal'] = '₹ '.number_format($subtotalMinor / 100, 2);
                        $data['financial_tax'] = '₹ '.number_format($taxMinor / 100, 2);
                        $data['financial_total'] = '₹ '.number_format($totalMinor / 100, 2);

                        $addr = $record->shipping_address_snapshot ?? [];
                        $data['shipping_recipient_name'] = $addr['recipient_name'] ?? null;
                        $data['shipping_phone'] = $addr['phone'] ?? null;
                        $data['shipping_line_1'] = $addr['line_1'] ?? null;
                        $data['shipping_city'] = $addr['city'] ?? null;
                        $data['shipping_state'] = $addr['state'] ?? null;
                        $data['shipping_pincode'] = $addr['pincode'] ?? $addr['postal_code'] ?? null;
                        $data['shipping_country'] = $addr['country'] ?? 'India';

                        return $data;
                    })
                    ->using(function (Order $record, array $data): Order {
                        $items = $data['manual_items'] ?? null;

                        // Delivery address is customer-submitted and strictly read-only on order edit

                        unset(
                            $data['manual_items'],
                            $data['financial_subtotal'],
                            $data['financial_tax'],
                            $data['financial_total'],
                            $data['shipping_recipient_name'],
                            $data['shipping_phone'],
                            $data['shipping_line_1'],
                            $data['shipping_city'],
                            $data['shipping_state'],
                            $data['shipping_pincode'],
                            $data['shipping_country']
                        );
                        $record->update(array_intersect_key($data, array_flip(['payment_status', 'shipping_carrier', 'tracking_number', 'customer_note'])));

                        if (isset($data['payment_status'])) {
                            if ($data['payment_status'] === 'paid') {
                                $payment = $record->payments()->latest()->first();
                                if ($payment) {
                                    $payment->update(['status' => 'completed', 'verified_at' => now()]);
                                } else {
                                    $record->payments()->create([
                                        'provider' => 'manual',
                                        'provider_reference' => Payment::generateTransactionId(),
                                        'method' => 'manual_admin',
                                        'status' => 'completed',
                                        'amount_minor' => $record->total_minor,
                                        'currency' => $record->currency ?: 'INR',
                                        'verified_at' => now(),
                                    ]);
                                }
                            } elseif ($data['payment_status'] === 'pending') {
                                $payment = $record->payments()->latest()->first();
                                if ($payment) {
                                    $payment->update(['status' => 'pending', 'verified_at' => null]);
                                }
                            }
                        }

                        if (is_array($items) && $items !== []) {
                            $record = app(ManualOrderService::class)->replaceItems($record, $items, (int) auth()->id());
                        }

                        return $record->refresh();
                    }),
                DeleteAction::make()
                    ->label('Delete order')
                    ->tooltip('Delete order')
                    ->icon('heroicon-m-trash')
                    ->iconButton()
                    ->color('danger')
                    ->requiresConfirmation(),
                Action::make('update_status')
                    ->label('Update status')
                    ->tooltip('Update status')
                    ->icon('heroicon-m-arrow-path')
                    ->iconButton()
                    ->color('gray')
                    ->form(fn (Order $record): array => [
                        Select::make('status')
                            ->label('New Order Status')
                            ->options(app(OrderStatusService::class)->adminAvailableTransitions($record))
                            ->default(match ($record->status) {
                                'shipped' => 'delivered',
                                'confirmed', 'placed', 'processing' => 'shipped',
                                'delivered' => 'returned',
                                default => 'shipped',
                            })
                            ->required()
                            ->live(),
                        Select::make('return_reason')
                            ->label('Return / Cancellation Reason')
                            ->options([
                                'Accidentally placed order' => 'Accidentally placed order',
                                'Discovered a cheaper price elsewhere' => 'Discovered a cheaper price elsewhere',
                                'No longer want the item' => 'No longer want the item',
                                'Order was placed by mistake' => 'Order was placed by mistake',
                                'Shipping is delayed' => 'Shipping is delayed',
                                'Customer requested cancellation' => 'Customer requested cancellation',
                                'Product return requested' => 'Product return requested',
                                'Defective or wrong item' => 'Defective or wrong item',
                            ])
                            ->default('Customer requested cancellation')
                            ->visible(fn (Get $get): bool => in_array($get('status'), ['cancelled', 'returned'], true))
                            ->required(fn (Get $get): bool => in_array($get('status'), ['cancelled', 'returned'], true))
                            ->live(),
                        Textarea::make('customer_note')
                            ->label('Customer notes (Optional)')
                            ->placeholder('Optional notes attached to the order record')
                            ->rows(2)
                            ->default(fn (Order $record): ?string => $record->customer_note),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $status = $data['status'];
                        $reason = $data['return_reason'] ?? null;
                        $finalNote = in_array($status, ['cancelled', 'returned'], true) && $reason
                            ? $reason
                            : 'Status updated to '.$status;
                        if (array_key_exists('customer_note', $data)) {
                            $record->customer_note = $data['customer_note'];
                            $record->save();
                        }
                        app(OrderStatusService::class)->transition($record, $status, $finalNote, Auth::id(), true);
                    })
                    ->visible(fn (Order $record): bool => app(OrderStatusService::class)->adminAvailableTransitions($record) !== []),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('downloadInvoices')
                        ->label('Download invoices')
                        ->icon('heroicon-o-archive-box-arrow-down')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => redirect()->route('admin.orders.invoices.download-selected', [
                            'orders' => $records->modelKeys(),
                        ])),
                ])->label('Bulk actions'),
            ])
            ->defaultSort('created_at', 'desc');

        return SheStyleUi::decorateListTable($table);
    }
}
