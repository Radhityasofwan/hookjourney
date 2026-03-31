<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('status', 20)->default('active'); // active|inactive|expired
            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->unique(['merchant_id', 'user_id'], 'memberships_merchant_user_unique');
            $table->index(['merchant_id', 'status'], 'memberships_merchant_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
