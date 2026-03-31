<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perbaiki tabel quiz_options
        if (Schema::hasTable('quiz_options')) {
            Schema::table('quiz_options', function (Blueprint $table) {
                // Skenario A: Kolom 'question_id' ada -> Rename ke 'quiz_question_id'
                if (Schema::hasColumn('quiz_options', 'question_id') && !Schema::hasColumn('quiz_options', 'quiz_question_id')) {
                    $table->renameColumn('question_id', 'quiz_question_id');
                }
                
                // Skenario B: Belum ada kolom foreign key sama sekali -> Buat baru
                if (!Schema::hasColumn('quiz_options', 'quiz_question_id') && !Schema::hasColumn('quiz_options', 'question_id')) {
                    // SQLite kadang butuh constraint eksplisit atau integer unsigned biasa
                    $table->foreignId('quiz_question_id')
                          ->nullable() // Safety agar tidak error data existing
                          ->constrained('quiz_questions')
                          ->cascadeOnDelete();
                }
            });
        }

        // 2. Pastikan tabel quiz_questions punya sort_order (untuk repeater)
        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                if (!Schema::hasColumn('quiz_questions', 'sort_order')) {
                    $table->integer('sort_order')->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        // Opsional: Rollback logic
    }
};