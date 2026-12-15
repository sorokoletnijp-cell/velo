<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mountain_bikes', function (Blueprint $table) {
            $table->id();
            $table->string('serial')->unique();
            $table->string('brand');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->string('station');
            $table->decimal('hourly_rate', 8, 2);
            $table->string('status')->default('available');
            $table->string('photo_path')->nullable();
            $table->string('suspension')->default('hardtail');
            $table->decimal('wheel_size', 3, 1)->default(29);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mountain_bikes');
    }
};
