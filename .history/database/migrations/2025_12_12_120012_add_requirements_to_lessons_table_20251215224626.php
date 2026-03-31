<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            // Kolom untuk opsi "Wajib Tonton Video Sampai Habis"
            if (!Schema::hasColumn('lessons', 'require_watch_full')) {
                $table->boolean('require_watch_full')->default(false)->after('is_preview');
            }

            // Kolom untuk opsi "Wajib Lulus Kuis"
            if (!Schema::hasColumn('lessons', 'require_quiz_pass')) {
                $table->boolean('require_quiz_pass')->default(false)->after('require_watch_full');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (Schema::hasColumn('lessons', 'require_watch_full')) {
                $table->dropColumn(['require_watch_full', 'require_quiz_pass']);
            }
        });
    }
};