<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jika table belum ada -> create lengkap
        if (!Schema::hasTable('quiz_attempts')) {
            Schema::create('quiz_attempts', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('merchant_id')->index();
                $table->unsignedBigInteger('quiz_id')->index();
                $table->unsignedBigInteger('lesson_id')->index();
                $table->unsignedBigInteger('user_id')->index();

                $table->unsignedTinyInteger('score')->default(0);
                $table->boolean('is_passed')->default(false);

                $table->json('answers')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'quiz_id', 'is_passed'], 'quiz_attempts_user_quiz_passed_idx');
            });

            return;
        }

        // Jika table SUDAH ADA -> pastikan kolom-kolom yang dibutuhkan ada
        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_attempts', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->index();
            }
            if (!Schema::hasColumn('quiz_attempts', 'quiz_id')) {
                $table->unsignedBigInteger('quiz_id')->nullable()->index();
            }
            if (!Schema::hasColumn('quiz_attempts', 'lesson_id')) {
                $table->unsignedBigInteger('lesson_id')->nullable()->index();
            }
            if (!Schema::hasColumn('quiz_attempts', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
            if (!Schema::hasColumn('quiz_attempts', 'score')) {
                $table->unsignedTinyInteger('score')->default(0);
            }
            if (!Schema::hasColumn('quiz_attempts', 'is_passed')) {
                $table->boolean('is_passed')->default(false)->index();
            }
            if (!Schema::hasColumn('quiz_attempts', 'answers')) {
                // SQLite akan simpan json sebagai TEXT anyway
                $table->json('answers')->nullable();
            }
            if (!Schema::hasColumn('quiz_attempts', 'created_at')) {
                $table->timestamps();
            }
        });

        // Catatan:
        // Untuk SQLite, cek/ubah nama index existing itu tricky.
        // Kita sengaja tidak memaksa "drop+create index" di sini supaya aman.
        // Index tambahan sudah cukup karena query utama pakai where user_id + quiz_id + is_passed.
    }

    public function down(): void
    {
        // Down aman: drop table kalau ada
        Schema::dropIfExists('quiz_attempts');
    }
};
