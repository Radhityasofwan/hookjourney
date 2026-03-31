<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $fillable = [
        'merchant_id',
        'quiz_id',
        'lesson_id',
        'user_id',
        'score',
        'is_passed',
        'answers',
    ];

    protected $casts = [
        'answers' => 'array',
        'is_passed' => 'boolean',
    ];
}
