<?php

namespace App\Filament\Resources\Customers\Customers\Tables;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\EmailTemplateRenderer;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->label('Role')->badge()->color('info')->sortable(),
                TextColumn::make('gender')
                    ->label('Gender')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'female' => 'Female',
                        'male' => 'Male',
                        'other' => 'Other',
                        'prefer_not_to_say' => 'Prefer not to say',
                        default => '—',
                    })
                    ->toggleable(),
                TextColumn::make('date_of_birth')
                    ->label('DOB')
                    ->date()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('phone')->placeholder('—'),
                TextColumn::make('orders_count')->label('Orders')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_login_at')->label('Last Login')->dateTime()->placeholder('Never')->sortable(),
                TextColumn::make('created_at')->label('Registered')->date()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('email_verified_at')
                    ->label('Email Verified')
                    ->nullable(),
                TernaryFilter::make('is_active')
                    ->label('Account Active'),
                SelectFilter::make('gender')->options([
                    'female' => 'Female',
                    'male' => 'Male',
                    'other' => 'Other',
                    'prefer_not_to_say' => 'Prefer not to say',
                ]),
            ])
            ->recordActions([
                Action::make('resend_verification')
                    ->label('Resend OTP')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Resend Verification OTP')
                    ->modalDescription(fn (User $record): string => "Generate and send a new 4-digit verification OTP to {$record->email}?")
                    ->visible(fn (User $record): bool => $record->email_verified_at === null)
                    ->action(function (User $record): void {
                        $otp = (string) random_int(1000, 9999);
                        DB::table('customer_password_reset_tokens')->updateOrInsert(
                            ['email' => $record->email],
                            ['token' => 'otp:'.Hash::make($otp), 'created_at' => now()],
                        );

                        $emailTemplates = app(EmailTemplateRenderer::class);
                        $verificationUrl = URL::temporarySignedRoute(
                            'api.customer.auth.verify-email',
                            now()->addMinutes(60),
                            ['user' => $record->id, 'hash' => sha1($record->email)],
                        );

                        $sent = $emailTemplates->sendTo(
                            $record->email,
                            'email-verification',
                            'Verify your Accessories account - OTP: '.$otp,
                            'Hello {{ customer_name }}, your 4-digit verification code is **{{ otp }}**. You can also verify your account using this link within 60 minutes: <a href="{{ verification_url }}">{{ verification_url }}</a>',
                            [
                                'customer_name' => $record->name,
                                'otp' => $otp,
                                'verification_url' => $verificationUrl,
                            ],
                        );

                        if ($sent) {
                            Notification::make()
                                ->success()
                                ->title('Verification OTP sent')
                                ->body("A 4-digit verification OTP ({$otp}) has been sent to {$record->email}.")
                                ->send();
                        } else {
                            Notification::make()
                                ->warning()
                                ->title('Email delivery disabled')
                                ->body("SMTP is not currently active. Generated OTP: {$otp}. You can click 'Verify Customer' to mark the customer verified directly.")
                                ->send();
                        }
                    }),
                Action::make('verified_customer')
                    ->label('Verified Customer')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (User $record): bool => $record->email_verified_at !== null)
                    ->tooltip('Customer account is verified')
                    ->modalHeading('Customer Verification Details')
                    ->modalDescription(fn (User $record): string => "{$record->name} ({$record->email}) is verified on ".($record->email_verified_at?->format('d M Y, h:i A') ?? 'record').'.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('verify_email')
                    ->label('Verify Customer')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->modalHeading('Verify Customer Account (OTP)')
                    ->modalDescription(fn (User $record): string => "Verify {$record->email}. You can enter the 4-digit OTP provided by the customer, or confirm to administratively mark the account verified.")
                    ->form([
                        TextInput::make('otp')
                            ->label('4-digit OTP code (Optional)')
                            ->placeholder('Enter 4-digit OTP or leave empty')
                            ->helperText('Leave empty to administratively verify the customer.')
                            ->length(4)
                            ->numeric(),
                    ])
                    ->visible(fn (User $record): bool => $record->email_verified_at === null && (Auth::user()?->isAdmin() ?? false))
                    ->action(function (User $record, array $data): void {
                        if (! empty($data['otp'])) {
                            $reset = DB::table('customer_password_reset_tokens')->where('email', $record->email)->first();
                            if (! $reset || ! str_starts_with($reset->token, 'otp:') || ! Hash::check($data['otp'], substr($reset->token, 4))) {
                                Notification::make()
                                    ->danger()
                                    ->title('Invalid OTP')
                                    ->body("The 4-digit OTP entered is invalid or expired for {$record->email}.")
                                    ->send();

                                return;
                            }
                            DB::table('customer_password_reset_tokens')->where('email', $record->email)->delete();
                        }

                        $record->update(['email_verified_at' => now()]);

                        ActivityLog::query()->create([
                            'user_id' => Auth::id(),
                            'action' => 'customer_email_manually_verified',
                            'subject_type' => User::class,
                            'subject_id' => $record->id,
                            'properties' => [
                                'customer_id' => $record->id,
                                'customer_email' => $record->email,
                                'admin_id' => Auth::id(),
                                'verified_at' => now()->toIso8601String(),
                                'verification_method' => ! empty($data['otp']) ? 'otp_code' : 'admin_override',
                            ],
                        ]);

                        Notification::make()
                            ->success()
                            ->title('Customer verified')
                            ->body("{$record->email} has been marked as verified.")
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->recordActionsColumnLabel('Action')
            ->defaultSort('created_at', 'desc');
    }
}
