<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Merchant extends Model
{
    use HasFactory;

    /**
     * Auto eager-load branding agar Student views selalu dapat branding
     * tanpa perlu load() di setiap controller.
     */
    protected $with = ['branding'];

    protected $fillable = [
        'owner_user_id',
        'name',
        'slug',
        'status',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * HARD CAP (Super Admin):
     * Mengatur "merchant ini boleh punya feature apa saja secara platform".
     * Jika di sini inactive -> student/member tidak bisa akses walau paketnya active.
     */
    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MerchantFeatureEntitlement::class, 'merchant_id');
    }

    /**
     * Package milik merchant (Basic/Intermediate/Pro, dll)
     * yang mengatur paket fitur untuk student/member.
     */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'merchant_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'merchant_id');
    }

    public function branding(): HasOne
    {
        return $this->hasOne(MerchantBranding::class, 'merchant_id');
    }

    /**
     * Merchant-level feature gating (HARD CAP).
     *
     * Urutan:
     * 1) Kalau ada row entitlement -> pakai row itu (active window)
     * 2) Kalau tidak ada row -> fallback ke default config
     */
    public function featureEnabled(string $key): bool
    {
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        $defaultActive = ($default === 'active');

        // jangan query berulang kalau sudah eager-loaded
        $ent = null;

        if ($this->relationLoaded('featureEntitlements')) {
            $ent = $this->featureEntitlements->firstWhere('feature_key', $key);
        } else {
            $ent = $this->featureEntitlements()
                ->where('feature_key', $key)
                ->first();
        }

        // jika belum ada hard-cap row -> fallback ke default config
        if (! $ent) {
            return $defaultActive;
        }

        return $this->isEntitlementActive($ent);
    }

    protected function isEntitlementActive($ent): bool
    {
        if (! $ent || ($ent->status ?? null) !== 'active') {
            return false;
        }

        if ($ent->starts_at && $ent->starts_at->isFuture()) {
            return false;
        }

        if ($ent->expires_at && ! $ent->expires_at->isFuture()) {
            return false;
        }

        return true;
    }
}
