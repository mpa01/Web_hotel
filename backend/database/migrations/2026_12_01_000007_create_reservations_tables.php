<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservas (cabecera) y habitaciones incluidas en cada reserva (líneas).
 *
 * Una reserva ocupa las noches [check_in, check_out): el día de salida
 * no cuenta como noche, así otra reserva puede entrar ese mismo día.
 * Todas las habitaciones de una misma reserva comparten fechas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();             // «AIH-7K2Q9X», el que ve el cliente
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedTinyInteger('guests');            // total de huéspedes
            $table->string('status', 20)->index();            // App\Enums\ReservationStatus
            $table->decimal('total_amount', 10, 2);
            $table->decimal('penalty_amount', 10, 2)->default(0);  // 25 % si cancela tarde
            $table->decimal('refunded_amount', 10, 2)->default(0);
            $table->char('locale', 2)->default('es');         // idioma de los emails
            $table->text('special_requests')->nullable();
            $table->timestamp('expires_at')->nullable();      // fin de la retención si no paga
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['check_in', 'check_out']);
        });

        Schema::create('reservation_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('guests');
            $table->decimal('price_total', 10, 2);
            $table->json('nightly_prices');                   // [{"date":"2027-07-01","price":189.00}, …]
            $table->timestamps();

            // Una misma habitación no puede aparecer dos veces en la misma reserva.
            $table->unique(['reservation_id', 'room_id']);
            $table->index('room_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_rooms');
        Schema::dropIfExists('reservations');
    }
};
