<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Filament\Support\DateRangeFilter;
use App\Filament\Support\SheStyleUi;
use App\Mail\ContactMessageReply;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        $table = $table
            ->columns([
                TextColumn::make('name')->label('Contact')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->searchable(),
                TextColumn::make('subject')->limit(48)->placeholder('No subject'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'read' => 'Read',
                        'replied', 'resolved' => 'Replied',
                        default => 'Unread',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'read' => 'gray',
                        'replied', 'resolved' => 'success',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Received')->dateTime('M j, Y g:i A')->sortable(),
                TextColumn::make('updated_at')->label('Updated')->dateTime('M j, Y g:i A')->sortable(),
            ])
            ->searchable(['subject', 'message'])
            ->filters([
                Filter::make('status')
                    ->label('Status')
                    ->schema([
                        Select::make('value')->label('Status')->options([
                            'unread' => 'Unread',
                            'read' => 'Read',
                            'replied' => 'Replied',
                        ])->placeholder('All statuses')->searchable(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $status): Builder => $status === 'replied'
                            ? $query->whereIn('status', ['replied', 'resolved'])
                            : $query->whereIn('status', $status === 'unread' ? ['unread', 'new'] : ['read']),
                    )),
                DateRangeFilter::make(['created_at' => 'Received date and time', 'updated_at' => 'Updated date and time']),
            ], layout: FiltersLayout::Modal)
            ->filtersFormColumns(1)
            ->recordActions([
                ViewAction::make()->modalWidth('3xl')->schema([
                    TextInput::make('name')->label('Name'),
                    TextInput::make('email')->label('Email'),
                    TextInput::make('phone')->label('Phone'),
                    TextInput::make('subject')->label('Subject'),
                    Textarea::make('message')->label('Message')->rows(8)->columnSpanFull(),
                    TextInput::make('status')->label('Status'),
                    DateTimePicker::make('created_at')->label('Received'),
                ]),
                Action::make('mark_read')
                    ->label('Mark read')
                    ->icon('heroicon-o-envelope-open')
                    ->color('gray')
                    ->action(fn (ContactMessage $record) => $record->update(['status' => 'read']))
                    ->visible(fn (ContactMessage $record): bool => ! in_array($record->status, ['read', 'replied', 'resolved'], true)),
                Action::make('mark_unread')
                    ->label('Mark unread')
                    ->icon('heroicon-o-envelope')
                    ->color('gray')
                    ->action(fn (ContactMessage $record) => $record->update(['status' => 'unread']))
                    ->visible(fn (ContactMessage $record): bool => in_array($record->status, ['read', 'replied', 'resolved'], true)),
                Action::make('reply')
                    ->label('Send reply')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->modalWidth('3xl')
                    ->modalHeading('Send reply')
                    ->schema([
                        TextInput::make('to')->label('Send to')->email()->default(fn (ContactMessage $record): string => $record->email)->disabled()->dehydrated(false),
                        TextInput::make('subject')->required()->maxLength(255)
                            ->default(fn (ContactMessage $record): string => 'Re: '.($record->subject ?: 'Your message to Accessories')),
                        RichEditor::make('body')
                            ->label('Reply')
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                                ['attachFiles'],
                                ['undo', 'redo'],
                            ])
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('contact-replies')
                            ->fileAttachmentsVisibility('public')
                            ->preventFileAttachmentPathTampering(allowFilePathUsing: fn (string $file): bool => str_starts_with($file, 'contact-replies/'))
                            ->minHeight('10rem')
                            ->maxHeight('16rem')
                            ->required()
                            ->maxLength(10000)
                            ->columnSpanFull(),
                    ])
                    ->action(function (ContactMessage $record, array $data): void {
                        try {
                            Mail::to($record->email)->send(new ContactMessageReply(
                                contactName: $record->name,
                                replySubject: $data['subject'],
                                replyBody: $data['body'],
                            ));
                        } catch (Throwable $exception) {
                            report($exception);
                            Notification::make()->danger()->title('The reply could not be sent.')->body('Check the mail transport and try again.')->send();

                            return;
                        }

                        $record->update(['status' => 'replied']);
                        Notification::make()->success()->title('Reply sent')->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);

        $table->modelLabel('message')->pluralModelLabel('messages');

        return SheStyleUi::decorateListTable($table);
    }
}
