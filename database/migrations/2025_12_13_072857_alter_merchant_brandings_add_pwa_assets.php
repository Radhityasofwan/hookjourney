<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchant_brandings', function (Blueprint $table) {
            if (!Schema::hasColumn('merchant_brandings', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('app_short_name');
            }
            if (!Schema::hasColumn('merchant_brandings', 'pwa_icon_192_path')) {
                $table->string('pwa_icon_192_path')->nullable()->after('logo_path');
            }
            if (!Schema::hasColumn('merchant_brandings', 'pwa_icon_512_path')) {
                $table->string('pwa_icon_512_path')->nullable()->after('pwa_icon_192_path');
            }
            if (!Schema::hasColumn('merchant_brandings', 'updated_version')) {
                $table->unsignedInteger('updated_version')->default(1)->after('pwa_icon_512_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('merchant_brandings', function (Blueprint $table) {
            if (Schema::hasColumn('merchant_brandings', 'updated_version')) $table->dropColumn('updated_version');
            if (Schema::hasColumn('merchant_brandings', 'pwa_icon_512_path')) $table->dropColumn('pwa_icon_512_path');
            if (Schema::hasColumn('merchant_brandings', 'pwa_icon_192_path')) $table->dropColumn('pwa_icon_192_path');
            if (Schema::hasColumn('merchant_brandings', 'logo_path')) $table->dropColumn('logo_path');
        });
    }
};