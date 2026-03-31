<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $table = 'lesson_progress';
    protected $guarded = [];

    protected $casts = [
        'video_completed_at' => 'datetime',
        'quiz_passed_at' => 'datetime',
        'completed_at' => 'datetime',
        'watched_seconds' => 'integer',
        'watched_percent' => 'integer',
        'last_position_seconds' => 'integer',
    ];

    /**
     * Relasi ke Lesson.
     * WAJIB ADA agar whereHas('lesson') di CertificateController berfungsi.
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * Relasi ke User (Student).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}