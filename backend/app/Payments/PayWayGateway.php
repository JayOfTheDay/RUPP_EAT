<?php

namespace App\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ABA PayWay (https://developer.payway.com.kh/).
 *  - KHQR:  POST api/payment-gateway/v1/payments/generate-qr  (JSON, returns qrString / qrImage / abapay_deeplink)
 *  - Cards: browser form POST to api/payment-gateway/v1/payments/purchase (PayWay's hosted card page)
 *  - Status: POST api/payment-gateway/v1/payments/check-transaction-2
 * Every request is signed: base64(HMAC-SHA512(fields concatenated in PayWay's documented order, api_key)).
 */
class PayWayGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    public static function configured(): bool
    {
        return filled(config('payments.payway.merchant_id')) && filled(config('payments.payway.api_key'));
    }

    public function name(): string
    {
        return 'payway';
    }

    public function isTest(): bool
    {
        return false;
    }

    public function createKhqr(Payment $payment, Order $order): array
    {
        [$first, $last] = $this->names($order);
        $fields = [
            'req_time' => $this->reqTime(),
            'merchant_id' => $this->config['merchant_id'],
            'tran_id' => $payment->provider_reference,
            'amount' => $this->amount($payment),
            'items' => $this->items($order),
            'first_name' => $first,
            'last_name' => $last,
            'email' => mb_substr((string) $order->customer?->email, 0, 50),
            'phone' => $this->phone($order),
            'purchase_type' => 'purchase',
            'payment_option' => 'abapay_khqr',
            'callback_url' => base64_encode($this->callbackUrl()),
            'return_deeplink' => '',
            'currency' => 'USD',
            'custom_fields' => '',
            'return_params' => '',
            'payout' => '',
            'lifetime' => (string) max(3, (int) config('payments.session_minutes')),
            'qr_image_template' => $this->config['qr_template'],
        ];
        $fields['hash'] = $this->sign($fields, [
            'req_time', 'merchant_id', 'tran_id', 'amount', 'items', 'first_name', 'last_name', 'email', 'phone',
            'purchase_type', 'payment_option', 'callback_url', 'return_deeplink', 'currency', 'custom_fields',
            'return_params', 'payout', 'lifetime', 'qr_image_template',
        ]);
        $fields['lifetime'] = (int) $fields['lifetime'];

        $json = $this->post('generate-qr', $fields);
        $qr = $json['qrString'] ?? null;
        if (! $qr) {
            Log::warning('PayWay generate-qr failed', ['tran_id' => $payment->provider_reference, 'status' => $json['status'] ?? null]);
            throw new PaymentProviderException($this->errorMessage($json, 'ABA PayWay could not create a KHQR code. Please try again.'));
        }

        return [
            'qr_string' => $qr,
            'qr_image' => $json['qrImage'] ?? null,
            'deeplink' => $json['abapay_deeplink'] ?? null,
        ];
    }

    public function cardCheckout(Payment $payment, Order $order, string $doneUrl, string $cancelUrl): array
    {
        [$first, $last] = $this->names($order);
        $fields = [
            'req_time' => $this->reqTime(),
            'merchant_id' => $this->config['merchant_id'],
            'tran_id' => $payment->provider_reference,
            'amount' => $this->amount($payment),
            'items' => $this->items($order),
            'shipping' => '',
            'firstname' => $first,
            'lastname' => $last,
            'email' => mb_substr((string) $order->customer?->email, 0, 50),
            'phone' => $this->phone($order),
            'type' => 'purchase',
            'payment_option' => 'cards',
            'return_url' => base64_encode($this->callbackUrl()),
            'cancel_url' => $cancelUrl,
            'continue_success_url' => $doneUrl,
            'return_deeplink' => '',
            'currency' => 'USD',
            'custom_fields' => '',
            'return_params' => '',
            'payout' => '',
            'lifetime' => (string) max(3, (int) config('payments.session_minutes')),
            'additional_params' => '',
            'google_pay_token' => '',
            'skip_success_page' => '',
        ];
        $fields['hash'] = $this->sign($fields, [
            'req_time', 'merchant_id', 'tran_id', 'amount', 'items', 'shipping', 'firstname', 'lastname', 'email',
            'phone', 'type', 'payment_option', 'return_url', 'cancel_url', 'continue_success_url', 'return_deeplink',
            'currency', 'custom_fields', 'return_params', 'payout', 'lifetime', 'additional_params',
            'google_pay_token', 'skip_success_page',
        ]);
        $fields['view_type'] = $this->config['view_type'];

        return ['action' => $this->url('purchase'), 'fields' => $fields];
    }

    public function check(Payment $payment): GatewayResult
    {
        $fields = [
            'req_time' => $this->reqTime(),
            'merchant_id' => $this->config['merchant_id'],
            'tran_id' => $payment->provider_reference,
        ];
        $fields['hash'] = $this->sign($fields, ['req_time', 'merchant_id', 'tran_id']);

        try {
            $json = $this->post('check-transaction-2', $fields);
        } catch (PaymentProviderException $e) {
            return GatewayResult::pending(['error' => $e->getMessage()]); // try again on the next check
        }

        $data = is_array($json['data'] ?? null) ? $json['data'] : [];
        if (! $data) {
            return GatewayResult::pending(['status' => $json['status'] ?? null]);
        }

        $status = strtoupper((string) ($data['payment_status'] ?? ''));
        $code = $data['payment_status_code'] ?? null;
        $amount = $data['total_amount'] ?? $data['payment_amount'] ?? $data['original_amount'] ?? null;
        $currency = $data['payment_currency'] ?? $data['original_currency'] ?? $data['currency'] ?? null;
        $keep = array_intersect_key($data, array_flip([
            'payment_status', 'payment_status_code', 'total_amount', 'payment_amount', 'original_amount',
            'payment_currency', 'original_currency', 'apv', 'payment_type', 'bank_ref', 'transaction_date',
        ]));

        $result = match (true) {
            in_array($status, ['APPROVED', 'PAID', 'COMPLETED', 'SUCCESS'], true), $status === '' && (string) $code === '0' => GatewayResult::PAID,
            in_array($status, ['DECLINED', 'CANCELLED', 'CANCELED', 'FAILED', 'REFUNDED', 'EXPIRED', 'VOIDED'], true) => GatewayResult::FAILED,
            default => GatewayResult::PENDING,
        };

        return new GatewayResult($result, $amount !== null ? (float) $amount : null, $currency ? strtoupper((string) $currency) : null, $keep);
    }

    /**
     * Check the X-PayWay-HMAC-SHA512 header of a callback. The callback only *triggers* a status check
     * through check-transaction, so a forged callback can never mark an order paid; this is a second layer.
     */
    public function callbackSignatureValid(Request $request): ?bool
    {
        $header = $request->header('X-PayWay-HMAC-SHA512');
        if (! $header) {
            return null;
        }
        $payload = $request->all();
        ksort($payload);
        $concat = implode('', array_map(fn ($v) => is_array($v) ? json_encode($v) : (string) $v, $payload));
        $secret = $this->config['callback_secret'] ?: $this->config['api_key'];

        return hash_equals(base64_encode(hash_hmac('sha512', $concat, $secret, true)), $header);
    }

    private function post(string $endpoint, array $fields): array
    {
        try {
            $response = Http::timeout($this->config['timeout'] ?? 15)->acceptJson()->asJson()->post($this->url($endpoint), $fields);
        } catch (Throwable $e) {
            Log::warning("PayWay $endpoint unreachable", ['error' => $e->getMessage()]);
            throw new PaymentProviderException('Could not reach ABA PayWay. Please check your connection and try again.');
        }

        $json = $response->json();
        if (! is_array($json)) {
            Log::warning("PayWay $endpoint returned a non-JSON response", ['http' => $response->status()]);
            throw new PaymentProviderException('ABA PayWay returned an unexpected response. Please try again.');
        }

        return $json;
    }

    private function url(string $endpoint): string
    {
        return $this->config['base_url'].'/api/payment-gateway/v1/payments/'.$endpoint;
    }

    private function sign(array $fields, array $order): string
    {
        $concat = implode('', array_map(fn ($k) => (string) ($fields[$k] ?? ''), $order));

        return base64_encode(hash_hmac('sha512', $concat, $this->config['api_key'], true));
    }

    private function callbackUrl(): string
    {
        return config('payments.public_url').'/api/payments/payway/callback';
    }

    private function reqTime(): string
    {
        return now('UTC')->format('YmdHis');
    }

    private function amount(Payment $payment): string
    {
        return number_format((float) $payment->amount, 2, '.', '');
    }

    /** @return array{0: string, 1: string} */
    private function names(Order $order): array
    {
        $parts = preg_split('/\s+/', trim((string) $order->customer?->name), 2) ?: [];

        return [mb_substr($parts[0] ?? '', 0, 20), mb_substr($parts[1] ?? '', 0, 20)];
    }

    private function phone(Order $order): string
    {
        return mb_substr(preg_replace('/\D+/', '', (string) $order->customer?->phone) ?? '', 0, 20);
    }

    /** Base64 JSON item list for the receipt; left out if it would exceed PayWay's 500 character limit. */
    private function items(Order $order): string
    {
        $items = $order->items->map(fn ($i) => [
            'name' => mb_substr($i->product_name, 0, 40),
            'quantity' => $i->quantity,
            'price' => number_format((float) $i->unit_price, 2, '.', ''),
        ])->values()->all();
        $encoded = base64_encode(json_encode($items, JSON_UNESCAPED_UNICODE));

        return strlen($encoded) <= 500 ? $encoded : '';
    }

    private function errorMessage(array $json, string $fallback): string
    {
        $message = $json['status']['message'] ?? $json['description'] ?? null;

        return is_string($message) && $message !== '' ? "ABA PayWay: $message" : $fallback;
    }
}
