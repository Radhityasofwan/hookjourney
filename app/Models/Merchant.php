<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\ChatbotKbItem; // [FIX] Import model ChatbotKbItem

class Merchant extends Model
{
    use HasFactory;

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

    // --- RELASI ---

    /**
     * HARD CAP (Super Admin Level):
     * Tabel: merchant_feature_entitlements
     * Menentukan fitur apa yang SECARA PLATFORM boleh dipakai merchant ini.
     */
    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(MerchantFeatureEntitlement::class, 'merchant_id');
    }

    /**
     * Paket Plan (Basic, Pro, dll) milik merchant.
     */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'merchant_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'merchant_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function branding(): HasOne
    {
        return $this->hasOne(MerchantBranding::class, 'merchant_id');
    }
    
    /**
     * [FIX] Relasi Chatbot Knowledge Base Items
     */
    public function chatbotKbItems(): HasMany
    {
        return $this->hasMany(ChatbotKbItem::class, 'merchant_id');
    }

    // --- LOGIC GATING LEVEL 1 (HARD CAP) ---

    /**
     * Cek apakah Merchant berhak atas fitur ini (Hard Cap).
     * Jika return false, student TIDAK BISA akses walau paketnya Pro.
     */
    public function featureEnabled(string $key): bool
    {
        // 1. Ambil default dari config system (fallback)
        $default = data_get(config('features.keys', []), "{$key}.default_status", 'inactive');
        $defaultActive = ($default === 'active');

        // 2. Cek database entitlement
        // Pakai relationLoaded optimization agar tidak N+1 query
        $ent = null;
        if ($this->relationLoaded('featureEntitlements')) {
            $ent = $this->featureEntitlements->firstWhere('feature_key', $key);
        } else {
            $ent = $this->featureEntitlements()
                ->where('feature_key', $key)
                ->first();
        }

        // 3. Jika tidak ada record di DB, gunakan default config
        if (! $ent) {
            return $defaultActive;
        }

        // 4. Jika ada record, cek status & tanggal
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