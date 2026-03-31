<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    use HasFactory;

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
        return $this->hasMany(\App\Models\FeatureEntitlement::class, 'merchant_id');
    }

    public function branding()
    {
    return $this->hasOne(\App\Models\MerchantBranding::class);
    }

    public function featureEnabled(string $key): bool
    {
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        $defaultActive = ($default === 'active');

        $base = $this->featureEntitlements()->where('feature_key', $key);

        // Jika belum ada row sama sekali, fallback ke default config
        if (! $base->exists()) {
            return $defaultActive;
        }

        // Jika ada row, harus active + window waktu valid
        return $this->featureEntitlements()
            ->where('feature_key', $key)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}
