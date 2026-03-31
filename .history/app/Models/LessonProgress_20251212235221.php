<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    use HasFactory;
    use \App\Models\Concerns\BelongsToMerchant;

    protected $table = 'lesson_progress'; // ✅ penting
    protected $guarded = [];              // ✅ mass assignment aman

    protected $casts = [
        'video_completed_at' => 'datetime',
        'quiz_passed_at' => 'datetime',
        'completed_at' => 'datetime',
        'watched_seconds' => 'integer',
        'watched_percent' => 'integer',
        'last_position_seconds' => 'integer',
    ];
}
