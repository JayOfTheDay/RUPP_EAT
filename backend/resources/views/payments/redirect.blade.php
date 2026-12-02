@extends('payments.layout')

@section('title', 'Pay by card')

@section('content')
    <div class="card" style="text-align:center">
        <p class="muted">Order {{ $payment->order->order_number }}</p>
        <div class="amount">${{ number_format((float) $payment->amount, 2) }}</div>
        <p class="muted">Opening ABA PayWay secure card checkout…</p>
        <form id="payway" method="POST" action="{{ $action }}">
            @foreach ($fields as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <button type="submit" class="primary">Continue to card payment</button>
        </form>
    </div>
    <script>document.getElementById('payway').submit();</script>
@endsection
