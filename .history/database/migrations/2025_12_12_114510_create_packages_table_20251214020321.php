<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();

            // ✅ multi-tenant: package per merchant
            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->cascadeOnDelete();

            $table->string('name', 120);
            $table->string('slug', 120);
            $table->text('description')->nullable();

            $table->decimal('price', 12, 2)->default(0);
            $table->string('status', 16)->default('active'); // active|inactive
            $table->json('meta')->nullable();

            $table->timestamps();

            // ✅ slug unik per merchant (biar aman antar tenant)
            $table->unique(['merchant_id', 'slug'], 'uniq_packages_merchant_slug');
            $table->index(['merchant_id', 'status'], 'idx_packages_merchant_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
