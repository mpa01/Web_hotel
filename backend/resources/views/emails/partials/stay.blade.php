{{-- Bloque común: código, fechas y habitaciones de la reserva. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF1E8;border-radius:12px;margin:20px 0;">
    <tr>
        <td style="padding:18px 20px;">
            <div style="font-size:12px;color:#5E5470;text-transform:uppercase;letter-spacing:1px;">{{ __('emails.code') }}</div>
            <div style="font-size:22px;font-weight:bold;letter-spacing:2px;margin-bottom:12px;">{{ $reservation->code }}</div>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
                <tr>
                    <td style="padding:3px 0;color:#5E5470;width:40%;">{{ __('emails.check_in') }}</td>
                    <td style="padding:3px 0;">{{ $checkIn }} · {{ __('emails.from_time', ['time' => $checkInTime]) }}</td>
                </tr>
                <tr>
                    <td style="padding:3px 0;color:#5E5470;">{{ __('emails.check_out') }}</td>
                    <td style="padding:3px 0;">{{ $checkOut }} · {{ __('emails.until_time', ['time' => $checkOutTime]) }}</td>
                </tr>
                <tr>
                    <td style="padding:3px 0;color:#5E5470;">{{ __('emails.stay') }}</td>
                    <td style="padding:3px 0;">{{ trans_choice('emails.nights', $reservation->nights()) }} · {{ trans_choice('emails.guests', $reservation->guests) }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;">
    @foreach ($rooms as $room)
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #EEDFE8;">
                <strong>{{ $room['type'] }}</strong>
                <span style="color:#5E5470;"> · {{ __('emails.room_number', ['number' => $room['number']]) }} · {{ trans_choice('emails.guests', $room['guests']) }}</span>
            </td>
            <td align="right" style="padding:8px 0;border-bottom:1px solid #EEDFE8;white-space:nowrap;">{{ $room['price'] }}</td>
        </tr>
    @endforeach
    <tr>
        <td style="padding:10px 0;font-weight:bold;">{{ __('emails.total') }}</td>
        <td align="right" style="padding:10px 0;font-weight:bold;font-size:18px;">{{ $total }}</td>
    </tr>
</table>
