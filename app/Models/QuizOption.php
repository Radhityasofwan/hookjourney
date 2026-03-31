<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizOption extends Model
{
    use HasFactory;
    // Hapus BelongsToMerchant karena tabel ini tidak punya merchant_id

    protected $guarded = [];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function question(): BelongsTo
    {
        // FIX: Sesuaikan foreign key dengan migration (quiz_question_id)
        return $this->belongsTo(QuizQuestion::class, 'quiz_question_id');
    }
}