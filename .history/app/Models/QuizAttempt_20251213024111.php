<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $table = 'quiz_attempts';

    // ✅ penting: attempt_no harus boleh dimass-assign, kalau tidak -> diabaikan -> DB pakai default -> tabrakan unique
    protected $fillable = [
        'merchant_id',
        'quiz_id',
        'lesson_id',
        'user_id',
        'attempt_no',
        'score',
        'is_passed',
        'answers',
    ];

    protected $casts = [
        'attempt_no' => 'integer',
        'score'      => 'integer',
        'is_passed'  => 'boolean',
        'answers'    => 'array',
    ];
}
