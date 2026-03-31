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
        // 1. Handle quiz_questions
        if (Schema::hasTable('quiz_questions')) {
            
            // Coba drop index composite secara terpisah
            try {
                Schema::table('quiz_questions', function (Blueprint $table) {
                    $table->dropIndex('quiz_questions_merchant_id_quiz_id_index');
                });
            } catch (\Exception $e) {
                // Abaikan jika index tidak ada
            }

            // Coba drop index single secara terpisah
            try {
                Schema::table('quiz_questions', function (Blueprint $table) {
                    $table->dropIndex(['merchant_id']);
                });
            } catch (\Exception $e) {
                // Abaikan jika index tidak ada
            }

            // Hapus Kolom & Foreign Key
            Schema::table('quiz_questions', function (Blueprint $table) {
                if (Schema::hasColumn('quiz_questions', 'merchant_id')) {
                    try {
                        $table->dropForeign(['merchant_id']);
                    } catch (\Exception $e) {}
                    
                    $table->dropColumn('merchant_id');
                }
            });
        }

        // 2. Handle quiz_options
        if (Schema::hasTable('quiz_options')) {
            
            // Coba drop index single secara terpisah
            try {
                Schema::table('quiz_options', function (Blueprint $table) {
                    $table->dropIndex(['merchant_id']);
                });
            } catch (\Exception $e) {
                // Abaikan
            }

            // Hapus Kolom & Foreign Key
            Schema::table('quiz_options', function (Blueprint $table) {
                if (Schema::hasColumn('quiz_options', 'merchant_id')) {
                    try {
                        $table->dropForeign(['merchant_id']);
                    } catch (\Exception $e) {}
                    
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
        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                if (!Schema::hasColumn('quiz_questions', 'merchant_id')) {
                    $table->unsignedBigInteger('merchant_id')->nullable()->after('id');
                }
            });
        }

        if (Schema::hasTable('quiz_options')) {
            Schema::table('quiz_options', function (Blueprint $table) {
                if (!Schema::hasColumn('quiz_options', 'merchant_id')) {
                    $table->unsignedBigInteger('merchant_id')->nullable()->after('id');
                }
            });
        }
    }
};