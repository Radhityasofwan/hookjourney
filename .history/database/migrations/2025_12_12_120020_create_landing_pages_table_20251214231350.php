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
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            
            // 1. Relasi Merchant (Wajib)
            // Menggantikan migrasi 'add_merchant_id'
            // Pastikan tabel 'merchants' sudah ada sebelum migrasi ini jalan
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            
            // 2. Core Fields (Title, Slug, Status)
            // Menggantikan migrasi 'add_core_fields' dan 'add_builder_fields'
            $table->string('title')->nullable();
            $table->string('slug'); // Wajib ada untuk URL unik per halaman
            $table->string('status')->default('draft'); // draft, published
            
            // 3. Settings JSON (Fleksibel)
            // Menggantikan kolom 'seo_title', 'seo_description' yang terpisah.
            // Data SEO, Payment URL, CTA Label, dll sekarang disimpan rapi dalam satu kolom JSON ini.
            $table->json('settings')->nullable(); 
            
            $table->timestamps();

            // 4. CONSTRAINT FIX (Permasalahan Utama Anda)
            // Aturan ini memastikan:
            // - Satu merchant bisa punya BANYAK halaman (asal slug beda).
            // - Merchant A dan Merchant B boleh punya slug yang sama (misal '/promo').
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