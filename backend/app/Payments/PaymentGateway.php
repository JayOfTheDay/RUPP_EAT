<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;

/** A payment provider that can take KHQR and card payments for an order. */
interface PaymentGateway
{
    /** Stored in payments.provider: "payway" or "test". */
    public function name(): string;

    /** True for the local TEST provider (no money moves). */
    public function isTest(): bool;

    /**
     * Create a KHQR code for the payment.
     *
     * @return array{qr_string: string, qr_image?: ?string, deeplink?: ?string}
     */
    public function createKhqr(Payment $payment, Order $order): array;

    /**
     * Where the customer's browser goes to pay by card: a URL plus form fields to POST there.
     * Empty fields means "open the URL with GET".
     *
     * @return array{action: string, fields: array<string, string>}
     */
    public function cardCheckout(Payment $payment, Order $order, string $doneUrl, string $cancelUrl): array;

    /** Ask the provider whether the payment went through. Never trust the customer or a callback body alone. */
    public function check(Payment $payment): GatewayResult;
}
