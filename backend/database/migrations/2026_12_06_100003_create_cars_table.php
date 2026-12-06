<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manufacturer_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->char('size', 1);
            $table->char('color', 3);
            $table->string('engine_type', 20);
            $table->timestamps();

            $table->unique(['manufacturer_id', 'name', 'color', 'engine_type']);
            $table->index('color');
            $table->index('engine_type');
            $table->index('size');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
