<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Movimientos de la pasarela de pago simulada: cobros y reembolsos.
 * Nunca se guarda el número completo de la tarjeta, solo marca y 4 últimos dígitos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);                       // App\Enums\PaymentType
            $table->string('status', 10);                     // App\Enums\PaymentStatus
            $table->decimal('amount', 10, 2);
            $table->string('card_brand', 20)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->string('reference', 40)->unique();        // id de la operación simulada
            $table->string('failure_reason', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
