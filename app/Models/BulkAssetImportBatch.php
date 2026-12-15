<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BulkAssetImportBatch extends Model
{
    protected $fillable = [
        'uuid',
        'uploaded_by',
        'vendor_id',
        'sheet_path',
        'sheet_original_name',
        'zip_path',
        'zip_original_name',
        'total_rows',
        'processed_rows',
        'success_count',
        'reused_count',
        'failed_count',
        'status',
        'error_summary',
        'error_report_path',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'processed_rows' => 'integer',
            'success_count' => 'integer',
            'reused_count' => 'integer',
            'failed_count' => 'integer',
            'vendor_id' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BulkAssetImportBatch $batch): void {
            if (empty($batch->uuid)) {
                $batch->uuid = (string) Str::uuid();
            }
        });
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
