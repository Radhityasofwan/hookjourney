<?php

namespace App\Models;

use App\Support\MerchantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PackageFeatureEntitlement extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'meta' => 'array',
    ];

    protected static function booted(): void
    {
        // Auto set merchant_id saat create (kalau kolomnya memang ada)
        static::creating(function (self $model) {
            if (Schema::hasColumn($model->getTable(), 'merchant_id')) {
                if (empty($model->merchant_id) && MerchantContext::id()) {
                    $model->merchant_id = (int) MerchantContext::id();
                }
            }
        });
    }

    /**
     * Scope untuk panel merchant (kalau table punya merchant_id).
     */
    public function scopeForCurrentMerchant(Builder $query): Builder
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        if ($merchantId > 0 && Schema::hasColumn($this->getTable(), 'merchant_id')) {
            return $query->where('merchant_id', $merchantId);
        }

        return $query;
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Optional relation jika kamu menambahkan kolom merchant_id.
     */
    public function merchant()
    {
        if (Schema::hasColumn($this->getTable(), 'merchant_id')) {
            return $this->belongsTo(Merchant::class, 'merchant_id');
        }

        // kalau kolomnya belum ada, biar tidak error saat dipanggil tidak sengaja
        return null;
    }

    /**
     * Logic aktif/nonaktif yang konsisten dengan entitlement lain:
     * - jika ada kolom status: harus "active"
     * - jika starts_at future => false
     * - jika expires_at <= now => false
     */
    public function isActive(?\DateTimeInterface $at = null): bool
    {
        $at = $at ? now()->setTimestamp((int) $at->format('U')) : now();

        if (Schema::hasColumn($this->getTable(), 'status')) {
            if (($this->status ?? null) !== 'active') {
                return false;
            }
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at && ! $this->expires_at->isFuture()) {
            return false;
        }

        return true;
    }
}
