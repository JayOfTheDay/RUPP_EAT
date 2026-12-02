<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\PayWayGateway;
use App\Services\ActivityLogger;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** KHQR / card payments for the customer app, the PayWay callback, and admin refunds. */
class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** POST /api/orders/{order}/payment — open (or reuse) the KHQR code / card checkout. */
    public function start(Request $request, Order $order): JsonResponse
    {
        $payment = $this->payments->start($order, $request->user());

        return $this->ok(new PaymentResource($payment->load('order')));
    }

    /** GET /api/orders/{order}/payment — the app polls this while the customer pays. */
    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 404);

        $payment = $this->payments->latest($order);
        if ($payment) {
            $payment = $this->payments->refresh($payment);
        }
        $this->payments->expireUnpaidOrders($order);

        return $this->ok($payment ? new PaymentResource($payment->load('order')) : null);
    }

    /** POST /api/orders/{order}/payment/simulate — TEST provider only (local demo). */
    public function simulate(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 404);
        $data = $request->validate(['result' => ['required', 'in:paid,failed']]);

        $payment = $this->payments->latest($order) ?? abort(404);
        $payment = $this->payments->simulate($payment, $data['result']);

        return $this->ok(new PaymentResource($payment->load('order')), $data['result'] === 'paid' ? 'TEST payment approved.' : 'TEST payment declined.');
    }

    /**
     * POST /api/payments/payway/callback — PayWay's push after a payment.
     * The body is never trusted: it only tells us which tran_id to re-check with check-transaction.
     */
    public function paywayCallback(Request $request): JsonResponse
    {
        $tranId = (string) $request->input('tran_id', '');
        $payment = $tranId !== '' ? Payment::where('provider', 'payway')->where('provider_reference', $tranId)->first() : null;

        if (PayWayGateway::configured()) {
            $signature = (new PayWayGateway(config('payments.payway')))->callbackSignatureValid($request);
            if ($signature === false) {
                Log::warning('PayWay callback signature mismatch (status is still verified with check-transaction)', ['tran_id' => $tranId]);
            }
        }

        if ($payment) {
            if ($payment->status === PaymentStatus::Failed) {
                // A late payment after the session expired: check it anyway so the money is not lost.
                $gateway = $this->payments->gatewayFor($payment);
                if ($gateway && $gateway->check($payment)->isPaid()) {
                    $this->payments->markPaid($payment, ['late' => true]);
                }
            } else {
                $this->payments->refresh($payment, force: true);
            }
        }

        return response()->json(['success' => true]);
    }

    /** POST /api/admin/orders/{order}/refunded — admin refunded the money in the provider portal. */
    public function markRefunded(Request $request, Order $order): JsonResponse
    {
        if ($order->payment_status !== PaymentStatus::RefundPending) {
            throw ValidationException::withMessages(['payment' => 'This order has no refund waiting.']);
        }
        $order->payments()->where('status', PaymentStatus::RefundPending)->update(['status' => PaymentStatus::Refunded]);
        $order->update(['payment_status' => PaymentStatus::Refunded]);
        ActivityLogger::log('payment.refunded', "Order {$order->order_number} marked as refunded", $order);

        return $this->ok(['payment_status' => PaymentStatus::Refunded->value], 'Marked as refunded.');
    }
}
