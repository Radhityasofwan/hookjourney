<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('membership_feature_entitlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('membership_id')
                ->constrained('memberships')
                ->cascadeOnDelete();

            $table->string('feature_key', 64);

            // konsisten dengan merchant FeatureEntitlement
            $table->string('status', 16)->default('inactive'); // active|inactive

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();

            $table->unique(['membership_id', 'feature_key'], 'uniq_membership_feature');
            $table->index(['feature_key', 'status'], 'idx_feature_status');
            $table->index(['membership_id', 'status'], 'idx_membership_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_feature_entitlements');
    }
};
