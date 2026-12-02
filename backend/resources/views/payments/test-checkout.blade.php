@extends('payments.layout')

@section('title', 'TEST card payment')

@section('content')
    <div class="test">TEST MODE: no card is charged and no money moves. This page only exists on the local demo server.</div>
    <div class="card">
        <p class="muted">{{ $payment->order->store->name }} · order {{ $payment->order->order_number }}</p>
        <div class="amount">${{ number_format((float) $payment->amount, 2) }}</div>
        <p class="muted">Credit / debit card (simulated)</p>

        <form method="POST" action="{{ $approveUrl }}">
            @csrf
            <button type="submit" class="primary">Approve TEST payment</button>
        </form>
        <form method="POST" action="{{ $declineUrl }}">
            @csrf
            <button type="submit" class="danger">Decline TEST payment</button>
        </form>
    </div>
@endsection
