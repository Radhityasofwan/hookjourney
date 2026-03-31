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
        // Auto set merchant_id saat create
        static::creating(function (self $model) {
            if (Schema::hasColumn($model->getTable(), 'merchant_id')) {
                // Pastikan menggunakan facade atau helper yang valid untuk MerchantContext
                $contextId = MerchantContext::id(); 
                if (empty($model->merchant_id) && $contextId) {
                    $model->merchant_id = (int) $contextId;
                }
            }
        });
    }

    /**
     * Scope untuk panel merchant.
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

    public function merchant()
    {
        if (Schema::hasColumn($this->getTable(), 'merchant_id')) {
            return $this->belongsTo(Merchant::class, 'merchant_id');
        }
        return null;
    }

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