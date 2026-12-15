<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Models\Product;
use App\Services\InventoryAdjustmentService;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('name')
                    ->label('Product')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(function (string $state, Product $record): string {
                        $imagePath = $record->primaryImage?->path;
                        $imageUrl = $imagePath ? asset('storage/'.$imagePath) : asset('images/dashboard/pearl-earrings.jpg');

                        return view('filament.tables.columns.product-cell', [
                            'name' => $state,
                            'image' => $imageUrl,
                            'record' => $record,
                        ])->render();
                    })
                    ->html(),

                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->placeholder('Uncategorised')
                    ->sortable(),

                TextColumn::make('price_minor')
                    ->label('Price')
                    ->sortable()
                    ->formatStateUsing(fn (int $state): string => '₹'.number_format($state / 100)),

                TextColumn::make('stock_quantity')
                    ->label('Stock')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->formatStateUsing(function (?string $state): string {
                        $status = strtolower($state ?? 'draft');
                        $badgeClass = match ($status) {
                            'active', 'published' => 'ss-status-published',
                            'inactive' => 'ss-status-archived',
                            'draft' => 'ss-status-draft',
                            default => 'ss-status-draft',
                        };

                        $label = match ($status) {
                            'active', 'published' => 'Active',
                            'inactive' => 'Inactive',
                            'draft' => 'Draft',
                            default => ucfirst($status),
                        };

                        return '<span class="ss-status-badge '.$badgeClass.'"><span class="ss-badge-dot">●</span> '.e($label).'</span>';
                    })
                    ->html(),

                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->sortable()
                    ->dateTime('M j, Y'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->placeholder('All Categories'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'draft' => 'Draft',
                    ])
                    ->placeholder('All Status'),

                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkActive')
                        ->label('Mark Active')
                        ->icon('heroicon-o-check-circle')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'active'])),
                    BulkAction::make('bulkInactive')
                        ->label('Mark Inactive')
                        ->icon('heroicon-o-pause')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'inactive'])),
                    BulkAction::make('bulkDraft')
                        ->label('Move to Draft')
                        ->icon('heroicon-o-document')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'draft'])),
                ])
                    ->label('Bulk actions')
                    ->icon('heroicon-m-chevron-down')
                    ->color('gray')
                    ->extraAttributes(['class' => 'ss-bulk-pill ss-bulk-dropdown']),

                BulkAction::make('setStatus')
                    ->label('Change Status')
                    ->icon('heroicon-m-chevron-down')
                    ->color('gray')
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'draft' => 'Draft',
                            ])->required(),
                    ])
                    ->action(fn (Collection $records, array $data) => $records->each->update(['status' => $data['status']]))
                    ->extraAttributes(['class' => 'ss-bulk-pill ss-bulk-status']),

                BulkAction::make('adjustStock')
                    ->label('Update Stock')
                    ->icon('heroicon-m-chevron-down')
                    ->color('gray')
                    ->schema([
                        TextInput::make('quantity_delta')
                            ->label('Quantity Adjustment')
                            ->helperText('Enter positive number to add (+10), or negative to decrease (-5).')
                            ->integer()
                            ->required(),
                        Select::make('reason')
                            ->label('Reason (Optional)')
                            ->options([
                                'stock_received' => 'Stock received / Restocked',
                                'stock_correction' => 'Inventory count correction',
                            ])
                            ->default('stock_received'),
                    ])
                    ->action(function (Collection $records, array $data): void {
                        foreach ($records as $product) {
                            app(InventoryAdjustmentService::class)->adjust(
                                $product,
                                (int) $data['quantity_delta'],
                                $data['reason'] ?? 'stock_received',
                                auth()->id(),
                            );
                        }
                    })
                    ->extraAttributes(['class' => 'ss-bulk-pill ss-bulk-stock']),

                DeleteBulkAction::make()
                    ->label('Delete Selected')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->extraAttributes(['class' => 'ss-bulk-pill ss-bulk-delete']),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->color('danger')
                    ->extraAttributes(['class' => 'ss-row-action-btn ss-btn-edit']),
                DeleteAction::make()
                    ->icon('heroicon-m-trash')
                    ->iconButton()
                    ->color('danger')
                    ->extraAttributes(['class' => 'ss-row-action-btn ss-btn-delete']),
            ])
            ->defaultSort('updated_at', 'desc')
            ->deferLoading(false)
            ->defaultPaginationPageOption(5)
            ->paginationPageOptions([5, 10, 25, 50]);

        return SheStyleUi::decorateListTable($table);
    }
}
