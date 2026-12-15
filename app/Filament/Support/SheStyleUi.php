<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\FiltersResetActionPosition;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

final class SheStyleUi
{
    public static function heading(string $title, ?string $icon = null): string|HtmlString
    {
        if ($icon === null) {
            return $title;
        }

        return new HtmlString(
            '<span class="ss-page-heading" style="display:inline-flex;align-items:center;gap:10px;vertical-align:middle;max-height:42px;">'.
            '<span class="ss-page-heading-icon" aria-hidden="true" style="display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;min-width:34px;max-width:34px;min-height:34px;max-height:34px;border-radius:10px;background:#FDEBF0;color:#D94B7A;flex-shrink:0;vertical-align:middle;overflow:hidden;">'.self::iconSvg($icon).'</span>'.
            '<span class="ss-page-heading-text" style="vertical-align:middle;line-height:1.2;">'.e($title).'</span>'.
            '</span>'
        );
    }

    public static function decorateListTable(Table $table, bool $circularReset = false): Table
    {
        return $table
            ->recordUrl(null)
            ->recordAction(null)
            ->filtersLayout(FiltersLayout::Modal)
            ->filtersTriggerAction(
                fn (Action $action): Action => $action
                    ->slideOver()
                    ->modalHeading('Filter Records')
                    ->modalWidth('md')
            )
            ->filtersFormColumns(1)
            ->filtersFormWidth('md')
            ->filtersResetActionPosition(FiltersResetActionPosition::Footer)
            ->filtersApplyAction(
                fn (Action $action): Action => $action
                    ->label('Apply Filters')
                    ->color('primary')
                    ->extraAttributes(['class' => 'ss-btn-apply-filters'])
            )
            ->filtersResetAction(
                fn (Action $action): Action => $action
                    ->label($circularReset ? '' : 'Reset')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->extraAttributes([
                        'class' => $circularReset
                            ? 'ss-btn-reset ss-btn-reset-circle'
                            : 'ss-btn-reset',
                    ])
            );
    }

    private static function iconSvg(string $icon): string
    {
        $svgAttrs = 'width="20" height="20" style="width:20px;height:20px;min-width:20px;max-width:20px;min-height:20px;max-height:20px;display:block;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';

        return match ($icon) {
            'book' => '<svg '.$svgAttrs.'><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
            'journal' => '<svg '.$svgAttrs.'><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
            'cms' => '<svg '.$svgAttrs.'><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
            default => '<svg '.$svgAttrs.'><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        };
    }
}
