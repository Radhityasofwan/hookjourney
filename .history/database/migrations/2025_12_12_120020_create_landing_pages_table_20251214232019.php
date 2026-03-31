<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            // 1. Coba hapus unique index lama pada merchant_id (jika ada)
            // Menggunakan try-catch agar tidak error "no such index" di SQLite
            try {
                $table->dropUnique(['merchant_id']);
            } catch (\Exception $e) {
                // Lanjut saja jika index tidak ditemukan
            }

            // 2. Tambahkan unique constraint baru (merchant_id + slug)
            // Ini memungkinkan satu merchant punya banyak halaman (asal slug beda)
            // Kita beri nama index eksplisit agar aman
            $table->unique(['merchant_id', 'slug'], 'landing_merchant_slug_unique');
        });
    }

    public function down(): void
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            try {
                $table->dropUnique('landing_merchant_slug_unique');
            } catch (\Exception $e) {}

            // Kembalikan ke single page per merchant (opsional, hati-hati jika data sudah banyak)
            // $table->unique(['merchant_id']); 
        });
    }
};