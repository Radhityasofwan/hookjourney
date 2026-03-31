<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LandingPage extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'settings' => 'array', // Filament otomatis handle JSON jika di-cast array
    ];

    public function blocks(): HasMany
    {
        return $this->hasMany(LandingBlock::class)->orderBy('sort_order');
    }
}