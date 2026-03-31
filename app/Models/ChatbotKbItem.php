<?php

namespace App\Models;

use App\Models\Concerns\BelongsToMerchant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotKbItem extends Model
{
    use BelongsToMerchant;

    protected $guarded = [];

    // [NEW] Wajib cast kolom ini sebagai array karena diisi dari Repeater/JSON
    protected $casts = [
        'answer_variations' => 'array',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}