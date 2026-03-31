<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            // 1. Hapus index unique lama (merchant_id)
            // Nama index biasanya: landing_pages_merchant_id_unique
            // Kita bungkus try-catch atau cek dulu biar aman
            try {
                $table->dropUnique(['merchant_id']);
            } catch (\Exception $e) {
                // Ignore jika index tidak ditemukan (kadang nama index beda)
            }

            // 2. Tambahkan index unique baru (merchant_id + slug)
            // Artinya: Merchant yg sama tidak boleh punya 2 slug yg sama,
            // tapi boleh punya banyak halaman dengan slug beda.
            $table->unique(['merchant_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            $table->dropUnique(['merchant_id', 'slug']);
            $table->unique('merchant_id'); // Kembalikan ke satu page per merchant
        });
    }
};