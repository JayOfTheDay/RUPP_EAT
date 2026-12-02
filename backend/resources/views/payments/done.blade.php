@extends('payments.layout')

@php($status = $payment->status->value)

@section('head')
    @if ($status === 'pending')
        <meta http-equiv="refresh" content="3">
    @endif
@endsection

@section('title', $status === 'paid' ? 'Payment received' : 'Payment')

@section('content')
    @if ($payment->provider === 'test')
        <div class="test">TEST MODE: no money moved.</div>
    @endif
    <div class="card" style="text-align:center">
        @if ($status === 'paid')
            <div class="icon ok">✓</div>
            <h2 class="ok">Payment received</h2>
            <p class="muted">${{ number_format((float) $payment->amount, 2) }} for order {{ $payment->order->order_number }}. The store will confirm your order now.</p>
        @elseif ($status === 'pending')
            <div class="icon">⏳</div>
            <h2>Checking your payment…</h2>
            <p class="muted">This page refreshes by itself.</p>
        @else
            <div class="icon bad">✕</div>
            <h2 class="bad">Payment not completed</h2>
            <p class="muted">You were not charged. Go back to RUPP Eat to try again or pay another way.</p>
        @endif
        <a class="btn primary" href="ruppeat://payment-done?order={{ $payment->order_id }}">Back to RUPP Eat</a>
        <p class="muted" style="margin-top:14px">You can also close this page.</p>
    </div>
@endsection
