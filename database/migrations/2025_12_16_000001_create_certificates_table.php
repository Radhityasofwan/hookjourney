<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id'); // Multi-tenant
            $table->unsignedBigInteger('user_id');     // Siswa
            $table->unsignedBigInteger('course_id');   // Kursus
            $table->string('certificate_code')->unique(); // ID Unik (Misal: CRT-2024-X8A2)
            $table->timestamp('issued_at');
            $table->timestamps();

            // Indexing untuk performa pencarian
            $table->index(['merchant_id', 'user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};