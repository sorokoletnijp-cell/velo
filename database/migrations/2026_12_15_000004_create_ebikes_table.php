<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ebikes', function (Blueprint $table) {
            $table->id();
            $table->string('serial')->unique();
            $table->string('brand');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->string('station');
            $table->decimal('hourly_rate', 8, 2);
            $table->string('status')->default('available');
            $table->string('photo_path')->nullable();
            $table->unsignedTinyInteger('battery_level')->default(80);
            $table->unsignedSmallInteger('range_km')->default(60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ebikes');
    }
};
