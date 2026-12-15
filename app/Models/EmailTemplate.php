<?php

namespace App\Models;

use Database\Factories\EmailTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    /** @use HasFactory<EmailTemplateFactory> */
    use HasFactory;

    protected $fillable = ['key', 'name', 'subject', 'body', 'available_variables', 'is_active'];

    protected function casts(): array
    {
        return ['available_variables' => 'array', 'is_active' => 'boolean'];
    }
}
