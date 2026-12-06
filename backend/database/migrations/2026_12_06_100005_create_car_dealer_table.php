<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_dealer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dealer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('car_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('count')->default(0);
            $table->unsignedInteger('price_cents');

            $table->unique(['dealer_id', 'car_id']);
            $table->index('car_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_dealer');
    }
};
