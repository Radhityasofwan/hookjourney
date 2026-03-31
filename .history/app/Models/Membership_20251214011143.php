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

    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MembershipFeatureEntitlement::class, 'membership_id');
    }

    /**
     * Cek membership aktif (window waktu + status).
     */
    public function isActive(): bool
    {
        if (($this->status ?? null) !== 'active') {
            return false;
        }

        if ($this->started_at && $this->started_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && ! $this->expires_at->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Per-member feature check.
     * - Kalau member punya entitlement row → jadi sumber utama.
     * - Kalau tidak ada row → fallback ke merchant->featureEnabled().
     */
    public function featureEnabled(string $key): bool
    {
        // Member entitlement
        $ent = null;
        if ($this->relationLoaded('featureEntitlements')) {
            $ent = $this->featureEntitlements->firstWhere('feature_key', $key);
        } else {
            $ent = $this->featureEntitlements()
                ->where('feature_key', $key)
                ->first();
        }

        if ($ent) {
            return $this->isMemberEntitlementActive($ent);
        }

        // fallback ke merchant baseline
        $merchant = $this->merchant ?? null;
        if ($merchant instanceof Merchant) {
            return $merchant->featureEnabled($key);
        }

        // kalau merchant tidak ada, fallback ke default config
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        return $default === 'active';
    }

    protected function isMemberEntitlementActive(MembershipFeatureEntitlement $ent): bool
    {
        if ($ent->status !== 'active') {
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

    /**
     * Seed baseline entitlements untuk membership.
     * Default strategi: copy merchant entitlements saat membership dibuat (stabil & konsisten).
     *
     * - Kalau merchant tidak punya row untuk feature tertentu → pakai default config.
     * - Tidak mengubah row yang sudah ada (idempotent), kecuali $force=true.
     */
    public function seedFeatureEntitlementsFromMerchant(bool $force = false): void
    {
        $merchant = $this->merchant;
        if (!($merchant instanceof Merchant)) {
            return;
        }

        $keys = array_keys((array) config('features.keys', []));

        // ambil merchant entitlements sekali
        $merchantEnts = $merchant->featureEntitlements()
            ->get()
            ->keyBy('feature_key');

        foreach ($keys as $k) {
            $exists = $this->featureEntitlements()
                ->where('feature_key', $k)
                ->exists();

            if ($exists && ! $force) {
                continue;
            }

            $mEnt = $merchantEnts->get($k);

            $status = $mEnt?->status
                ?? (config("features.keys.$k.default_status") ?? 'inactive');

            $payload = [
                'status' => $status,
                'starts_at' => $mEnt?->starts_at,
                'expires_at' => $mEnt?->expires_at,
                'meta' => $mEnt?->meta,
            ];

            $this->featureEntitlements()->updateOrCreate(
                ['feature_key' => $k],
                $payload
            );
        }
    }
}
