<?php

namespace App\Models\Concerns;

use App\Models\Merchant;
use App\Support\MerchantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

trait BelongsToMerchant
{
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    protected static function bootBelongsToMerchant(): void
    {
        static::addGlobalScope('merchant', function (Builder $query) {
            $merchantId = (int) (MerchantContext::id() ?? 0);

            if ($merchantId <= 0) {
                return;
            }

            $table = $query->getModel()->getTable();

            // Guard: hanya apply kalau kolom merchant_id memang ada
            if (! Schema::hasColumn($table, 'merchant_id')) {
                return;
            }

            $query->where("{$table}.merchant_id", $merchantId);
        });

        static::creating(function ($model) {
            $merchantId = (int) (MerchantContext::id() ?? 0);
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
