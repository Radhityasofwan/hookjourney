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
        Schema::table('quiz_attempts', function (Blueprint $table) {
            // Menambahkan kolom 'answers' bertipe JSON (atau TEXT di SQLite)
            // diletakkan setelah kolom 'is_passed' agar rapi.
            if (!Schema::hasColumn('quiz_attempts', 'answers')) {
                $table->json('answers')->nullable()->after('is_passed');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('quiz_attempts', 'answers')) {
                $table->dropColumn('answers');
            }
        });
    }
};