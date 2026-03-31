<?php

namespace App\Models\Concerns;

use App\Models\Merchant;
use App\Support\MerchantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

trait BelongsToMerchant
{
    /**
     * Relasi ke Merchant.
     * Wajib ada agar $model->merchant atau load('merchant') berfungsi.
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    protected static function bootBelongsToMerchant(): void
    {
        // 1. Global Scope: Batasi query hanya ke merchant aktif (jika ada context)
        static::addGlobalScope('merchant', function (Builder $query) {
            $merchantId = (int) (MerchantContext::id() ?? 0);

            // Jika tidak ada merchant context (misal di panel Super Admin), skip scope ini
            if ($merchantId <= 0) {
                return;
            }

            $model = $query->getModel();
            $table = $model->getTable();

            // Guard: hanya apply kalau kolom merchant_id memang ada di tabel
            if (! Schema::hasColumn($table, 'merchant_id')) {
                return;
            }

            $query->where("{$table}.merchant_id", $merchantId);
        });

        // 2. Auto-fill merchant_id saat creating data baru
        static::creating(function ($model) {
            $merchantId = (int) (MerchantContext::id() ?? 0);
            
            // Hanya auto-fill jika context ada
            if ($merchantId <= 0) {
                return;
            }

            $table = $model->getTable();

            if (Schema::hasColumn($table, 'merchant_id') && empty($model->merchant_id)) {
                $model->merchant_id = $merchantId;
            }
        });
    }
}