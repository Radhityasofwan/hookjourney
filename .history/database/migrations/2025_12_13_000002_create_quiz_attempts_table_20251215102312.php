<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            
            $table->integer('score')->default(0);
            $table->boolean('is_passed')->default(false);
            
            // Kolom JSON untuk menyimpan jawaban user secara efisien
            // Format: {"question_id": option_id, ...}
            $table->json('answers')->nullable(); 
            
            $table->timestamps();
            
            // Index untuk mempercepat pencarian riwayat kelulusan
            $table->index(['user_id', 'quiz_id', 'is_passed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};