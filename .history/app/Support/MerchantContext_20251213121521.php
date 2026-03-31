<?php

namespace App\Support;

class MerchantContext
{
    protected static ?int $merchantId = null;

    public static function set(?int $merchantId): void
    {
        self::$merchantId = $merchantId ? (int) $merchantId : null;

        // simpan supaya request berikutnya kebaca
        if (self::$merchantId) {
            session(['merchant_id' => self::$merchantId]);
        }
    }

    public static function id(): ?int
    {
        return self::$merchantId ?? (session()->has('merchant_id') ? (int) session('merchant_id') : null);
    }
}
