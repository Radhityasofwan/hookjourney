<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();

            $table->string('title');
            $table->string('summary')->nullable();

            $table->enum('content_type', ['video', 'text', 'file'])->default('video');

            $table->string('video_url')->nullable();
            $table->string('video_provider')->nullable();

            $table->longText('content_html')->nullable();
            $table->string('file_path')->nullable();

            $table->unsignedInteger('duration_seconds')->nullable();

            $table->enum('level', ['basic', 'pro', 'expert'])->default('basic');

            $table->boolean('is_free_preview')->default(false);
            $table->boolean('require_watch_full')->default(true);
            $table->boolean('require_quiz_pass')->default(true);

            $table->unsignedInteger('sort_order')->default(0);
            $table->enum('status', ['draft', 'published'])->default('draft');

            $table->timestamps();

            $table->index(['module_id', 'sort_order']);
            $table->index(['merchant_id', 'level']);
            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
