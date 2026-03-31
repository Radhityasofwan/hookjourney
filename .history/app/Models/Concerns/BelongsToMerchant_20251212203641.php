
<?php

namespace App\Models\Concerns;

use App\Support\MerchantContext;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToMerchant
{
    protected static function bootBelongsToMerchant(): void
    {
        // Auto scope semua query berdasar merchant_id jika context ada
        static::addGlobalScope('merchant', function (Builder $query) {
            $merchantId = MerchantContext::id();
            if ($merchantId) {
                $query->where($query->getModel()->getTable() . '.merchant_id', $merchantId);
            }
        });

        // Auto isi merchant_id saat create
        static::creating(function ($model) {
            $merchantId = MerchantContext::id();
            if ($merchantId && empty($model->merchant_id)) {
                $model->merchant_id = $merchantId;
            }
        });
    }
}
