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
            $table->string('slug')->nullable();
            
            $table->string('type')->default('video'); 
            $table->string('video_url')->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->longText('content_html')->nullable();
            
            // [UPDATE] Menambahkan Level untuk Gating Berjenjang
            // basic, intermediate, pro
            $table->string('level')->default('basic'); 

            $table->boolean('is_published')->default(true);
            $table->boolean('is_preview')->default(false);
            $table->boolean('require_watch_full')->default(true);
            $table->boolean('require_quiz_pass')->default(false);
            
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Tabel progress tetap sama
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->integer('watched_seconds')->default(0);
            $table->integer('watched_percent')->default(0);
            $table->integer('last_position_seconds')->default(0);
            $table->timestamp('video_completed_at')->nullable();
            $table->timestamp('quiz_passed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['merchant_id', 'user_id', 'lesson_id'], 'uq_progress_unique');
            $table->index(['merchant_id', 'lesson_id']);
        });

        Schema::create('lesson_prerequisites', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_prerequisites');
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('lessons');
    }
};