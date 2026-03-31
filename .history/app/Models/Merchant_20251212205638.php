<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Merchant extends Model
{
    public function getRouteKeyName(): string
    {
        return "slug";
    }

//
    public function branding()
    {
        return $this->hasOne(...)(\App\Models\MerchantBranding::class);
    }
}
