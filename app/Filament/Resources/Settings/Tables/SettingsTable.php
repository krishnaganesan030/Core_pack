<?php

namespace App\Filament\Resources\Settings\Tables;

use App\Models\Setting;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class SettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->searchable()->sortable(),
                TextColumn::make('value')
                    ->formatStateUsing(function (?string $state, Setting $record): string {
                        return preg_match('/secret|password|token|credential|private|access[_\\.]?key|api[_\\.]?key/i', $record->key)
                            ? '••••••••'
                            : (string) Str::limit($state ?? '', 45);
                    })
                    ->placeholder('Not set'),
                IconColumn::make('is_pending')->boolean()->label('Needs review'),
            ])
            ->filters([
                TernaryFilter::make('is_pending')->label('Review status'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
