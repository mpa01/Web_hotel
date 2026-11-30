<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Servicios incluidos (wifi, desayuno, jacuzzi…) y qué tipos de habitación los tienen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();             // p. ej. "wifi"
            $table->string('icon', 50);                       // nombre del icono en el frontend
            $table->timestamps();
        });

        Schema::create('amenity_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();
            $table->char('locale', 2);
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['amenity_id', 'locale']);
        });

        // Tabla pivote N:M entre tipos de habitación y servicios.
        Schema::create('amenity_room_type', function (Blueprint $table) {
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained()->cascadeOnDelete();

            $table->primary(['room_type_id', 'amenity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenity_room_type');
        Schema::dropIfExists('amenity_translations');
        Schema::dropIfExists('amenities');
    }
};
