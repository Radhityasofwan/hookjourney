<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MembershipFeatureEntitlement::class, 'membership_id');
    }

    public function isActive(): bool
    {
        if (($this->status ?? null) !== 'active') return false;
        if ($this->started_at && $this->started_at->isFuture()) return false;
        if ($this->expires_at && ! $this->expires_at->isFuture()) return false;
        return true;
    }

    public function featureEnabled(string $key): bool
    {
        $ent = $this->relationLoaded('featureEntitlements')
            ? $this->featureEntitlements->firstWhere('feature_key', $key)
            : $this->featureEntitlements()->where('feature_key', $key)->first();

        if ($ent) {
            return $this->isMemberEntitlementActive($ent);
        }

        $merchant = $this->merchant ?? null;
        if ($merchant instanceof Merchant) {
            return $merchant->featureEnabled($key);
        }

        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        return $default === 'active';
    }

    protected function isMemberEntitlementActive(MembershipFeatureEntitlement $ent): bool
    {
        if ($ent->status !== 'active') return false;
        if ($ent->starts_at && $ent->starts_at->isFuture()) return false;
        if ($ent->expires_at && ! $ent->expires_at->isFuture()) return false;
        return true;
    }

    public function seedFeatureEntitlementsFromMerchant(bool $force = false): void
    {
        $merchant = $this->merchant;
        if (!($merchant instanceof Merchant)) return;

        $keys = array_keys((array) config('features.keys', []));
        $merchantEnts = $merchant->featureEntitlements()->get()->keyBy('feature_key');

        foreach ($keys as $k) {
            $exists = $this->featureEntitlements()->where('feature_key', $k)->exists();
            if ($exists && ! $force) continue;

            $mEnt = $merchantEnts->get($k);
            $status = $mEnt?->status ?? (config("features.keys.$k.default_status") ?? 'inactive');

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

        // refresh relation cache if loaded
        $this->unsetRelation('featureEntitlements');
    }

    public function seedFeatureEntitlementsFromPackage(?Package $package, bool $force = true): void
    {
        if (!($package instanceof Package)) return;

        $keys = array_keys((array) config('features.keys', []));

        $pkgEnts = method_exists($package, 'featureEntitlements')
            ? $package->featureEntitlements()->get()->keyBy('feature_key')
            : collect();

        foreach ($keys as $k) {
            $exists = $this->featureEntitlements()->where('feature_key', $k)->exists();
            if ($exists && ! $force) continue;

            $pEnt = $pkgEnts->get($k);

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

        $this->package()->associate($package);
        $this->save();

        $this->unsetRelation('featureEntitlements');
    }
}
