<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MembershipFeatureEntitlement extends Model
{
    use HasFactory;
    // Pastikan trait ini ada di project Anda, jika tidak, hapus baris ini.
    // Berdasarkan file sebelumnya, trait ini digunakan.
    use \App\Models\Concerns\BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
    ];

    /**
     * Cek apakah entitlement aktif saat ini
     */
    public function isActiveNow(): bool
    {
        if (($this->status ?? 'active') !== 'active') return false;

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) return false;
        if ($this->expires_at && $now->gt($this->expires_at)) return false;

        return true;
    }
    
    public function membership()
    {
        return $this->belongsTo(Membership::class);
    }
}