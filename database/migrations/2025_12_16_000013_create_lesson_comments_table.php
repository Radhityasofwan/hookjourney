<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_comments', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('merchant_id')->index();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            
            // User ID nullable: Jika null, berarti komentar dari Merchant (Instruktur)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            
            // Parent ID untuk Reply (Threading sederhana)
            $table->foreignId('parent_id')->nullable()->constrained('lesson_comments')->cascadeOnDelete();
            
            $table->text('body');
            
            // Penanda
            $table->boolean('is_merchant_reply')->default(false); // True jika ini balasan instruktur
            $table->boolean('is_pinned')->default(false); // Highlight jawaban instruktur
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_comments');
    }
};