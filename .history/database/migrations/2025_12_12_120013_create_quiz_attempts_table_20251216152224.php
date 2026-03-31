<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('quiz_attempts')) {
            Schema::create('quiz_attempts', function (Blueprint $table) {
                $table->id();

                // Relasi Foreign Keys
                $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

                // Data Inti Percobaan
                $table->unsignedSmallInteger('attempt_no')->default(1);
                $table->unsignedSmallInteger('score')->default(0);
                $table->boolean('is_passed')->default(false);

                // [PENTING] Kolom answers untuk menyimpan jawaban JSON (Wajib ada untuk Controller)
                $table->json('answers')->nullable(); 

                // Metadata (Dari struktur lama Anda)
                $table->timestamp('started_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->json('meta')->nullable();

                $table->timestamps();

                // Constraints & Indexes
                // Mencegah duplikat attempt number untuk user yang sama di kuis yang sama
                $table->unique(['quiz_id', 'user_id', 'attempt_no']);
                
                // Index tambahan untuk performa
                $table->index(['merchant_id', 'user_id']);
                $table->index(['merchant_id', 'quiz_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};