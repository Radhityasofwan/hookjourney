<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Model;

class MerchantFeatureEntitlement extends Model
{
    use BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
    ];
    
    // Helper untuk mengecek apakah entitlement aktif
    public function isActive(): bool 
    {
         if ($this->status !== 'active') return false;
         
         $now = now();
         if ($this->expires_at && $now->gt($this->expires_at)) return false;
         
         return true;
    }
}