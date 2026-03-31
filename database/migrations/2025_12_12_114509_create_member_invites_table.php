<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_invites', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('email');
            $table->string('token')->unique();

            $table->enum('role', ['student'])->default('student');

            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();

            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['merchant_id', 'email']);
            $table->index(['merchant_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_invites');
    }
};
