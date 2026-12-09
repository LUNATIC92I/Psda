<?php
declare(strict_types=1);

namespace App\Services\Payment;

/**
 * Contract implemented by every payment provider adapter.
 * Card numbers and Mobile Money PINs are always entered on the provider's own page:
 * the platform never receives nor stores them.
 */
interface PaymentGateway
{
    public function name(): string;

    public function isTestMode(): bool;

    /** @return array<string,string> channel code => label */
    public function channels(): array;

    /** Whether the provider truly supports merchant-initiated charges for this channel. */
    public function supportsRecurring(string $channel): bool;

    /**
     * Create a payment session. Returns ['payment_url' => string, 'provider_transaction_id' => ?string].
     */
    public function initiate(array $transaction, array $customer, string $channel): array;

    /** Server-to-server status check. Never trust the browser return URL. */
    public function verify(string $reference): PaymentResult;

    /** Returns the transaction reference when the webhook signature is valid, null otherwise. */
    public function verifyWebhook(array $headers, array $payload, string $rawBody): ?string;
}
