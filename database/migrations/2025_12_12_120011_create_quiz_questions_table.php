<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();

            // Relasi ke Merchant & Quiz
            // Menggunakan nama tabel eksplisit 'merchants' & 'quizzes' agar lebih aman
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();

            $table->text('question');

            // [FIX PENTING] 
            // Ubah dari ENUM ke STRING.
            // SQLite sangat ketat dengan ENUM. Jika kita pakai ENUM, tipe baru (boolean/short_answer) akan ditolak.
            // Dengan STRING, kita bebas menambah tipe soal apapun di masa depan tanpa ubah database.
            $table->string('type')->default('single_choice');

            // Opsional: Poin per soal (Default 1)
            // Jika nanti ingin bobot soal berbeda-beda
            $table->unsignedSmallInteger('points')->default(1);
            
            $table->string('image_path')->nullable(); 
            $table->unsignedInteger('sort_order')->default(1);

            $table->timestamps();

            // Indexing untuk performa
            $table->index(['quiz_id', 'sort_order']);
            $table->index(['merchant_id', 'quiz_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};