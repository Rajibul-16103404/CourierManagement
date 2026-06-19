<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('origin_city');
            $table->string('destination_city');
            $table->decimal('base_rate', 10, 2)->default(60.00);          // standard base
            $table->decimal('per_kg_rate', 10, 2)->default(20.00);         // per kg above 1kg
            $table->decimal('express_multiplier', 5, 2)->default(1.80);    // express = base × multiplier
            $table->decimal('overnight_multiplier', 5, 2)->default(3.50);  // overnight multiplier
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['origin_city', 'destination_city']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
    }
};
