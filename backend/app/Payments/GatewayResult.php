<?php

namespace App\Payments;

/** The provider's answer about one payment. */
final class GatewayResult
{
    public const PAID = 'paid';
    public const PENDING = 'pending';
    public const FAILED = 'failed';

    public function __construct(
        public readonly string $status,
        public readonly ?float $amount = null,
        public readonly ?string $currency = null,
        public readonly array $data = [],
    ) {}

    public static function pending(array $data = []): self
    {
        return new self(self::PENDING, data: $data);
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    public function isFailed(): bool
    {
        return $this->status === self::FAILED;
    }
}
