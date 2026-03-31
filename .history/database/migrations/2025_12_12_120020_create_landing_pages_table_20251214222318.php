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
            
            // Relasi ke Merchant
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            
            // Kolom Data
            $table->string('title');
            $table->string('slug');
            $table->string('status')->default('draft'); // draft, published
            $table->json('settings')->nullable(); // SEO, Payment settings, dll
            
            $table->timestamps();

            // Constraint Penting:
            // Kombinasi merchant_id + slug harus unik.
            // Artinya: Satu merchant tidak boleh punya 2 halaman dengan slug sama,
            // TAPI merchant berbeda boleh punya slug yang sama (misal sama-sama '/promo').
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