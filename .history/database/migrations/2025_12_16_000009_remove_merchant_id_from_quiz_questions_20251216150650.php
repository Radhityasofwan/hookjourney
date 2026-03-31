<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Hapus kolom merchant_id dari quiz_questions karena redundant
        // (sudah ada relasi ke tabel quizzes yang punya merchant_id)
        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                // [FIX] Drop Index terlebih dahulu untuk mencegah error SQLite
                // Sesuai error log: quiz_questions_merchant_id_quiz_id_index
                try {
                    $table->dropIndex('quiz_questions_merchant_id_quiz_id_index');
                } catch (\Exception $e) {
                    // Abaikan jika index tidak ditemukan
                }

                // Coba drop index single merchant_id juga untuk jaga-jaga
                try {
                    $table->dropIndex(['merchant_id']);
                } catch (\Exception $e) {}

                if (Schema::hasColumn('quiz_questions', 'merchant_id')) {
                    // Drop foreign key dulu jika ada
                    try {
                        $table->dropForeign(['merchant_id']);
                    } catch (\Exception $e) {
                        // Abaikan jika constraint tidak ditemukan
                    }
                    $table->dropColumn('merchant_id');
                }
            });
        }

        // Lakukan hal yang sama untuk quiz_options jika ada
        if (Schema::hasTable('quiz_options')) {
            Schema::table('quiz_options', function (Blueprint $table) {
                // Drop potensi index di sini juga
                try {
                    $table->dropIndex(['merchant_id']);
                } catch (\Exception $e) {}

                if (Schema::hasColumn('quiz_options', 'merchant_id')) {
                    try {
                        $table->dropForeign(['merchant_id']);
                    } catch (\Exception $e) {
                        // Abaikan
                    }
                    $table->dropColumn('merchant_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Kembalikan kolom jika rollback (nullable agar aman)
        Schema::table('quiz_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_questions', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->after('id');
            }
        });

        Schema::table('quiz_options', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_options', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->after('id');
            }
        });
    }
};