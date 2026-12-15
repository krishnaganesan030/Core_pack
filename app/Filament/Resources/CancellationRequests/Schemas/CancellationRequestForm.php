<?php

namespace App\Filament\Resources\CancellationRequests\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CancellationRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cancellation request')->schema([
                    TextInput::make('order.number')->label('Order')->disabled()->dehydrated(false),
                    TextInput::make('user.name')->label('Customer')->disabled()->dehydrated(false),
                    TextInput::make('reason')->disabled()->dehydrated(false),
                    Textarea::make('comments')->disabled()->dehydrated(false)->columnSpanFull(),
                    Select::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])->required()->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
