<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MemberInvite extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'email',
        'token',
        'status',
        'note',
        'requested_at',
        'approved_at',
        'approved_by_user_id',
        'expires_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'approved_at'  => 'datetime',
        'expires_at'   => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $invite) {
            if (empty($invite->token)) {
                $invite->token = Str::random(48);
            }

            if (empty($invite->status)) {
                $invite->status = 'pending_request';
            }

            if (empty($invite->requested_at)) {
                $invite->requested_at = now();
            }

            // ✅ wajib untuk schema kamu (NOT NULL)
            if (empty($invite->expires_at)) {
                $invite->expires_at = now()->addDays(7);
            }

            if (! empty($invite->email)) {
                $invite->email = strtolower(trim($invite->email));
            }
        });
    }

    public function merchant()
    {
        return $this->belongsTo(Merchant::class);
    }
}
