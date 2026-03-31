<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lesson extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'is_preview' => 'boolean',
        'require_watch_full' => 'boolean',
        'require_quiz_pass' => 'boolean',
        'duration_seconds' => 'integer',
        'sort_order' => 'integer',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    /**
     * Relasi ke Komentar Diskusi
     * Mengambil komentar level parent (pertanyaan siswa).
     */
    public function comments(): HasMany
    {
        return $this->hasMany(LessonComment::class)
            ->whereNull('parent_id')
            ->orderBy('is_pinned', 'desc')
            ->orderBy('created_at', 'desc');
    }
}