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

    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(FeatureEntitlement::class, 'merchant_id');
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
     * Merchant-level feature switch (baseline).
     * NOTE: Per-member override ada di Membership::featureEnabled().
     */
    public function featureEnabled(string $key): bool
    {
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        $defaultActive = ($default === 'active');

        // jika relasi sudah diload, jangan query berulang
        $ent = null;
        if ($this->relationLoaded('featureEntitlements')) {
            $ent = $this->featureEntitlements->firstWhere('feature_key', $key);
        } else {
            $ent = $this->featureEntitlements()
                ->where('feature_key', $key)
                ->first();
        }

        // jika belum ada entitlement row → fallback ke default config
        if (! $ent) {
            return $defaultActive;
        }

        return $this->isEntitlementActive($ent);
    }

    protected function isEntitlementActive($ent): bool
    {
        if (! $ent || $ent->status !== 'active') {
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
