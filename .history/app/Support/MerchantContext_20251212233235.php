<?php

namespace App\Support;

final class MerchantContext
{
    private static ?int $merchantId = null;

    public static function set(?int $merchantId): void
    {
        self::$merchantId = $merchantId;
    }

    public static function id(): ?int
    {
        return self::$merchantId;
    }

    public static function clear(): void
    {
        self::$merchantId = null;
    }
}
