<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    use HasFactory;

    protected $guarded = []; // ✅ biar create() tidak error

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function branding()
    {
        return $this->hasOne(MerchantBranding::class);
    }
}
