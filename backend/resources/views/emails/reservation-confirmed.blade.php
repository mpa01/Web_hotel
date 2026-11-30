@extends('emails.layout')

@section('title', __('emails.confirmed.subject', ['code' => $reservation->code]))
@section('kicker', __('emails.confirmed.kicker'))

@section('content')
    <p style="margin:0 0 12px;font-size:20px;font-weight:bold;">{{ __('emails.hello', ['name' => $customerName]) }}</p>
    <p style="margin:0 0 4px;">{{ __('emails.confirmed.intro') }}</p>

    @include('emails.partials.stay')

    @if ($card)
        <p style="margin:12px 0;color:#0B7A76;">✓ {{ __('emails.confirmed.paid_with', ['card' => $card, 'amount' => $total]) }}</p>
    @endif

    @if ($reservation->special_requests)
        <p style="margin:12px 0;"><strong>{{ __('emails.requests') }}:</strong><br>{{ $reservation->special_requests }}</p>
    @endif

    <p style="margin:16px 0;padding:12px 16px;background:#E3F4F2;border-radius:10px;color:#0B7A76;font-size:14px;">
        {{ __('emails.confirmed.free_until', ['date' => $freeUntil]) }}
        {{ __('emails.confirmed.late_rule') }}
    </p>

    <p style="margin:24px 0 8px;text-align:center;">
        <a href="{{ $reservationUrl }}" style="display:inline-block;background:#D4246E;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:999px;">{{ __('emails.view_reservation') }}</a>
    </p>
    <p style="margin:16px 0 0;">{{ __('emails.confirmed.closing') }}</p>
@endsection
