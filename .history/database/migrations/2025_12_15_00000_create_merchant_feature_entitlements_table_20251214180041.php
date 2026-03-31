<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('merchant_feature_entitlements')) {
            Schema::create('merchant_feature_entitlements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
                $table->string('feature_key')->index();
                $table->string('status')->default('active'); // active, inactive
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                // Satu merchant hanya boleh punya 1 row per feature_key
                $table->unique(['merchant_id', 'feature_key'], 'unique_merchant_feature');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_feature_entitlements');
    }
};