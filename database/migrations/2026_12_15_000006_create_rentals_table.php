<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->morphs('rentable');
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('due_at');
            $table->dateTime('returned_at')->nullable();
            $table->decimal('hourly_rate', 8, 2);
            $table->decimal('discount', 4, 2)->default(0);
            $table->decimal('late_fee', 8, 2)->default(0);
            $table->decimal('total_cost', 8, 2)->nullable();
            $table->timestamps();
            $table->index(['rentable_type', 'rentable_id', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
