<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Support\DateRangeFilter;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->placeholder('—')->searchable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('email_verified_at')
                    ->label('Verified')
                    ->badge()
                    ->getStateUsing(fn ($record): string => $record->email_verified_at ? 'Verified' : 'Unverified')
                    ->color(fn (string $state): string => $state === 'Verified' ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('role')->badge(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('is_active')->label('Status')->options([1 => 'Active', 0 => 'Inactive']),
                SelectFilter::make('role')->options(['admin' => 'Admin', 'customer' => 'Customer', 'staff' => 'Staff']),
                DateRangeFilter::make(['created_at' => 'Created date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteUsers')->label('Delete selected users')->requiresConfirmation()
                        ->action(fn (Collection $records): int => $records->filter(fn ($record): bool => $record->getKey() !== Auth::id())->each->delete()->count()),
                    BulkAction::make('changeStatus')->label('Change status')->schema([
                        Select::make('is_active')->label('Status')->options([1 => 'Active', 0 => 'Inactive'])->required(),
                    ])->action(function (Collection $records, array $data): void {
                        $isActive = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);

                        foreach ($records as $record) {
                            if ($record->getKey() !== Auth::id()) {
                                $record->update(['is_active' => $isActive]);
                            }
                        }
                    }),
                ])->label('Bulk actions'),
            ])
            ->recordActions([
                Action::make('sendVerificationLink')
                    ->label('Send Verification Link')
                    ->icon('heroicon-o-envelope')
                    ->color('warning')
                    ->visible(fn ($record): bool => $record->email_verified_at === null)
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $url = URL::temporarySignedRoute(
                            'api.customer.auth.verify-email',
                            now()->addHours(24),
                            ['user' => $record->id, 'hash' => sha1((string) $record->email)],
                        );

                        $sent = app(\App\Services\EmailTemplateRenderer::class)->sendTo(
                            $record->email,
                            'verification',
                            'Verify your email address',
                            'Hello {{ customer_name }}, please verify your email: {{ verification_url }}',
                            ['customer_name' => $record->name, 'verification_url' => $url],
                        );

                        if ($sent) {
                            Notification::make()->title("Verification link sent to {$record->email}.")->success()->send();
                        } else {
                            Notification::make()->title('Unable to send verification email. Check SMTP settings.')->danger()->send();
                        }
                    }),
                Action::make('markVerified')
                    ->label('Mark Verified')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn ($record): bool => $record->email_verified_at === null)
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->forceFill(['email_verified_at' => now()])->save();
                        Notification::make()->title("{$record->email} marked as verified.")->success()->send();
                    }),
                EditAction::make()->slideOver(),
                DeleteAction::make()->visible(fn ($record): bool => $record->getKey() !== Auth::id())->requiresConfirmation(),
            ])
            ->defaultSort('name');
    }
}
