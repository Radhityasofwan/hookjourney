<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel Kuis (biasanya sudah ada, cek exists dulu)
        if (!Schema::hasTable('quizzes')) {
            Schema::create('quizzes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('merchant_id');
                $table->unsignedBigInteger('lesson_id')->unique(); // 1 Lesson = 1 Quiz
                $table->string('title');
                $table->integer('passing_score')->default(70);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Tabel Pertanyaan
        if (!Schema::hasTable('quiz_questions')) {
            Schema::create('quiz_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
                $table->text('question');
                $table->string('type')->default('single_choice'); // single_choice, multiple_choice, boolean
                $table->integer('score_weight')->default(1);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // Tabel Opsi Jawaban
        if (!Schema::hasTable('quiz_options')) {
            Schema::create('quiz_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quiz_question_id')->constrained()->cascadeOnDelete();
                $table->string('label');
                $table->boolean('is_correct')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_options');
        Schema::dropIfExists('quiz_questions');
        // Schema::dropIfExists('quizzes'); // Jangan drop quiz utama jika data penting
    }
};