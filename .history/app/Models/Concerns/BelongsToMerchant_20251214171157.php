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
     * Relasi standar agar model yang pakai trait ini selalu punya:
     * - $model->merchant
     * - $model->merchant()->associate(...)
     *
     * Ini penting karena banyak code kamu memanggil:
     *   $membership->loadMissing(['merchant'])
     * Kalau relation tidak ada -> error.
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    protected static function bootBelongsToMerchant(): void
    {
        // Auto scope semua query berdasar merchant_id jika context ada
        static::addGlobalScope('merchant', function (Builder $query) {
            $merchantId = (int) (MerchantContext::id() ?? 0);
            if ($merchantId <= 0) {
                return;
            }

            $model = $query->getModel();
            $table = $model->getTable();

            // Safety: hanya apply jika memang kolom merchant_id ada
            // (mencegah error kalau trait kepakai di model yang tidak punya merchant_id)
            try {
                if (! Schema::hasColumn($table, 'merchant_id')) {
                    return;
                }
            } catch (\Throwable $e) {
                // Dalam kondisi tertentu (mis. sebelum migrate), Schema bisa error — jangan bikin app crash
                return;
            }

            $query->where("{$table}.merchant_id", $merchantId);
        });

        // Auto isi merchant_id saat create (kalau context ada)
        static::creating(function ($model) {
            $merchantId = (int) (MerchantContext::id() ?? 0);
            if ($merchantId <= 0) {
                return;
            }

            $table = $model->getTable();

            try {
                if (! Schema::hasColumn($table, 'merchant_id')) {
                    return;
                }
            } catch (\Throwable $e) {
                return;
            }

            if (empty($model->merchant_id)) {
                $model->merchant_id = $merchantId;
            }
        });
    }

    /**
     * Helper: ambil query TANPA global scope merchant.
     * Berguna untuk super-admin / maintenance / seeder.
     */
    public function scopeWithoutMerchant(Builder $query): Builder
    {
        return $query->withoutGlobalScope('merchant');
    }

    /**
     * Helper: scope ke merchant tertentu (tanpa bergantung pada MerchantContext).
     */
    public function scopeForMerchant(Builder $query, int $merchantId): Builder
    {
        $table = $query->getModel()->getTable();

        return $query
            ->withoutGlobalScope('merchant')
            ->where("{$table}.merchant_id", $merchantId);
    }
}
