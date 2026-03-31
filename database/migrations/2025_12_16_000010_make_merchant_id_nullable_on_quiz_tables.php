<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solusi Fix: Ubah merchant_id jadi Nullable alih-alih dihapus paksa (rawan error di SQLite)
        
        if (Schema::hasTable('quiz_questions')) {
            Schema::table('quiz_questions', function (Blueprint $table) {
                if (Schema::hasColumn('quiz_questions', 'merchant_id')) {
                    $table->unsignedBigInteger('merchant_id')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('quiz_options')) {
            Schema::table('quiz_options', function (Blueprint $table) {
                if (Schema::hasColumn('quiz_options', 'merchant_id')) {
                    $table->unsignedBigInteger('merchant_id')->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        // Tidak perlu rollback ketat, biarkan nullable
    }
};