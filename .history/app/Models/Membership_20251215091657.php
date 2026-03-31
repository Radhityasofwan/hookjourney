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

    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MembershipFeatureEntitlement::class, 'membership_id');
    }

    // --- LOGIC ---

    public function isActive(): bool
    {
        if ($this->status !== 'active') return false;
        $now = now();
        if ($this->started_at && $now->lt($this->started_at)) return false;
        if ($this->expires_at && $now->gt($this->expires_at)) return false;
        return true;
    }

    // Alias untuk view
    public function featureEnabled(string $key): bool
    {
        return $this->hasFeature($key);
    }

    /**
     * Cek apakah member ini boleh akses fitur X.
     */
    public function hasFeature(string $key): bool
    {
        // 1. HARD CAP: Cek Merchant (Jika merchant dilarang Super Admin, member pasti dilarang)
        if ($this->merchant && ! $this->merchant->featureEnabled($key)) {
            return false;
        }

        // 2. Override Member (Opsional)
        $memberEnt = $this->featureEntitlements->firstWhere('feature_key', $key);
        if ($memberEnt) {
             return $this->isEntitlementActive($memberEnt);
        }

        // 3. Cek Paket (Sumber Utama)
        if ($this->package) {
            $packageEnt = $this->package->featureEntitlements->firstWhere('feature_key', $key);
            
            // Jika aturan ada di paket, ikuti aturannya (bisa active/inactive)
            if ($packageEnt) {
                return $this->isEntitlementActive($packageEnt);
            }
        }

        // [SOLUSI MASALAH ANDA]
        // 4. Default Fallback untuk Fitur CORE
        // Jika tidak diatur di paket, kita anggap BOLEH khusus untuk fitur vital ini.
        // Fitur tambahan (Quiz, Chatbot) tetap default FALSE (harus dijual/di-add manual).
        if (in_array($key, ['course.access', 'video.streaming', 'download_assets'])) {
            return true; 
        }

        // 5. Default Deny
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