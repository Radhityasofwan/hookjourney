<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'is_preview' => 'boolean',
        'require_watch_full' => 'boolean', // [BARU]
        'require_quiz_pass' => 'boolean',  // [BARU]
        'sort_order' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}