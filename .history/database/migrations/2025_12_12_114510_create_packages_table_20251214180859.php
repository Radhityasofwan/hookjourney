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
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke Merchant
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            
            $table->string('name');
            
            // [FIX] Kolom ini WAJIB ada karena dipakai oleh MerchantObserver (basic, intermediate, pro)
            $table->string('code')->index(); 
            
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('status')->default('active'); // active, inactive
            $table->json('meta')->nullable();
            $table->timestamps();

            // Constraint: Satu merchant tidak boleh punya 2 paket dengan code yang sama
            $table->unique(['merchant_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};