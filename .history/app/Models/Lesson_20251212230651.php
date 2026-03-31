<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;
    use \App\Models\Concerns\BelongsToMerchant;

    protected $guarded = [];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
