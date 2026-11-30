<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fechas bloqueadas por el administrador (mantenimiento, eventos privados…).
 *
 * room_id = NULL significa que se bloquea todo el hotel.
 * Se bloquean las noches desde start_date hasta end_date, ambas incluidas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('date_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('reason', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('date_blocks');
    }
};
