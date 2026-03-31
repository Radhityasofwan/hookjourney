<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (!Schema::hasColumn('lessons', 'attachment_path')) {
                // Kolom untuk menyimpan path file materi tambahan (PDF, Zip, dll)
                $table->string('attachment_path')->nullable()->after('content_html');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (Schema::hasColumn('lessons', 'attachment_path')) {
                $table->dropColumn('attachment_path');
            }
        });
    }
};