<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_options', function (Blueprint $table) {
            $table->id();

            // Relasi Eksplisit (Best Practice)
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();

            // Data Opsi
            $table->text('label'); // Gunakan text agar menampung jawaban panjang
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(1);

            $table->timestamps();

            // Indexing untuk performa query
            $table->index(['question_id', 'sort_order']);
            $table->index(['merchant_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_options');
    }
};