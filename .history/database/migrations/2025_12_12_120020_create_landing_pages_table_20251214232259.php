<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Gunakan Schema::create karena ini membuat tabel baru dari nol
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke Merchant
            // Pastikan tabel merchants sudah dibuat oleh migrasi sebelumnya
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            
            // Kolom Data Lengkap (Gabungan dari semua request sebelumnya)
            $table->string('title')->nullable();
            $table->string('slug'); 
            $table->string('status')->default('draft');
            $table->json('settings')->nullable(); // Menyimpan SEO, Payment URL, dll
            
            $table->timestamps();

            // CONSTRAINT FIX:
            // Mengizinkan banyak halaman per merchant, asalkan slug-nya berbeda.
            // Tidak ada dropIndex di sini karena ini tabel baru.
            $table->unique(['merchant_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_pages');
    }
};