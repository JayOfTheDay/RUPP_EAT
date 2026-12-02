<?php

namespace App\Http\Resources;

use App\Enums\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/** An online payment session as the customer app sees it. */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $meta = $this->meta ?? [];
        $isCard = $this->method === PaymentMethod::Card;

        return [
            'id' => $this->id,
            'method' => $this->method->value,
            'method_label' => $this->method->label(),
            'status' => $this->status->value,
            'provider' => $this->provider,
            'is_test' => $this->provider === 'test',
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'reference' => $this->provider_reference,
            'expires_at' => $this->expires_at,
            'paid_at' => $this->paid_at,
            'failure' => $meta['failure'] ?? null,
            'qr_string' => $this->method === PaymentMethod::Khqr ? ($meta['qr_string'] ?? null) : null,
            'qr_image' => $this->method === PaymentMethod::Khqr ? ($meta['qr_image'] ?? null) : null,
            'deeplink' => $meta['deeplink'] ?? null,
            // Card checkout page, signed and opened in the phone's browser (built for the host the app reached us on).
            'checkout_url' => $isCard && $this->status->value === 'pending' ? $this->signedFor($request, 'pay.checkout') : null,
            'order_id' => $this->order_id,
            'order_status' => $this->whenLoaded('order', fn () => $this->order->status->value),
            'order_payment_status' => $this->whenLoaded('order', fn () => $this->order->payment_status->value),
        ];
    }

    private function signedFor(Request $request, string $route): string
    {
        URL::forceRootUrl($request->getSchemeAndHttpHost());
        try {
            return URL::temporarySignedRoute($route, now()->addMinutes(30), ['payment' => $this->id]);
        } finally {
            URL::forceRootUrl(null);
        }
    }
}
