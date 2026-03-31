<?php

namespace App\Support;

final class MerchantContext
{
    private static ?int $merchantId = null;

    public static function set(?int $merchantId): void
    {
        self::$merchantId = $merchantId ? (int) $merchantId : null;

        // optional: kalau mau MerchantContext "tahan" antar request
        if (function_exists('session')) {
            try {
                if (self::$merchantId) {
                    session(['merchant_id' => self::$merchantId]);
                }
            } catch (\Throwable $e) {
                // ignore (kalau session belum start)
            }
        }
    }

    public static function id(): ?int
    {
        if (self::$merchantId) {
            return self::$merchantId;
        }

        // fallback dari session biar Livewire / request berikutnya tetap ada
        if (function_exists('session')) {
            try {
                $id = session('merchant_id');
                return $id ? (int) $id : null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    public static function clear(): void
    {
        self::$merchantId = null;
    }
}
