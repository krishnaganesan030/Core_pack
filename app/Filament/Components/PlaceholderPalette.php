<?php

namespace App\Filament\Components;

use App\Models\PlaceholderVariable;
use App\Models\Setting;
use App\Services\PlaceholderResolverService;
use Filament\Schemas\Components\View;

class PlaceholderPalette
{
    public static function make(string $targetField = 'guideline_text', ?string $category = null): View
    {
        return View::make('filament.components.placeholder-palette')
            ->viewData(function () use ($targetField, $category): array {
                $settingsValues = Setting::query()
                    ->whereIn('key', [
                        'site_name',
                        'company_name',
                        'support_email',
                        'contact_phone',
                        'company_address',
                        'support_hours',
                    ])
                    ->pluck('value', 'key')
                    ->toArray();

                $defaultSettingsVars = collect([
                    'site_name' => 'Store / Site name',
                    'company_name' => 'Company name',
                    'support_email' => 'Support / Contact email',
                    'contact_phone' => 'Contact phone',
                    'company_address' => 'Company address',
                    'support_hours' => 'Support hours',
                ])->map(fn (string $desc, string $key): array => [
                    'key' => $key,
                    'token' => '{{'.$key.'}}',
                    'category' => 'store',
                    'description' => $desc,
                    'value' => (string) ($settingsValues[$key] ?? ''),
                    'sample_value' => (string) ($settingsValues[$key] ?? ''),
                ]);

                $dbVars = collect(app(PlaceholderResolverService::class)->getActiveVariables())
                    ->when($category !== null, fn ($c) => $c->filter(fn (array $v): bool => $v['category'] === $category || $v['category'] === 'general'))
                    ->reject(fn (array $v): bool => $defaultSettingsVars->has($v['key'] ?? ''));

                $variables = $defaultSettingsVars
                    ->concat($dbVars)
                    ->groupBy('category')
                    ->toArray();

                return [
                    'targetField' => $targetField,
                    'categoryFilter' => $category,
                    'variables' => $variables,
                    'categories' => array_merge(
                        ['store' => 'Store Settings'],
                        PlaceholderVariable::CATEGORIES,
                    ),
                ];
            });
    }
}
