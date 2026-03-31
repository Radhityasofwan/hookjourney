<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'status' => 'string',
        'sort_order' => 'integer',
    ];

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('sort_order');
    }

    // Helper untuk ambil lessons via modules
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }
    
    // [NEW] Relasi Review
    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class)->orderBy('created_at', 'desc');
    }
}