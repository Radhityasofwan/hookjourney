<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingPage extends Model
{
    use HasFactory;
    use \App\Models\Concerns\BelongsToMerchant;

    protected $guarded = [];

    // settings disimpan TEXT di sqlite, kita handle manual
    protected function settings(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn ($value) => $value ? json_decode($value, true) : [],
            set: fn ($value) => $value ? json_encode($value, JSON_UNESCAPED_UNICODE) : null,
        );
    }

    public function blocks()
    {
        return $this->hasMany(LandingBlock::class)->orderBy('sort_order');
    }
}
