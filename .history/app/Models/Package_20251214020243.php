<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'name',
        'slug',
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
     * Package -> Feature Entitlements
     * Source of truth untuk auto-assign feature per member berdasarkan MemberInvite.package_id
     */
    public function featureEntitlements(): HasMany
    {
        return $this->hasMany(PackageFeatureEntitlement::class, 'package_id');
    }

    /**
     * Package -> Memberships (members yang memakai package ini)
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'package_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
