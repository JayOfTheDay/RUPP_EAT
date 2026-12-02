<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Payments\GatewayResult;
use App\Payments\PaymentGateway;
use App\Payments\PaymentProviderException;
use App\Payments\PayWayGateway;
use App\Payments\TestGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * KHQR and card payments. An online order is created as "awaiting_payment" (the store does not see it);
 * it becomes "pending" for the store only after the provider confirms the money arrived.
 *
 *   start()   -> opens a payment session (KHQR code or card checkout) for the order
 *   refresh() -> asks the provider for the status (from the app's polling, the callback, or the scheduler)
 *   markPaid() / markFailed() -> the only places a payment changes status
 */
class PaymentService
{
    private const CHECK_EVERY_SECONDS = 3;

    public function __construct(
        private NotificationService $notifications,
        private OrderWorkflowService $workflow,
    ) {}

    /** The provider new payments use: PayWay when keys are set, else the local TEST provider, else none. */
    public function gateway(): ?PaymentGateway
    {
        if (PayWayGateway::configured()) {
            return new PayWayGateway(config('payments.payway'));
        }

        return TestGateway::allowed() ? new TestGateway : null;
    }

    /** The provider that created an existing payment. */
    public function gatewayFor(Payment $payment): ?PaymentGateway
    {
        return match ($payment->provider) {
            'payway' => PayWayGateway::configured() ? new PayWayGateway(config('payments.payway')) : null,
            'test' => TestGateway::allowed() ? new TestGateway : null,
            default => null,
        };
    }

    /** For GET /settings/public: which online methods checkout can offer. */
    public function availability(): array
    {
        $gateway = $this->gateway();

        return [
            'khqr' => $gateway !== null,
            'card' => $gateway !== null,
            'provider' => $gateway?->name(),
            'test_mode' => $gateway?->isTest() ?? false,
        ];
    }

    /** Open (or reuse) a payment session for an order that is waiting for payment. */
    public function start(Order $order, User $customer): Payment
    {
        abort_unless($order->customer_id === $customer->id, 404);
        if (! $order->payment_method->isOnline()) {
            throw ValidationException::withMessages(['payment' => 'This order is paid in cash.']);
        }

        // A session that was paid a moment ago (or expired) must be settled before opening a new one.
        if ($current = $this->latest($order)) {
            $this->refresh($current, force: true);
            $order->refresh();
        }
        if ($order->status !== OrderStatus::AwaitingPayment) {
            throw ValidationException::withMessages(['payment' => $order->payment_status === PaymentStatus::Paid
                ? 'This order is already paid.'
                : 'This order can no longer be paid ('.$order->status->label().').']);
        }

        $gateway = $this->gateway() ?? throw ValidationException::withMessages([
            'payment' => 'Online payment is not available right now. Please cancel this order and pay with cash.',
        ]);

        return DB::transaction(function () use ($order, $gateway) {
            $order = Order::with(['items', 'customer'])->lockForUpdate()->findOrFail($order->id);

            $live = $order->payments()->where('status', PaymentStatus::Pending)->where('expires_at', '>', now()->addSeconds(30))->latest()->first();
            if ($live && $live->provider === $gateway->name()) {
                return $live;
            }
            $order->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Failed]);

            $payment = $order->payments()->create([
                'method' => $order->payment_method,
                'amount' => $order->total,
                'currency' => 'USD',
                'status' => PaymentStatus::Pending,
                'provider' => $gateway->name(),
                'provider_reference' => $this->tranId(),
                'expires_at' => now()->addMinutes(config('payments.session_minutes')),
                'meta' => [],
            ]);

            try {
                $meta = $order->payment_method === PaymentMethod::Khqr ? $gateway->createKhqr($payment, $order) : [];
            } catch (PaymentProviderException $e) {
                throw ValidationException::withMessages(['payment' => $e->getMessage()]);
            }
            $payment->update(['meta' => $meta]);
            $order->update(['payment_status' => PaymentStatus::Pending]);

            return $payment;
        });
    }

    /** Ask the provider about a pending payment (rate limited per payment unless forced). */
    public function refresh(Payment $payment, bool $force = false): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            return $payment;
        }
        if (! $force && $payment->checked_at && $payment->checked_at->gt(now()->subSeconds(self::CHECK_EVERY_SECONDS))) {
            return $payment;
        }

        $gateway = $this->gatewayFor($payment);
        if (! $gateway) {
            return $payment; // provider switched off: leave it pending; the order expires on its own
        }

        $result = $gateway->check($payment);
        $payment->forceFill(['checked_at' => now()])->save();

        if ($result->isPaid()) {
            if (! $this->amountMatches($payment, $result)) {
                return $this->markFailed($payment, 'Paid amount does not match the order total', $result->data);
            }

            return $this->markPaid($payment, $result->data);
        }
        if ($result->isFailed()) {
            return $this->markFailed($payment, 'Payment was declined or cancelled', $result->data);
        }
        // Give late payments a short grace period after the code/checkout expires.
        if ($payment->expires_at && $payment->expires_at->lt(now()->subMinutes(2))) {
            return $this->markFailed($payment, 'Payment session expired');
        }

        return $payment;
    }

    /** TEST provider only: the approve / decline buttons. */
    public function simulate(Payment $payment, string $result): Payment
    {
        $gateway = $this->gatewayFor($payment);
        if (! $gateway?->isTest() || ! in_array($result, ['paid', 'failed'], true)) {
            abort(404);
        }
        if ($payment->status === PaymentStatus::Pending) {
            $payment->update(['meta' => array_merge($payment->meta ?? [], ['test_result' => $result])]);
        }

        return $this->refresh($payment, force: true);
    }

    /** The money arrived: the order goes to the store. Safe to call twice (callback + polling). */
    public function markPaid(Payment $payment, array $providerData = []): Payment
    {
        $released = false;

        DB::transaction(function () use ($payment, $providerData, &$released) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== PaymentStatus::Pending && $payment->status !== PaymentStatus::Failed) {
                return; // already settled
            }
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'meta' => array_merge($payment->meta ?? [], ['provider' => $providerData]),
            ]);

            if ($order->status === OrderStatus::AwaitingPayment) {
                $order->update(['status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Paid]);
                $order->statusLogs()->create([
                    'from_status' => OrderStatus::AwaitingPayment->value,
                    'to_status' => OrderStatus::Pending->value,
                    'note' => 'Paid by '.$order->payment_method->label().($payment->provider === 'test' ? ' (TEST)' : ''),
                ]);
                $released = true;
            } else {
                // Paid after the order was cancelled (or paid twice): the money must go back.
                $payment->update(['status' => PaymentStatus::RefundPending]);
                $order->update(['payment_status' => PaymentStatus::RefundPending]);
                ActivityLogger::log('payment.refund_needed', "Order {$order->order_number} was paid after it was cancelled. Refund it in the provider portal.", $order);
            }
        });

        $payment->refresh();
        $order = $payment->order()->with('store')->first();
        if ($released) {
            ActivityLogger::log('payment.paid', "Order {$order->order_number} paid by {$order->payment_method->label()}", $order, ['provider' => $payment->provider]);
            $this->notifications->paymentReceived($order);
            $this->notifications->newOrderForStore($order);
            event(new OrderStatusChanged($order, OrderStatus::AwaitingPayment->value, OrderStatus::Pending->value));
        }

        return $payment;
    }

    public function markFailed(Payment $payment, string $reason, array $providerData = []): Payment
    {
        DB::transaction(function () use ($payment, $reason, $providerData) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== PaymentStatus::Pending) {
                return;
            }
            $payment->update([
                'status' => PaymentStatus::Failed,
                'meta' => array_merge($payment->meta ?? [], ['failure' => $reason, 'provider' => $providerData]),
            ]);
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            if ($order->status === OrderStatus::AwaitingPayment && $order->payment_status === PaymentStatus::Pending) {
                $order->update(['payment_status' => PaymentStatus::Unpaid]); // the customer can try again
            }
        });

        return $payment->refresh();
    }

    /** Cancel online orders that stayed unpaid too long, returning their stock. Returns how many. */
    public function expireUnpaidOrders(?Order $only = null): int
    {
        $cutoff = now()->subMinutes(config('payments.unpaid_order_minutes'));
        $orders = Order::where('status', OrderStatus::AwaitingPayment)
            ->where('created_at', '<', $cutoff)
            ->when($only, fn ($q) => $q->whereKey($only->id))
            ->get();

        $cancelled = 0;
        foreach ($orders as $order) {
            if ($pending = $order->payments()->where('status', PaymentStatus::Pending)->latest()->first()) {
                $this->refresh($pending, force: true); // one last check before giving up
            }
            $order->refresh();
            if ($order->status === OrderStatus::AwaitingPayment) {
                try {
                    $this->workflow->transition($order, OrderStatus::Cancelled, null, 'Payment was not completed in time');
                    $cancelled++;
                } catch (ValidationException) {
                    // changed concurrently; the next run will see the new state
                }
            }
        }

        return $cancelled;
    }

    public function latest(Order $order): ?Payment
    {
        return $order->payments()->whereIn('provider', ['payway', 'test'])->latest()->first();
    }

    private function amountMatches(Payment $payment, GatewayResult $result): bool
    {
        if ($result->amount === null) {
            return true; // provider did not report it; the tran_id was created for this exact amount
        }
        if ($result->currency && $result->currency !== 'USD') {
            return false;
        }

        return abs($result->amount - (float) $payment->amount) < 0.01;
    }

    /** PayWay tran_id: at most 20 characters, unique. */
    private function tranId(): string
    {
        do {
            $id = 'RE'.now()->format('ymd').strtoupper(Str::random(10));
        } while (Payment::where('provider_reference', $id)->exists());

        return $id;
    }
}
