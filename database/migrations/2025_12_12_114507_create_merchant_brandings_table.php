<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchant_brandings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('merchant_id')
                ->constrained('merchants')
                ->cascadeOnDelete()
                ->unique();

            $table->string('app_name')->nullable();
            $table->string('app_short_name')->nullable();

            $table->string('logo_path')->nullable();

            $table->string('pwa_icon_192_path')->nullable();
            $table->string('pwa_icon_512_path')->nullable();

            $table->string('theme_color')->default('#111827');
            $table->string('background_color')->default('#ffffff');

            $table->unsignedInteger('updated_version')->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_brandings');
    }
};
