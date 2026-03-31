<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->enum('role', ['merchant_owner', 'merchant_staff', 'student']);
            $table->enum('status', ['invited', 'active', 'disabled'])->default('active');

            $table->timestamps();

            $table->unique(['merchant_id', 'user_id']);
            $table->index(['merchant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_users');
    }
};
