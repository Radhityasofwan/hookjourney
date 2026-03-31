<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Lessons (Master Materi)
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            
            // Relasi
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('modules')->cascadeOnDelete();
            
            // Identitas
            $table->string('title');
            $table->string('slug')->nullable();
            
            // Konten
            $table->string('type')->default('video'); // video, text
            $table->string('video_url')->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->longText('content_html')->nullable();
            
            // Gating & Requirements (Penting untuk Controller/Middleware)
            $table->boolean('is_published')->default(true);
            $table->boolean('is_preview')->default(false); // Free preview
            $table->boolean('require_watch_full')->default(true); // Wajib tonton sampai habis
            $table->boolean('require_quiz_pass')->default(false); // Wajib lulus kuis
            
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 2. Tabel Lesson Progress (Tracking Siswa)
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();

            // Progress Data
            $table->integer('watched_seconds')->default(0);
            $table->integer('watched_percent')->default(0);
            $table->integer('last_position_seconds')->default(0);

            // Completion Timestamps
            $table->timestamp('video_completed_at')->nullable();
            $table->timestamp('quiz_passed_at')->nullable();
            $table->timestamp('completed_at')->nullable(); // Final completion status

            $table->timestamps();

            // Index Unik: 1 User hanya punya 1 progress per lesson
            $table->unique(['merchant_id', 'user_id', 'lesson_id'], 'uq_progress_unique');
            $table->index(['merchant_id', 'lesson_id']);
        });

        // 3. Tabel Lesson Prerequisites (Optional, jika ingin logic prasyarat kompleks)
        Schema::create('lesson_prerequisites', function (Blueprint $table) {
            $table->id();
            // Implementasi MVP biasanya hanya butuh ID, logic urutan via sort_order controller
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