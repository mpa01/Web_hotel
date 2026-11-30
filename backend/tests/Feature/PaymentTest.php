<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\EmailLog;
use App\Models\Payment;
use App\Models\Reservation;
use App\Rules\CardNumber;
use Tests\TestCase;

/**
 * Pasarela simulada, pago de reservas y emails de confirmación y cancelación.
 */
class PaymentTest extends TestCase
{
    private const OK_CARD = '4242 4242 4242 4242';
    private const DECLINED_CARD = '4000 0000 0000 0002';

    /** Reserva pendiente de pago (retiene 15 min) de 400 €. */
    private function pending(): Reservation
    {
        $room = $this->makeRoom($this->makeType(), '101');

        return $this->makeReservation($this->makeUser(), $room, $this->day(10), $this->day(12), ReservationStatus::PendingPayment);
    }

    private function card(array $override = []): array
    {
        return array_merge([
            'holder' => 'Ana López',
            'number' => self::OK_CARD,
            'exp_month' => 12,
            'exp_year' => (int) date('Y') + 2,
            'cvc' => '123',
        ], $override);
    }

    public function test_algoritmo_de_luhn(): void
    {
        $this->assertTrue(CardNumber::passesLuhn('4242424242424242'));
        $this->assertTrue(CardNumber::passesLuhn('4000000000000002'));
        $this->assertTrue(CardNumber::passesLuhn('5555555555554444'));
        $this->assertFalse(CardNumber::passesLuhn('4242424242424241'));
        $this->assertSame('4242424242424242', CardNumber::digits('4242 4242-4242 4242'));
    }

    public function test_pago_correcto_confirma_la_reserva_y_envia_el_email(): void
    {
        $reservation = $this->pending();

        $this->actingAs($reservation->user)
            ->postJson("/api/reservations/{$reservation->code}/pay", $this->card())
            ->assertOk()
            ->assertJson(['status' => 'confirmed', 'expires_at' => null]);

        $fresh = $reservation->fresh();
        $this->assertSame(ReservationStatus::Confirmed, $fresh->status);
        $this->assertNotNull($fresh->confirmed_at);

        // Solo se guardan la marca y los 4 últimos dígitos, nunca el número completo.
        $payment = Payment::sole();
        $this->assertSame(PaymentStatus::Succeeded, $payment->status);
        $this->assertSame(['Visa', '4242', '400.00'], [$payment->card_brand, $payment->card_last4, $payment->amount]);
        $this->assertDatabaseMissing('payments', ['card_last4' => '4242424242424242']);
        $this->assertStringNotContainsString('42424242', json_encode(Payment::all()->toArray()));

        // Email de confirmación en el Buzón, enlazado con la reserva y en su idioma.
        $mail = EmailLog::sole();
        $this->assertSame($reservation->id, $mail->reservation_id);
        $this->assertSame("Reserva confirmada · {$reservation->code}", $mail->subject);
        $this->assertStringContainsString('Visa ···· 4242', $mail->html_body);
        $this->assertStringContainsString('400 €', $mail->html_body);
    }

    public function test_tarjeta_rechazada_queda_registrada_y_se_puede_reintentar(): void
    {
        $reservation = $this->pending();
        $url = "/api/reservations/{$reservation->code}/pay";

        $this->actingAs($reservation->user)->postJson($url, $this->card(['number' => self::DECLINED_CARD]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.number.0', 'El banco ha rechazado la tarjeta. Prueba con otra tarjeta.');

        $this->assertSame(ReservationStatus::PendingPayment, $reservation->fresh()->status);
        $failed = Payment::sole();
        $this->assertSame([PaymentStatus::Failed, 'card_declined', '0002'], [$failed->status, $failed->failure_reason, $failed->card_last4]);
        $this->assertSame(0, EmailLog::count());

        // Segundo intento con otra tarjeta válida (Mastercard de prueba): aprobado.
        $this->actingAs($reservation->user)->postJson($url, $this->card(['number' => '5555 5555 5555 4444']))
            ->assertOk()->assertJsonPath('status', 'confirmed');
        $this->assertSame('Mastercard', Payment::latest('id')->first()->card_brand);
    }

    public function test_validacion_de_los_datos_de_la_tarjeta(): void
    {
        $reservation = $this->pending();
        $url = "/api/reservations/{$reservation->code}/pay";
        $user = $reservation->user;

        $this->actingAs($user)->postJson($url, $this->card(['number' => '4242 4242 4242 4241']))
            ->assertUnprocessable()->assertJsonPath('errors.number.0', 'El número de tarjeta no es válido.');

        $this->actingAs($user)->postJson($url, $this->card(['exp_month' => 1, 'exp_year' => (int) date('Y')]))
            ->assertUnprocessable()->assertJsonValidationErrors(date('n') > 1 ? 'exp_month' : []);

        $this->actingAs($user)->postJson($url, $this->card(['exp_year' => (int) date('Y') - 1]))
            ->assertUnprocessable()->assertJsonValidationErrors('exp_year');

        $this->actingAs($user)->postJson($url, $this->card(['cvc' => '12']))
            ->assertUnprocessable()->assertJsonValidationErrors('cvc');

        // American Express lleva CVC de 4 dígitos.
        $this->actingAs($user)->postJson($url, $this->card(['number' => '3782 822463 10005', 'cvc' => '123']))
            ->assertUnprocessable()->assertJsonPath('errors.cvc.0', 'El CVC debe tener 4 dígitos.');

        $this->actingAs($user)->postJson($url, ['number' => self::OK_CARD])
            ->assertUnprocessable()->assertJsonValidationErrors(['holder', 'exp_month', 'exp_year', 'cvc']);

        // Ningún intento con datos inválidos llega a la pasarela.
        $this->assertSame(0, Payment::count());
    }

    public function test_no_se_paga_una_reserva_caducada_ni_dos_veces(): void
    {
        $reservation = $this->pending();
        $url = "/api/reservations/{$reservation->code}/pay";

        $this->travel(16)->minutes();
        $this->actingAs($reservation->user)->postJson($url, $this->card())
            ->assertUnprocessable()->assertJsonValidationErrors('reservation');
        $this->assertSame(0, Payment::count());

        $this->travelBack();
        $other = $this->makeReservation($reservation->user, $this->makeRoom($this->makeType('otra'), '201'), $this->day(20), $this->day(21), ReservationStatus::PendingPayment);
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$other->code}/pay", $this->card())->assertOk();
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$other->code}/pay", $this->card())
            ->assertUnprocessable()->assertJsonValidationErrors('reservation');
        $this->assertSame(1, Payment::where('reservation_id', $other->id)->count());
    }

    public function test_solo_el_dueno_puede_pagar(): void
    {
        $reservation = $this->pending();

        $this->actingAs($this->makeUser(email: 'otro@test.test'))
            ->postJson("/api/reservations/{$reservation->code}/pay", $this->card())->assertNotFound();
        $this->actingAs($this->makeUser(UserRole::Admin, 'admin@test.test'))
            ->postJson("/api/reservations/{$reservation->code}/pay", $this->card())->assertNotFound();

        // Sin sesión (se olvida el usuario de las peticiones anteriores de este test).
        $this->app['auth']->forgetGuards();
        $this->postJson("/api/reservations/{$reservation->code}/pay", $this->card())->assertUnauthorized();
    }

    public function test_al_cancelar_se_reembolsa_a_la_misma_tarjeta_y_llega_el_email_en_su_idioma(): void
    {
        $reservation = $this->pending();
        $reservation->update(['locale' => 'de']);

        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/pay", $this->card(['number' => '5555 5555 5555 4444']));
        EmailLog::query()->delete();

        // Llegada dentro de 10 días: cancelación gratuita, se devuelve todo.
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")->assertOk();

        $refund = Payment::where('type', PaymentType::Refund->value)->sole();
        $this->assertSame(['400.00', 'Mastercard', '4444'], [$refund->amount, $refund->card_brand, $refund->card_last4]);

        $mail = EmailLog::sole();
        $this->assertSame("Buchung storniert · {$reservation->code}", $mail->subject);
        $this->assertStringContainsString('Wir haben deine Buchung wie gewünscht storniert.', $mail->html_body);
        $this->assertStringContainsString('400 €', $mail->html_body);
    }

    public function test_si_cancela_el_hotel_el_email_lo_dice(): void
    {
        $reservation = $this->pending();
        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/pay", $this->card());
        EmailLog::query()->delete();

        $admin = $this->makeUser(UserRole::Admin, 'admin@test.test');
        $this->actingAs($admin)->patchJson("/api/admin/reservations/{$reservation->code}/status", ['status' => 'cancelled', 'refund' => 'full'])
            ->assertOk();

        $this->assertStringContainsString('el hotel ha tenido que cancelar tu reserva', EmailLog::sole()->html_body);
    }

    public function test_cancelar_una_pendiente_no_envia_email(): void
    {
        $reservation = $this->pending();

        $this->actingAs($reservation->user)->postJson("/api/reservations/{$reservation->code}/cancel")->assertOk();

        $this->assertSame(0, EmailLog::count());
    }
}
