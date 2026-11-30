<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Temporadas y precio por noche de cada tipo de habitación en cada temporada.
 *
 * Una noche usa el precio de la temporada que la contiene (start_date y
 * end_date incluidos). Si no cae en ninguna, se usa el precio base del tipo.
 * Que dos temporadas no se solapen se valida en el servidor al guardarlas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });

        Schema::create('season_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->decimal('price_per_night', 8, 2);
            $table->timestamps();

            $table->unique(['season_id', 'room_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('season_prices');
        Schema::dropIfExists('seasons');
    }
};
