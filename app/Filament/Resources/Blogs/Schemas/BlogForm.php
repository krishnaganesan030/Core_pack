<?php

namespace App\Filament\Resources\Blogs\Schemas;

use App\Filament\Resources\JournalCategories\Schemas\JournalCategoryForm;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(2)
                    ->schema([
                        Section::make('Post Content')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Title')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $set, $record) => $record === null ? $set('slug', Str::slug((string) $state)) : null),
                                TextInput::make('slug')
                                    ->label('Slug')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255),
                                Textarea::make('excerpt')
                                    ->label('Short Description')
                                    ->rows(2),
                                RichEditor::make('body')
                                    ->label('Content')
                                    ->required()
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'underline', 'strike', 'link'],
                                        ['h2', 'h3', 'blockquote'],
                                        ['bulletList', 'orderedList'],
                                        ['undo', 'redo'],
                                    ]),
                            ]),
                    ]),

                Group::make()
                    ->columnSpan(1)
                    ->schema([
                        Section::make('Image')
                            ->schema([
                                \Filament\Schemas\Components\View::make('filament.components.media-picker-box'),
                                \App\Filament\Forms\Components\MediaLibraryPicker::make('media_asset_ids', multiple: false, folder: 'blogs')
                                    ->extraFieldWrapperAttributes(['class' => 'hidden']),
                                FileUpload::make('cover_image_path')
                                    ->extraFieldWrapperAttributes(['class' => 'hidden'])
                                    ->label('Featured Image')
                                    ->image()
                                    ->disk('public')
                                    ->directory('blogs')
                                    ->openable()
                                    ->downloadable(),
                                TextInput::make('cover_image_alt_text')
                                    ->label('Image Alt Text')
                                    ->maxLength(255),
                            ]),

                        Section::make('Static Placeholders')
                            ->schema([
                                \App\Filament\Components\PlaceholderPalette::make('body')->columnSpanFull(),
                            ]),

                        Section::make('Settings')
                            ->schema([
                                Select::make('blog_category_id')
                                    ->label('Category')
                                    ->relationship('category', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm(JournalCategoryForm::fields())
                                    ->editOptionForm(JournalCategoryForm::fields())
                                    ->createOptionAction(fn (Action $action) => $action->authorize(fn (): bool => auth()->user()?->canManage('journal_categories.manage') ?? false))
                                    ->editOptionAction(fn (Action $action, Select $component) => $action->authorize(fn (): bool => $component->getSelectedRecord() !== null && (auth()->user()?->canManage('journal_categories.manage') ?? false))),
                                Select::make('status')
                                    ->label('Status')
                                    ->options([
                                        'active' => 'Active',
                                        'inactive' => 'Inactive',
                                    ])
                                    ->default('active')
                                    ->native(false)
                                    ->required()
                                    ->afterStateHydrated(function (Select $component, mixed $state): void {
                                        $normalized = strtolower((string) $state);
                                        $component->state(in_array($normalized, ['active', 'published', '1', 'true'], true) ? 'active' : 'inactive');
                                    }),
                                TextInput::make('author_name')
                                    ->label('Author Name')
                                    ->maxLength(255),
                                TextInput::make('reading_time_minutes')
                                    ->label('Reading Time (Minutes)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(999)
                                    ->suffix('min'),
                            ]),
                    ]),
            ]);
    }
}
