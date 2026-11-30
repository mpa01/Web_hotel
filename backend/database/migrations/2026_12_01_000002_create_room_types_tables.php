<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tipos de habitación, sus textos en cada idioma y sus imágenes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();             // identificador para la URL
            $table->unsignedTinyInteger('capacity');          // nº máximo de huéspedes
            $table->unsignedSmallInteger('size_m2');
            $table->decimal('base_price', 8, 2);              // €/noche fuera de temporada
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('room_type_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->char('locale', 2);                        // es | en | de
            $table->string('name', 100);
            $table->string('short_description', 255);
            $table->text('description');
            $table->string('bed_description', 100);           // p. ej. «Cama king size»
            $table->timestamps();

            $table->unique(['room_type_id', 'locale']);
        });

        Schema::create('room_type_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('path');                           // ruta relativa de la imagen
            $table->boolean('is_cover')->default(false);      // imagen principal
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_type_images');
        Schema::dropIfExists('room_type_translations');
        Schema::dropIfExists('room_types');
    }
};
