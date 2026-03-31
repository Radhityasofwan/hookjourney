<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantFeatureEntitlement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * Logic Pengecekan Status Aktif
     */
    public function isActive(): bool
    {
        // 1. Cek Kolom Status (Wajib 'active')
        if (($this->status ?? 'active') !== 'active') {
            return false;
        }

        $now = now();

        // 2. Cek Tanggal Mulai (Jika diisi)
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        // 3. Cek Tanggal Berakhir (Jika diisi)
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }

        return true;
    }
}