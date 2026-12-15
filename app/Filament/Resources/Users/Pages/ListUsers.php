<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Exports\Users\StaffUserExporter;
use App\Filament\Imports\Users\StaffUserImporter;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadSampleTemplate')->label('Download Sample Template')->url(asset('downloads/staff-user-import-template.csv')),
            ImportAction::make('importStaff')->label('Import Users')->importer(StaffUserImporter::class)
                ->modalDescription('New staff accounts need a unique email and a temporary password with at least 12 characters, uppercase and lowercase letters, and a number.'),
            ExportAction::make('exportStaff')->label('Export Users')->exporter(StaffUserExporter::class)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('role', ['admin', 'staff'])),
            CreateAction::make()->slideOver(),
        ];
    }
}
