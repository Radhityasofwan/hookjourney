<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use HasFactory;
    use BelongsToMerchant;

    protected $guarded = [];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Relasi
     */
    public function merchant(): BelongsTo
    {
        // memberships.merchant_id -> merchants.id
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function user(): BelongsTo
    {
        // memberships.user_id -> users.id
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        // memberships.package_id -> packages.id
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MembershipFeatureEntitlement::class, 'membership_id');
    }

    /**
     * Status aktif membership (window waktu + status)
     */
    public function isActive(): bool
    {
        if (($this->status ?? null) !== 'active') {
            return false;
        }

        if ($this->started_at && $this->started_at->isFuture()) {
            return false;
        }

        // expires_at <= now => expired
        if ($this->expires_at && ! $this->expires_at->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Feature gating: member-level > merchant-level > config default
     */
    public function featureEnabled(string $key): bool
    {
        // 1) Member entitlement
        $ent = $this->relationLoaded('featureEntitlements')
            ? $this->featureEntitlements->firstWhere('feature_key', $key)
            : $this->featureEntitlements()->where('feature_key', $key)->first();

        if ($ent instanceof MembershipFeatureEntitlement) {
            return $this->isMemberEntitlementActive($ent);
        }

        // 2) Merchant fallback
        $merchant = $this->merchant ?? null;
        if ($merchant instanceof Merchant) {
            return $merchant->featureEnabled($key);
        }

        // 3) Config fallback
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        return $default === 'active';
    }

    /**
     * Validasi entitlement member aktif
     */
    protected function isMemberEntitlementActive(MembershipFeatureEntitlement $ent): bool
    {
        if (($ent->status ?? null) !== 'active') {
            return false;
        }

        if ($ent->starts_at && $ent->starts_at->isFuture()) {
            return false;
        }

        // expires_at <= now => expired
        if ($ent->expires_at && ! $ent->expires_at->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Seed entitlements dari merchant entitlements (opsional dipakai untuk baseline).
     * - $force=false: hanya create yang belum ada.
     * - $force=true : overwrite semua.
     */
    public function seedFeatureEntitlementsFromMerchant(bool $force = false): void
    {
        $merchant = $this->merchant ?? null;
        if (! ($merchant instanceof Merchant)) {
            return;
        }

        $keys = array_keys((array) config('features.keys', []));
        $merchantEnts = $merchant->featureEntitlements()->get()->keyBy('feature_key');

        foreach ($keys as $k) {
            if (! $force) {
                $exists = $this->featureEntitlements()->where('feature_key', $k)->exists();
                if ($exists) {
                    continue;
                }
            }

            $mEnt = $merchantEnts->get($k);

            $status = $mEnt?->status
                ?? (config("features.keys.$k.default_status") ?? 'inactive');

            $this->featureEntitlements()->updateOrCreate(
                ['feature_key' => $k],
                [
                    'status' => $status,
                    'starts_at' => $mEnt?->starts_at,
                    'expires_at' => $mEnt?->expires_at,
                    'meta' => $mEnt?->meta,
                ]
            );
        }

        $this->unsetRelation('featureEntitlements');
    }

    /**
     * Seed entitlements dari package (source of truth untuk auto-assign per member).
     * - $force=true : overwrite semua (default terbaik agar paket benar-benar mengunci).
     * - $force=false: hanya create yang belum ada.
     *
     * Juga akan meng-associate package_id ke membership.
     */
    public function seedFeatureEntitlementsFromPackage(?Package $package, bool $force = true): void
    {
        if (! ($package instanceof Package)) {
            return;
        }

        $keys = array_keys((array) config('features.keys', []));

        $pkgEnts = method_exists($package, 'featureEntitlements')
            ? $package->featureEntitlements()->get()->keyBy('feature_key')
            : collect();

        foreach ($keys as $k) {
            if (! $force) {
                $exists = $this->featureEntitlements()->where('feature_key', $k)->exists();
                if ($exists) {
                    continue;
                }
            }

            $pEnt = $pkgEnts->get($k);

            // Jika package tidak define feature tertentu, fallback ke default config
            $status = $pEnt?->status
                ?? (config("features.keys.$k.default_status") ?? 'inactive');

            $this->featureEntitlements()->updateOrCreate(
                ['feature_key' => $k],
                [
                    'status' => $status,
                    'starts_at' => $pEnt?->starts_at,
                    'expires_at' => $pEnt?->expires_at,
                    'meta' => $pEnt?->meta,
                ]
            );
        }

        // ensure package_id tersimpan
        $this->package()->associate($package);

        // avoid touching other fields unexpectedly
        if ($this->isDirty()) {
            $this->save();
        }

        $this->unsetRelation('featureEntitlements');
    }
}
