<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingBlock extends Model
{
    use HasFactory;
    use \App\Models\Concerns\BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    // data disimpan TEXT di sqlite
    protected function data(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn ($value) => $value ? json_decode($value, true) : [],
            set: fn ($value) => $value ? json_encode($value, JSON_UNESCAPED_UNICODE) : null,
        );
    }

    // alias: $block->type <-> block_type (biar kompatibel)
    public function getTypeAttribute(): ?string
    {
        return $this->attributes['block_type'] ?? null;
    }

    public function setTypeAttribute($value): void
    {
        $this->attributes['block_type'] = $value;
    }

    // alias: $block->is_active maps to is_enabled
    public function getIsActiveAttribute(): bool
    {
        return (bool)($this->attributes['is_enabled'] ?? false);
    }

    public function setIsActiveAttribute($value): void
    {
        $this->attributes['is_enabled'] = (bool)$value;
    }

    public function page()
    {
        return $this->belongsTo(LandingPage::class, 'landing_page_id');
    }
}
