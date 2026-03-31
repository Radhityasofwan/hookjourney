<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Certificate extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'issued_at' => 'datetime',
    ];

    // Auto-generate code saat create
    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->certificate_code)) {
                // Format: CRT-{TAHUN}-{RANDOM 6 CHAR} -> CRT-2024-A1B2C3
                $model->certificate_code = 'CRT-' . date('Y') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}