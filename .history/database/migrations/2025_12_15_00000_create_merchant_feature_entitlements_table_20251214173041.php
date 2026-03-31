<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('merchant_feature_entitlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->cascadeOnDelete();

            $table->string('feature_key', 64);
            $table->string('status', 16)->default('inactive'); // active|inactive
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->unique(['merchant_id', 'feature_key'], 'uniq_merchant_feature');
            $table->index(['feature_key', 'status'], 'idx_merchant_feature_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_feature_entitlements');
    }
};
