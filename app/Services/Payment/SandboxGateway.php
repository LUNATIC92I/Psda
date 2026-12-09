<?php
declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Database;
use App\Core\Env;

/**
 * Test gateway for the demonstration environment ONLY.
 * Every transaction it creates is flagged is_test = 1 and labelled "TEST" everywhere.
 * It refuses to run when APP_ENV=production. No money is moved.
 */
final class SandboxGateway implements RecurringGateway
{
    public function __construct()
    {
        if (Env::get('APP_ENV') === 'production') {
            throw new \LogicException('Sandbox gateway is disabled in production.');
        }
    }

    public function name(): string
    {
        return 'sandbox';
    }

    public function isTestMode(): bool
    {
        return true;
    }

    public function channels(): array
    {
        return [
            'orange_money' => 'Orange Money (test)',
            'mtn_momo' => 'MTN Mobile Money (test)',
            'moov_money' => 'Moov Money (test)',
            'wave' => 'Wave (test)',
            'card' => 'Carte Visa ou Mastercard (test)',
        ];
    }

    public function supportsRecurring(string $channel): bool
    {
        // The sandbox emulates a provider that offers mandates for cards and Orange Money only,
        // so that both renewal paths (automatic and manual) can be exercised in the demo.
        return in_array($channel, ['card', 'orange_money'], true);
    }

    public function initiate(array $transaction, array $customer, string $channel): array
    {
        return [
            'payment_url' => absolute_url('/paiement/test/' . $transaction['reference']),
            'provider_transaction_id' => 'SBX-' . strtoupper(bin2hex(random_bytes(5))),
        ];
    }

    public function verify(string $reference): PaymentResult
    {
        $t = Database::one('SELECT provider_status, provider_transaction_id, channel, amount FROM transactions WHERE reference = ? AND provider = "sandbox"', [$reference]);
        if (!$t) {
            return new PaymentResult(PaymentResult::FAILED, message: 'Unknown reference');
        }
        $status = match ($t['provider_status']) {
            'SANDBOX_APPROVED' => PaymentResult::SUCCEEDED,
            'SANDBOX_DECLINED' => PaymentResult::FAILED,
            'SANDBOX_CANCELLED' => PaymentResult::CANCELLED,
            default => PaymentResult::PENDING,
        };
        return new PaymentResult($status, $t['provider_transaction_id'], $t['channel'], (int) $t['amount'], $t['provider_status'],
            $status === PaymentResult::FAILED ? 'Paiement refusé (simulation)' : null,
            $status === PaymentResult::SUCCEEDED ? 'sbx_tok_' . substr(hash('sha256', $reference), 0, 16) : null,
            $this->maskedLabel((string) $t['channel']));
    }

    private function maskedLabel(string $channel): string
    {
        return match ($channel) {
            'card' => 'Carte test •••• 4242',
            default => ($this->channels()[$channel] ?? 'Compte test') . ' •• 00',
        };
    }

    public static function sign(array $payload): string
    {
        return hash_hmac('sha256', json_encode($payload), (string) Env::get('SANDBOX_WEBHOOK_SECRET', 'sandbox-dev-secret'));
    }

    public function verifyWebhook(array $headers, array $payload, string $rawBody): ?string
    {
        $sig = $headers['x-sandbox-signature'] ?? '';
        $expected = hash_hmac('sha256', $rawBody, (string) Env::get('SANDBOX_WEBHOOK_SECRET', 'sandbox-dev-secret'));
        if ($sig === '' || !hash_equals($expected, $sig)) {
            return null;
        }
        return isset($payload['reference']) ? (string) $payload['reference'] : null;
    }

    public function createMandate(array $mandate, array $firstTransaction): ?string
    {
        return 'sbx_mandate_' . bin2hex(random_bytes(6));
    }

    public function chargeMandate(array $mandate, array $transaction): PaymentResult
    {
        $outcome = (string) Env::get('SANDBOX_RECURRING_OUTCOME', 'approve');
        $status = $outcome === 'decline' ? 'SANDBOX_DECLINED' : 'SANDBOX_APPROVED';
        Database::update('transactions', [
            'provider_status' => $status,
            'provider_transaction_id' => 'SBX-' . strtoupper(bin2hex(random_bytes(5))),
        ], 'id = :id', ['id' => $transaction['id']]);
        return $this->verify($transaction['reference']);
    }

    public function revokeMandate(array $mandate): bool
    {
        return true;
    }
}
