<?php
declare(strict_types=1);

namespace App\Services\Payment;

final class PaymentResult
{
    public const SUCCEEDED = 'succeeded';
    public const FAILED = 'failed';
    public const PENDING = 'pending';
    public const CANCELLED = 'cancelled';

    public function __construct(
        public readonly string $status,
        public readonly ?string $providerTransactionId = null,
        public readonly ?string $channel = null,
        public readonly ?int $amount = null,
        public readonly ?string $providerStatus = null,
        public readonly ?string $message = null,
        public readonly ?string $tokenRef = null,
        public readonly ?string $maskedLabel = null,
    ) {
    }
}
