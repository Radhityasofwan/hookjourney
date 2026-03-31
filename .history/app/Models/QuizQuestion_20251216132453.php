<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    use HasFactory; 
    // Hapus BelongsToMerchant karena tabel ini tidak punya merchant_id

    protected $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
        'score_weight' => 'integer',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        // FIX: Sesuaikan foreign key dengan migration (quiz_question_id)
        return $this->hasMany(QuizOption::class, 'quiz_question_id');
    }
}