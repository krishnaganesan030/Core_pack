<?php

namespace App\Filament\Imports\Users;

use App\Models\User;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class StaffUserImporter extends Importer
{
    protected static ?string $model = User::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')->requiredMappingForNewRecordsOnly()->rules(['required', 'string', 'max:255']),
            ImportColumn::make('email')->requiredMappingForNewRecordsOnly()->rules(['required', 'email', 'max:255']),
            ImportColumn::make('phone')->ignoreBlankState()->rules(['nullable', 'string', 'max:30']),
            ImportColumn::make('password')->requiredMappingForNewRecordsOnly()->ignoreBlankState()->rules(['nullable', 'string', Password::min(12)->mixedCase()->numbers()]),
            ImportColumn::make('permissions')->ignoreBlankState()->rules(['nullable', 'string']),
            ImportColumn::make('is_active')->ignoreBlankState()->rules(['nullable', 'in:0,1,true,false']),
        ];
    }

    public function resolveRecord(): User
    {
        return User::query()->firstOrNew(['email' => $this->data['email'] ?? null]);
    }

    protected function beforeSave(): void
    {
        $duplicateEmailQuery = User::query()->where('email', $this->record->email);

        if ($this->record->exists) {
            $duplicateEmailQuery->where('id', '!=', $this->record->getKey());
        }

        if ($duplicateEmailQuery->exists()) {
            throw ValidationException::withMessages(['email' => 'This email address is already used by another account.']);
        }

        if ($this->record->exists && $this->record->role !== 'staff') {
            throw ValidationException::withMessages(['email' => 'Imports can create or update staff accounts only.']);
        }

        if (! $this->record->exists && blank($this->record->password)) {
            throw ValidationException::withMessages(['password' => 'A temporary password is required for each new staff account.']);
        }

        $this->record->role = 'staff';
        $permissions = $this->data['permissions'] ?? null;

        if (filled($permissions)) {
            $this->record->permissions = collect(explode(',', $permissions))
                ->map(fn (string $permission): string => trim($permission))
                ->filter()
                ->unique()
                ->values()
                ->all();
        } elseif (! $this->record->exists) {
            $this->record->permissions = [];
        }

        if (isset($this->data['is_active'])) {
            $this->record->is_active = filter_var($this->data['is_active'], FILTER_VALIDATE_BOOLEAN);
        } elseif (! $this->record->exists) {
            $this->record->is_active = true;
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Staff import completed: '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed.';
        }

        return $body;
    }
}
