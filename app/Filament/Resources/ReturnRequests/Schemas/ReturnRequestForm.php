<?php

namespace App\Filament\Resources\ReturnRequests\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReturnRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Return request')->schema([
                    TextInput::make('order.number')->label('Order')->disabled()->dehydrated(false),
                    TextInput::make('orderItem.product_name')->label('Product')->disabled()->dehydrated(false),
                    TextInput::make('user.name')->label('Customer')->disabled()->dehydrated(false),
                    TextInput::make('quantity')->numeric()->disabled()->dehydrated(false),
                    TextInput::make('reason')->disabled()->dehydrated(false),
                    TextInput::make('refund_method')->disabled()->dehydrated(false),
                    Textarea::make('comments')->disabled()->dehydrated(false)->columnSpanFull(),
                    FileUpload::make('evidence_path')->label('Private evidence photo')->disk('local')->directory('return-evidence')->visibility('private')->disabled()->dehydrated(false)->downloadable()->columnSpanFull(),
                    Select::make('status')->options(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'])->required()->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
