<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberInvite extends Model
{
    protected $fillable = [
        'merchant_id',
        'email',
        'package_id',
        'role',
        'status',
        'note',
        'token',
        'requested_at',
        'approved_at',
        'approved_by_user_id',
        'expires_at',
        'accepted_at',
        'used_at',
        'created_by_user_id',
    ];

    protected $casts = [
        'merchant_id' => 'integer',
        'package_id' => 'integer',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'used_at' => 'datetime',
        'approved_by_user_id' => 'integer',
        'created_by_user_id' => 'integer',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at ? now()->greaterThan($this->expires_at) : false;
    }

    public function isUsable(): bool
    {
        return ($this->status === 'issued') && (! $this->isExpired());
    }
}
