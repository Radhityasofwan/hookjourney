<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Safety: kalau sudah ada (misalnya pernah kebentuk karena migrasi ketuker),
        // jangan bikin migrate:fresh gagal di environment tertentu.
        if (Schema::hasTable('package_feature_entitlements')) {
            return;
        }

        Schema::create('package_feature_entitlements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('package_id')
                ->constrained('packages')
                ->cascadeOnDelete();

            $table->string('feature_key', 64);
            $table->string('status', 16)->default('inactive'); // active|inactive
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->unique(['package_id', 'feature_key'], 'uniq_package_feature');
            $table->index(['feature_key', 'status'], 'idx_pkg_feature_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_feature_entitlements');
    }
};
