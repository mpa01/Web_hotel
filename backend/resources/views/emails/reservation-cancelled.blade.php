@extends('emails.layout')

@section('title', __('emails.cancelled.subject', ['code' => $reservation->code]))
@section('kicker', __('emails.cancelled.kicker'))

@section('content')
    <p style="margin:0 0 12px;font-size:20px;font-weight:bold;">{{ __('emails.hello', ['name' => $customerName]) }}</p>
    <p style="margin:0 0 4px;">
        {{ $byHotel ? __('emails.cancelled.intro_hotel') : __('emails.cancelled.intro_customer') }}
    </p>

    @include('emails.partials.stay')

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;margin-top:8px;">
        <tr>
            <td style="padding:4px 0;color:#5E5470;">{{ __('emails.cancelled.penalty') }}</td>
            <td align="right" style="padding:4px 0;">{{ $penalty }}</td>
        </tr>
        <tr>
            <td style="padding:4px 0;color:#0B7A76;font-weight:bold;">{{ __('emails.cancelled.refund') }}</td>
            <td align="right" style="padding:4px 0;color:#0B7A76;font-weight:bold;">{{ $refund }}</td>
        </tr>
    </table>

    <p style="margin:16px 0;padding:12px 16px;background:#FFF1E8;border-radius:10px;font-size:14px;">
        @if ($hasRefund)
            {{ __('emails.cancelled.refund_info', ['amount' => $refund]) }}
        @else
            {{ __('emails.cancelled.no_refund') }}
        @endif
        @if ($hasPenalty)
            {{ __('emails.cancelled.penalty_info') }}
        @endif
    </p>

    <p style="margin:24px 0 8px;text-align:center;">
        <a href="{{ $reservationUrl }}" style="display:inline-block;background:#D4246E;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:999px;">{{ __('emails.view_reservation') }}</a>
    </p>
    <p style="margin:16px 0 0;">{{ __('emails.cancelled.closing') }}</p>
@endsection
