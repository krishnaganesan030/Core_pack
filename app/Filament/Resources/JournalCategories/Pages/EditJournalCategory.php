<?php

namespace App\Filament\Resources\JournalCategories\Pages;

use App\Filament\Resources\JournalCategories\JournalCategoryResource;
use Filament\Resources\Pages\EditRecord;

class EditJournalCategory extends EditRecord
{
    protected static string $resource = JournalCategoryResource::class;
}
