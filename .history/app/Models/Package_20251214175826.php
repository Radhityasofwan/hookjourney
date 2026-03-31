<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory, BelongsToMerchant;

    protected $fillable = [
        'merchant_id',
        'name',
        'code', // basic, intermediate, pro
        'description',
        'price',
        'status',
        'meta',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'meta' => 'array',
    ];

    /**
     * PLAN LEVEL (Merchant Level):
     * Tabel: package_feature_entitlements
     * Source of truth utama fitur student.
     */
    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(PackageFeatureEntitlement::class, 'package_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'package_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}