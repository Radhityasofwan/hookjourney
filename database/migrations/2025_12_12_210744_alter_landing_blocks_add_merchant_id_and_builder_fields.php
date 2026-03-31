<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_blocks', function (Blueprint $table) {
            if (!Schema::hasColumn('landing_blocks', 'merchant_id')) {
                $table->unsignedBigInteger('merchant_id')->nullable()->after('id');
            }

            if (!Schema::hasColumn('landing_blocks', 'landing_page_id')) {
                $table->unsignedBigInteger('landing_page_id')->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'type')) {
                $table->string('type', 40)->default('hero');
            }

            if (!Schema::hasColumn('landing_blocks', 'heading')) {
                $table->string('heading', 140)->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'body')) {
                $table->text('body')->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'content_html')) {
                $table->longText('content_html')->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'image_path')) {
                $table->string('image_path')->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'cta_label')) {
                $table->string('cta_label', 60)->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'cta_url')) {
                $table->string('cta_url', 255)->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'data')) {
                // sqlite: json as TEXT
                $table->text('data')->nullable();
            }

            if (!Schema::hasColumn('landing_blocks', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(1);
            }

            if (!Schema::hasColumn('landing_blocks', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        // indexes (sqlite safe)
        DB::statement('CREATE INDEX IF NOT EXISTS lb_merchant_page_sort_idx ON landing_blocks (merchant_id, landing_page_id, sort_order)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS lb_merchant_page_sort_idx');

        Schema::table('landing_blocks', function (Blueprint $table) {
            foreach (['is_active','sort_order','data','cta_url','cta_label','image_path','content_html','body','heading','type','landing_page_id','merchant_id'] as $col) {
                if (Schema::hasColumn('landing_blocks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};