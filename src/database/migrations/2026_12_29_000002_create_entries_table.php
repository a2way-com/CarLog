<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('date', 10);
            $table->unsignedInteger('odometer')->nullable();
            $table->decimal('litres', 8, 2)->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->boolean('full_tank')->nullable();
            $table->decimal('pressure', 6, 1)->nullable();
            $table->string('note', 500)->default('');
            $table->timestamps();

            $table->index(['car_id', 'date', 'id']);
            $table->index('kind');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};
