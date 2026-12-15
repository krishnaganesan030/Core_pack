<?php

namespace App\Enums;

enum DuplicateHandlingMode: string
{
    case SkipAndReuse = 'skip_and_reuse';
    case RejectWithError = 'reject_with_error';
    case ReplaceExisting = 'replace_existing';

    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            self::SkipAndReuse->value => 'Skip & Reuse Existing Asset (Zero Duplication)',
            self::RejectWithError->value => 'Reject Upload with Validation Error',
            self::ReplaceExisting->value => 'Replace Existing File (Preserve ID & Links)',
        ];
    }
}
