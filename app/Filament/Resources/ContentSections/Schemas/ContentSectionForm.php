<?php

namespace App\Filament\Resources\ContentSections\Schemas;

use App\Models\ContentSection;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ContentSectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page and section')->schema([
                    Select::make('page_key')->label('Screen / page')->options(ContentSection::pageOptions())->required()->live()->default(fn (): ?string => request()->query('page_key'))->disabledOn('edit'),
                    TextInput::make('section_key')->label('Section key')->required()->maxLength(100)->helperText('Use a short unique key for this section within the selected page.'),
                    TextInput::make('title')->label(fn (Get $get): string => ContentSection::editorFieldLabels((string) ($get('page_key') ?? ''))['title'])->maxLength(255),
                    TextInput::make('heading')->label(fn (Get $get): string => ContentSection::editorFieldLabels((string) ($get('page_key') ?? ''))['heading'])->maxLength(255),
                    TextInput::make('tagline')->label(fn (Get $get): string => 'Supporting line for '.(ContentSection::pageOptions()[(string) $get('page_key')] ?? 'screen'))->maxLength(255),
                    TextInput::make('subline')->label(fn (Get $get): string => 'Secondary heading for '.(ContentSection::pageOptions()[(string) $get('page_key')] ?? 'screen'))->maxLength(500),
                    TextInput::make('button_label')->label(fn (Get $get): string => 'Action label for '.(ContentSection::pageOptions()[(string) $get('page_key')] ?? 'screen'))->maxLength(100),
                    TextInput::make('button_url')->label(fn (Get $get): string => 'Action link for '.(ContentSection::pageOptions()[(string) $get('page_key')] ?? 'screen'))->maxLength(2048),
                    FileUpload::make('image_path')->image()->disk('public')->directory('content/images')->required(fn (Get $get): bool => $get('page_key') === 'branding')->openable()->downloadable(),
                    TextInput::make('image_alt_text')->label('Image alt text')->maxLength(255)->required(fn (Get $get): bool => $get('page_key') === 'branding'),
                    FileUpload::make('video_path')->disk('public')->directory('content/videos')->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])->maxSize(102400)->openable()->downloadable(),
                    TextInput::make('video_url')->url()->maxLength(2048)->helperText('Optional hosted video URL.'),
                    TagsInput::make('tags')->placeholder('Add a tag')->columnSpanFull(),
                    MarkdownEditor::make('body')
                        ->label(fn (Get $get): string => ContentSection::editorFieldLabels((string) ($get('page_key') ?? ''))['body'])
                        ->helperText('Copy for this individual content section. Create separate ordered sections for separate Figma blocks; this is not the whole-page content field.')
                        ->columnSpanFull(),
                    KeyValue::make('settings')->label('Additional content values for this section')->columnSpanFull(),
                    Repeater::make('form_fields')
                        ->label(fn (Get $get): string => ContentSection::editorFieldLabels((string) ($get('page_key') ?? ''))['form_fields'])
                        ->helperText('Configure labels, placeholders, option labels, and action URLs individually. Use this for customer-facing field copy; validation and interaction behavior stay in the frontend/backend.')
                        ->schema([
                            TextInput::make('key')->required()->alphaDash()->maxLength(100),
                            TextInput::make('label')->required()->maxLength(100),
                            TextInput::make('placeholder')->maxLength(255),
                            Select::make('type')->options([
                                'text' => 'Text input',
                                'email' => 'Email input',
                                'tel' => 'Phone input',
                                'password' => 'Password input',
                                'textarea' => 'Text area',
                                'select' => 'Dropdown',
                                'checkbox' => 'Checkbox',
                                'button' => 'Button',
                                'link' => 'Link',
                            ])->required()->live(),
                            Toggle::make('required')->label('Required field'),
                            TextInput::make('url')->label('Action URL')->maxLength(2048),
                            KeyValue::make('options')->label('Dropdown option values and labels')
                                ->keyLabel('Value')
                                ->valueLabel('Label')
                                ->required(fn (Get $get): bool => $get('type') === 'select')
                                ->visible(fn (Get $get): bool => $get('type') === 'select')
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->reorderable()
                        ->collapsible()
                        ->columnSpanFull(),
                ])->columns(2)->columnSpanFull(),
                Section::make('Visibility')->schema([
                    TextInput::make('sort_order')->label('Position')->numeric()->minValue(0)->default(0),
                    Toggle::make('is_active')->default(true),
                    DateTimePicker::make('starts_at'),
                    DateTimePicker::make('ends_at'),
                ])->columns(2)->columnSpanFull(),
            ]);
    }
}
