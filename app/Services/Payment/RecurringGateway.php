<?php
declare(strict_types=1);

namespace App\Services\Payment;

/**
 * Implemented only by adapters whose provider contract offers payment mandates
 * (tokenised, merchant-initiated charges). If the provider does not offer it,
 * the adapter must NOT implement this interface: renewals then fall back to
 * manual payment links sent before each due date.
 */
interface RecurringGateway extends PaymentGateway
{
    /** Register a mandate after the first successful payment. Returns provider mandate reference or null. */
    public function createMandate(array $mandate, array $firstTransaction): ?string;

    /** Charge an active mandate. Final status is confirmed by webhook + verify(). */
    public function chargeMandate(array $mandate, array $transaction): PaymentResult;

    public function revokeMandate(array $mandate): bool;
}
