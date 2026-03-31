<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_brandings', function (Blueprint $table) {
            if (!Schema::hasColumn('merchant_brandings', 'signature_path')) {
                // Kolom untuk menyimpan path gambar tanda tangan
                $table->string('signature_path')->nullable()->after('pwa_icon_512_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('merchant_brandings', function (Blueprint $table) {
            if (Schema::hasColumn('merchant_brandings', 'signature_path')) {
                $table->dropColumn('signature_path');
            }
        });
    }
};