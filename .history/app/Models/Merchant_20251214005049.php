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
     * Auto eager-load relasi penting agar Student views selalu dapat branding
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

    public function branding(): HasOne
    {
        return $this->hasOne(MerchantBranding::class, 'merchant_id');
    }

    public function featureEnabled(string $key): bool
    {
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        $defaultActive = ($default === 'active');

        // Ambil row entitlement (kalau ada) sekali saja
        $ent = $this->featureEntitlements()
            ->where('feature_key', $key)
            ->first();

        // Jika belum ada row sama sekali, fallback ke default config
        if (! $ent) {
            return $defaultActive;
        }

        // Jika ada row, harus active + window waktu valid
        if ($ent->status !== 'active') {
            return false;
        }

        if ($ent->starts_at && $ent->starts_at->isFuture()) {
            return false;
        }

        if ($ent->expires_at && ! $ent->expires_at->isFuture()) {
            // expires_at <= now() berarti sudah expired
            return false;
        }

        return true;
    }
}
