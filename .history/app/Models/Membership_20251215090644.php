<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $fillable = [
        'merchant_id',
        'user_id',
        'package_id',
        'status',
        'started_at',
        'expires_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    // --- RELASI ---

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * OVERRIDE LEVEL (Member Specific):
     * Tabel: membership_feature_entitlements
     * Hanya dipakai jika ingin memberi privilege khusus di luar paket.
     */
    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MembershipFeatureEntitlement::class, 'membership_id');
    }

    // --- LOGIC FINAL GATING (The Source of Truth) ---

    /**
     * [FIX] Menambahkan method isActive untuk Middleware EnsureActiveMembership.
     * Cek apakah status aktif dan masih dalam periode valid.
     */
    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $now = now();

        // Jika ada tanggal mulai, harus sudah lewat atau sama dengan sekarang
        if ($this->started_at && $now->lt($this->started_at)) {
            return false;
        }

        // Jika ada tanggal kedaluwarsa, harus belum lewat dari sekarang
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }

        return true;
    }

    /**
     * [FIX] Alias untuk hasFeature agar kompatibel dengan view yang memanggil featureEnabled.
     */
    public function featureEnabled(string $key): bool
    {
        return $this->hasFeature($key);
    }

    /**
     * Cek apakah member ini boleh akses fitur X.
     * Menggabungkan 3 layer: Hard Cap -> Override -> Package Plan.
     */
    public function hasFeature(string $key): bool
    {
        // 1. HARD CAP: Cek Merchant Entitlement (Level 1)
        // Jika merchant tidak punya fitur ini, student PASTI tidak bisa (return false).
        // Pastikan relasi merchant ter-load atau gunakan query
        if ($this->merchant && ! $this->merchant->featureEnabled($key)) {
            return false;
        }

        // 2. CEK MEMBERSHIP OVERRIDE (Level 2A - Optional)
        // Gunakan firstWhere collection method untuk memanfaatkan eager loading
        $memberEnt = $this->featureEntitlements->firstWhere('feature_key', $key);
        
        if ($memberEnt) {
             return $this->isEntitlementActive($memberEnt);
        }

        // 3. CEK PACKAGE PLAN (Level 2B - Primary Source)
        // Ambil dari paket yang ter-assign ke membership ini.
        if ($this->package) {
            // Asumsi relation 'featureEntitlements' ada di model Package
            $packageEnt = $this->package->featureEntitlements->firstWhere('feature_key', $key);
            if ($packageEnt) {
                return $this->isEntitlementActive($packageEnt);
            }
        }

        // 4. Fallback Default (Biasanya false/inactive)
        return false;
    }

    protected function isEntitlementActive($ent): bool
    {
        if (!$ent || ($ent->status ?? null) !== 'active') return false;
        
        if ($ent->starts_at && $ent->starts_at->isFuture()) return false;
        if ($ent->expires_at && ! $ent->expires_at->isFuture()) return false;

        return true;
    }
}