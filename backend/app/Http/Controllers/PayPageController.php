<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payments\TestGateway;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Card checkout pages opened in the phone's browser from a signed link.
 * PayWay: an auto-submitting form to PayWay's hosted card page. TEST: approve / decline buttons.
 */
class PayPageController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** GET /pay/{payment}/checkout (signed) */
    public function checkout(Request $request, Payment $payment): View
    {
        $payment->load('order.items', 'order.customer', 'order.store');
        $done = $this->signed($request, 'pay.done', $payment);

        if ($payment->status !== PaymentStatus::Pending || ($payment->expires_at && $payment->expires_at->isPast())) {
            return $this->donePage($payment);
        }

        $gateway = $this->payments->gatewayFor($payment) ?? abort(404);
        if ($gateway->isTest()) {
            return view('payments.test-checkout', [
                'payment' => $payment,
                'approveUrl' => $this->signed($request, 'pay.test', $payment, ['result' => 'paid']),
                'declineUrl' => $this->signed($request, 'pay.test', $payment, ['result' => 'failed']),
            ]);
        }

        $checkout = $gateway->cardCheckout($payment, $payment->order, $done, $done);

        return view('payments.redirect', ['payment' => $payment, 'action' => $checkout['action'], 'fields' => $checkout['fields']]);
    }

    /** POST /pay/{payment}/test/{result} (signed) — TEST provider only. */
    public function test(Request $request, Payment $payment, string $result): RedirectResponse
    {
        abort_unless(TestGateway::allowed() && $payment->provider === 'test', 404);
        $this->payments->simulate($payment, $result);

        return redirect()->to($this->signed($request, 'pay.done', $payment));
    }

    /** GET /pay/{payment}/done (signed) — where the browser lands after paying. */
    public function done(Payment $payment): View
    {
        $payment = $this->payments->refresh($payment, force: true);

        return $this->donePage($payment->load('order'));
    }

    private function donePage(Payment $payment): View
    {
        return view('payments.done', ['payment' => $payment]);
    }

    private function signed(Request $request, string $route, Payment $payment, array $params = []): string
    {
        URL::forceRootUrl($request->getSchemeAndHttpHost());
        try {
            return URL::temporarySignedRoute($route, now()->addMinutes(30), ['payment' => $payment->id] + $params);
        } finally {
            URL::forceRootUrl(null);
        }
    }
}
