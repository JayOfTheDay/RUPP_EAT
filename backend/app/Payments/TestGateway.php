<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\URL;

/**
 * Local demo provider (PAYMENT_TEST_MODE=true on APP_ENV=local, and no PayWay keys).
 * No money moves: the "payment" succeeds or fails only when someone presses the
 * TEST approve / decline button. Every test payment is stored with provider "test".
 */
class TestGateway implements PaymentGateway
{
    public static function allowed(): bool
    {
        return (bool) config('payments.test_mode') && app()->environment('local');
    }

    public function name(): string
    {
        return 'test';
    }

    public function isTest(): bool
    {
        return true;
    }

    public function createKhqr(Payment $payment, Order $order): array
    {
        // Deliberately NOT a valid KHQR payload, so no banking app can pay it by mistake.
        $amount = number_format((float) $payment->amount, 2, '.', '');

        return ['qr_string' => "RUPP-EAT TEST PAYMENT | {$payment->provider_reference} | {$amount} USD | NOT A REAL KHQR"];
    }

    public function cardCheckout(Payment $payment, Order $order, string $doneUrl, string $cancelUrl): array
    {
        return ['action' => $doneUrl, 'fields' => []]; // the checkout page itself shows the TEST buttons
    }

    public function check(Payment $payment): GatewayResult
    {
        return match ($payment->meta['test_result'] ?? null) {
            'paid' => new GatewayResult(GatewayResult::PAID, (float) $payment->amount, 'USD', ['payment_type' => 'TEST']),
            'failed' => new GatewayResult(GatewayResult::FAILED, data: ['payment_type' => 'TEST']),
            default => GatewayResult::pending(),
        };
    }

    /** Signed URL for the TEST approve / decline buttons on the card page. */
    public static function decisionUrl(Payment $payment, string $result): string
    {
        return URL::temporarySignedRoute('pay.test', now()->addMinutes(30), ['payment' => $payment->id, 'result' => $result]);
    }
}
