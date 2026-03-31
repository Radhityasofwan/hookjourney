<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_blocks', function (Blueprint $table) {
            if (!Schema::hasColumn('landing_blocks', 'landing_page_id')) {
                $table->foreignId('landing_page_id')->nullable()->after('merchant_id')->constrained('landing_pages')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('landing_blocks', 'block_type')) {
                $table->string('block_type', 40)->after('landing_page_id');
            }
            if (!Schema::hasColumn('landing_blocks', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(1)->after('block_type');
            }
            if (!Schema::hasColumn('landing_blocks', 'is_enabled')) {
                $table->boolean('is_enabled')->default(true)->after('sort_order');
            }
            if (!Schema::hasColumn('landing_blocks', 'data')) {
                $table->json('data')->nullable()->after('is_enabled');
            }

            $table->index(['merchant_id', 'landing_page_id', 'sort_order'], 'lb_idx');
        });
    }

    public function down(): void
    {
        Schema::table('landing_blocks', function (Blueprint $table) {
            $table->dropIndex('lb_idx');
            foreach (['data','is_enabled','sort_order','block_type','landing_page_id'] as $col) {
                if (Schema::hasColumn('landing_blocks', $col)) $table->dropColumn($col);
            }
        });
    }
};
