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

    // --- LOGIC UTAMA (Gating & Status) ---

    /**
     * Cek apakah membership statusnya aktif dan tanggalnya valid.
     * Dipanggil oleh Middleware: EnsureActiveMembership
     */
    public function isActive(): bool
    {
        // 1. Cek status kolom
        if ($this->status !== 'active') {
            return false;
        }

        $now = now();

        // 2. Cek tanggal mulai (jika ada)
        if ($this->started_at && $now->lt($this->started_at)) {
            return false;
        }

        // 3. Cek tanggal berakhir (jika ada)
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return false;
        }

        return true;
    }

    /**
     * Alias untuk hasFeature agar kompatibel dengan pemanggilan di Blade View.
     * Contoh: $membership->featureEnabled('course.access')
     */
    public function featureEnabled(string $key): bool
    {
        return $this->hasFeature($key);
    }

    /**
     * Cek apakah member ini berhak mengakses fitur tertentu.
     * Menggabungkan 4 layer pengecekan.
     */
    public function hasFeature(string $key): bool
    {
        // LAYER 1: HARD CAP MERCHANT (Global Switch)
        // Jika merchant dilarang (misal belum bayar langganan platform), member pasti dilarang.
        // Pastikan Model Merchant memiliki method featureEnabled()
        if ($this->merchant && method_exists($this->merchant, 'featureEnabled') && ! $this->merchant->featureEnabled($key)) {
            return false;
        }

        // LAYER 2: OVERRIDE MEMBER (Spesifik per User)
        // Cek tabel membership_feature_entitlements
        // Gunakan firstWhere untuk memanfaatkan eager loading jika sudah di-load
        $memberEnt = $this->featureEntitlements->firstWhere('feature_key', $key);
        if ($memberEnt) {
             return $this->isEntitlementActive($memberEnt);
        }

        // LAYER 3: CEK PAKET (Plan Features)
        // Ambil hak akses dari paket yang ter-assign ke membership ini.
        if ($this->package) {
            // Asumsi relation 'featureEntitlements' ada di model Package
            // Pastikan Anda meng-eager load 'package.featureEntitlements' jika memanggil ini di loop
            $packageEnt = $this->package->featureEntitlements->firstWhere('feature_key', $key);
            
            // Jika aturan ada di paket, ikuti aturannya (bisa active/inactive)
            if ($packageEnt) {
                return $this->isEntitlementActive($packageEnt);
            }
        }

        // LAYER 4: FALLBACK CORE FEATURES
        // Fitur inti seperti akses materi (course.access) harusnya BOLEH secara default 
        // jika merchant lupa menambahkannya ke paket, asalkan tidak dilarang di level merchant.
        if (in_array($key, ['course.access', 'video.streaming', 'download_assets'])) {
            return true; 
        }

        // Default: Ditolak
        return false;
    }

    /**
     * Helper untuk mengecek validitas satu baris entitlement (row database).
     */
    protected function isEntitlementActive($ent): bool
    {
        if (!$ent) return false;
        
        // Cek status
        if (($ent->status ?? null) !== 'active') return false;
        
        // Cek tanggal (jika ada)
        if ($ent->starts_at && $ent->starts_at->isFuture()) return false;
        if ($ent->expires_at && ! $ent->expires_at->isFuture()) return false;

        return true;
    }
}