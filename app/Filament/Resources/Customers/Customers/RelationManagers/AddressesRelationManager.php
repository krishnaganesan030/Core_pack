<?php

namespace App\Filament\Resources\Customers\Customers\RelationManagers;

use App\Filament\Support\SheStyleUi;
use App\Models\Address;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    protected static ?string $recordTitleAttribute = 'recipient_name';

    protected static ?string $title = 'Customer Addresses';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Address Details')->schema([
                    Select::make('label')
                        ->label('Address Type / Label')
                        ->options([
                            'Home' => 'Home',
                            'Work' => 'Work',
                            'Other' => 'Other',
                        ])
                        ->default('Home')
                        ->required(),
                    TextInput::make('recipient_name')
                        ->label('Recipient Name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->label('Phone Number')
                        ->tel()
                        ->required()
                        ->maxLength(30),
                    TextInput::make('line_1')
                        ->label('Street Address / Line 1')
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(2),
                    TextInput::make('line_2')
                        ->label('Apartment, Suite, Unit, etc. (Line 2)')
                        ->maxLength(255)
                        ->columnSpan(2),
                    TextInput::make('city')
                        ->label('City')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('state')
                        ->label('State')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('postal_code')
                        ->label('PIN / Postal Code')
                        ->required()
                        ->maxLength(20),
                    TextInput::make('country_code')
                        ->label('Country Code')
                        ->default('IN')
                        ->required()
                        ->maxLength(2),
                    Toggle::make('is_default')
                        ->label('Set as Default Delivery Address')
                        ->helperText('Setting this as default will automatically unset any other default address for this customer.')
                        ->columnSpanFull(),
                ])->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return SheStyleUi::decorateListTable(
            $table
                ->recordTitleAttribute('recipient_name')
                ->columns([
                    TextColumn::make('label')
                        ->label('Type')
                        ->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'Home' => 'success',
                            'Work' => 'info',
                            default => 'gray',
                        }),
                    TextColumn::make('recipient_name')->label('Recipient')->searchable(),
                    TextColumn::make('phone')->label('Phone')->searchable(),
                    TextColumn::make('line_1')
                        ->label('Address')
                        ->formatStateUsing(fn ($record) => implode(', ', array_filter([$record->line_1, $record->line_2, $record->city, $record->state, $record->postal_code]))),
                    IconColumn::make('is_default')
                        ->label('Default')
                        ->boolean(),
                ])
                ->headerActions([
                    CreateAction::make()
                        ->mutateFormDataUsing(function (array $data): array {
                            $user = $this->getOwnerRecord();
                            if ($user->addresses()->count() === 0 || ($data['is_default'] ?? false)) {
                                $user->addresses()->update(['is_default' => false]);
                                $data['is_default'] = true;
                            }

                            return $data;
                        }),
                ])
                ->recordActions([
                    Action::make('set_default')
                        ->label('Make Default')
                        ->tooltip('Set as default delivery address')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->visible(fn (Address $record): bool => ! $record->is_default)
                        ->action(function (Address $record): void {
                            $this->getOwnerRecord()->addresses()->update(['is_default' => false]);
                            $record->update(['is_default' => true]);
                            Notification::make()->title('Default address updated')->success()->send();
                        }),
                    EditAction::make()
                        ->mutateFormDataUsing(function (array $data, Address $record): array {
                            if (($data['is_default'] ?? false) === true) {
                                $this->getOwnerRecord()->addresses()->where('id', '!=', $record->id)->update(['is_default' => false]);
                            }

                            return $data;
                        })
                        ->after(function (Address $record): void {
                            // If no address is default, keep this one default
                            if (! $this->getOwnerRecord()->addresses()->where('is_default', true)->exists()) {
                                $record->update(['is_default' => true]);
                            }
                        }),
                    DeleteAction::make()
                        ->after(function (Address $record): void {
                            if ($record->is_default || ! $this->getOwnerRecord()->addresses()->where('is_default', true)->exists()) {
                                $this->getOwnerRecord()->addresses()->orderBy('id')->first()?->update(['is_default' => true]);
                            }
                        }),
                ])
        );
    }
}
