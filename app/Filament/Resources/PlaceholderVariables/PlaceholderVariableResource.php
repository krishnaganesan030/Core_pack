<?php

namespace App\Filament\Resources\PlaceholderVariables;

use App\Filament\Resources\PlaceholderVariables\Pages\CreatePlaceholderVariable;
use App\Filament\Resources\PlaceholderVariables\Pages\EditPlaceholderVariable;
use App\Filament\Resources\PlaceholderVariables\Pages\ListPlaceholderVariables;
use App\Models\PlaceholderVariable;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PlaceholderVariableResource extends Resource
{
    protected static ?string $model = PlaceholderVariable::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket';

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Placeholder Variables';

    protected static ?int $navigationSort = 45;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Variable Definition')->schema([
                Grid::make(2)->schema([
                    TextInput::make('key')
                        ->label('Variable Key (Token)')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->helperText('Format: {{key}} (lowercase snake_case, e.g. store_name)')
                        ->maxLength(100),
                    TextInput::make('label')
                        ->label('Friendly Label')
                        ->required()
                        ->maxLength(150),
                ]),
                Textarea::make('sample_value')
                    ->label('Replacement Value')
                    ->required()
                    ->rows(2)
                    ->maxLength(255),
                TextInput::make('description')
                    ->label('Description / Usage Note (Optional)')
                    ->placeholder('Where this variable should be used')
                    ->maxLength(500),
                Toggle::make('is_active')
                    ->label('Active (Enable replacement globally)')
                    ->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('Note: You can create new variables here and edit your custom variables. Global storefront variables are synced from System → Settings and must be edited in the Settings page.')
            ->columns([
                TextColumn::make('label')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('token')
                    ->label('Token')
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->copyMessage('Copied token!')
                    ->searchable(),
                TextColumn::make('sample_value')
                    ->label('Replacement Value')
                    ->getStateUsing(function (PlaceholderVariable $record): string {
                        $settingKey = match ($record->key) {
                            'support_email' => 'contact_email',
                            'support_phone', 'contact_phone' => 'contact_phone',
                            default => $record->key,
                        };
                        $live = \App\Models\Setting::query()->where('key', $settingKey)->value('value');

                        return $live !== null && $live !== '' ? (string) $live : (string) ($record->sample_value ?? '');
                    })
                    ->limit(35)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                IconColumn::make('is_system')
                    ->label('System')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(PlaceholderVariable::CATEGORIES),
            ])
            ->recordActions([
                Action::make('copy_token')
                    ->label('Copy')
                    ->icon('heroicon-m-clipboard-document')
                    ->color('gray')
                    ->action(function (PlaceholderVariable $record): void {
                        Notification::make()
                            ->title("Copied {$record->token}!")
                            ->success()
                            ->send();
                    }),
                Action::make('edit_in_settings')
                    ->label('Settings')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->color('gray')
                    ->visible(fn (PlaceholderVariable $record): bool => in_array($record->key, ['site_name', 'company_name', 'support_email', 'support_phone', 'contact_phone', 'company_address', 'support_hours'], true))
                    ->url(fn (): string => url('/admin/settings')),
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-m-pencil-square')
                    ->visible(fn (PlaceholderVariable $record): bool => ! in_array($record->key, ['site_name', 'company_name', 'support_email', 'support_phone', 'contact_phone', 'company_address', 'support_hours'], true))
                    ->url(fn (PlaceholderVariable $record): string => PlaceholderVariableResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function ($records): void {
                            $deleted = 0;
                            $skipped = 0;
                            foreach ($records as $record) {
                                if ($record->is_system) {
                                    $skipped++;
                                    continue;
                                }
                                $record->delete();
                                $deleted++;
                            }
                            Notification::make()
                                ->title("Deleted {$deleted} variable(s)".($skipped ? " ({$skipped} system variable(s) skipped)" : ''))
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultPaginationPageOption(25)
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlaceholderVariables::route('/'),
            'create' => CreatePlaceholderVariable::route('/create'),
            'edit' => EditPlaceholderVariable::route('/{record}/edit'),
        ];
    }
}
