<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Habitaciones físicas del hotel (las 40 puertas con número).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: no se puede borrar un tipo que todavía tiene habitaciones.
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->string('number', 10)->unique();           // «204»
            $table->unsignedTinyInteger('floor');
            $table->string('notes', 255)->nullable();         // «Esquina, más luz»
            $table->boolean('is_active')->default(true);      // fuera de servicio = false
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
