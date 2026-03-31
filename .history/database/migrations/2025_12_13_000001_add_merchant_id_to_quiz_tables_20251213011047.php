<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // quizzes
        Schema::table('quizzes', function (Blueprint $table) {
            if (!Schema::hasColumn('quizzes', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->index();
            }
        });

        // quiz_questions
        Schema::table('quiz_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_questions', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->index();
            }
        });

        // quiz_options
        Schema::table('quiz_options', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_options', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->index();
            }
        });

        // Backfill (works on SQLite + MySQL)
        if (Schema::hasColumn('quizzes', 'merchant_id')) {
            DB::statement("
                UPDATE quizzes
                SET merchant_id = (
                    SELECT lessons.merchant_id
                    FROM lessons
                    WHERE lessons.id = quizzes.lesson_id
                )
                WHERE merchant_id IS NULL
            ");
        }

        if (Schema::hasColumn('quiz_questions', 'merchant_id')) {
            DB::statement("
                UPDATE quiz_questions
                SET merchant_id = (
                    SELECT quizzes.merchant_id
                    FROM quizzes
                    WHERE quizzes.id = quiz_questions.quiz_id
                )
                WHERE merchant_id IS NULL
            ");
        }

        if (Schema::hasColumn('quiz_options', 'merchant_id')) {
            DB::statement("
                UPDATE quiz_options
                SET merchant_id = (
                    SELECT quiz_questions.merchant_id
                    FROM quiz_questions
                    WHERE quiz_questions.id = quiz_options.question_id
                )
                WHERE merchant_id IS NULL
            ");
        }
    }

    public function down(): void
    {
        Schema::table('quiz_options', function (Blueprint $table) {
            if (Schema::hasColumn('quiz_options', 'merchant_id')) {
                $table->dropIndex(['merchant_id']);
                $table->dropColumn('merchant_id');
            }
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            if (Schema::hasColumn('quiz_questions', 'merchant_id')) {
                $table->dropIndex(['merchant_id']);
                $table->dropColumn('merchant_id');
            }
        });

        Schema::table('quizzes', function (Blueprint $table) {
            if (Schema::hasColumn('quizzes', 'merchant_id')) {
                $table->dropIndex(['merchant_id']);
                $table->dropColumn('merchant_id');
            }
        });
    }
};
