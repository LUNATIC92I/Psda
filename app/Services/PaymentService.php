<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Logger;
use App\Services\Payment\GatewayFactory;
use App\Services\Payment\PaymentResult;
use App\Services\Payment\RecurringGateway;

/**
 * Orchestrates payments. Golden rules:
 *  - a payment is only considered successful after a server-side verification with the provider;
 *  - webhooks are stored, their signature checked, and processed idempotently;
 *  - merchant-initiated (automatic) charges only happen with an active mandate, explicit consent,
 *    and a provider adapter that really implements RecurringGateway.
 */
final class PaymentService
{
    /** Start a customer-present payment for an installment. Returns the provider URL to redirect to. */
    public static function startInstallmentPayment(int $installmentId, int $userId, string $channel): string
    {
        $gw = GatewayFactory::default();
        if (!isset($gw->channels()[$channel])) {
            throw new \InvalidArgumentException('Moyen de paiement non disponible.');
        }
        $inst = Database::one(
            'SELECT i.*, s.user_id, s.currency, s.status AS sub_status FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id WHERE i.id = ?',
            [$installmentId]
        );
        if (!$inst || (int) $inst['user_id'] !== $userId) {
            throw new \RuntimeException('Échéance introuvable.');
        }
        if (!in_array($inst['status'], ['pending', 'failed', 'scheduled'], true)) {
            throw new \RuntimeException('Cette échéance n\'est pas payable.');
        }
        $user = Database::one(
            'SELECT u.id, u.email, u.first_name, u.last_name, u.phone, sp.address, sp.country_of_residence FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE u.id = ?',
            [$userId]
        );
        $txnId = Database::insert('transactions', [
            'reference' => Numbers::transaction(),
            'user_id' => $userId,
            'subscription_id' => $inst['subscription_id'],
            'installment_id' => $inst['id'],
            'provider' => $gw->name(),
            'channel' => $channel,
            'type' => (int) $inst['sequence'] === 1 ? 'initial' : 'manual',
            'amount' => (int) $inst['amount'],
            'currency' => $inst['currency'],
            'status' => 'initiated',
            'is_test' => $gw->isTestMode() ? 1 : 0,
            'created_at' => now(),
        ]);
        $txn = Database::one('SELECT * FROM transactions WHERE id = ?', [$txnId]);
        try {
            $res = $gw->initiate($txn, $user, $channel);
        } catch (\Throwable $e) {
            Database::update('transactions', ['status' => 'failed', 'failure_reason' => mb_substr($e->getMessage(), 0, 255), 'updated_at' => now()], 'id = :id', ['id' => $txnId]);
            throw $e;
        }
        Database::update('transactions', [
            'status' => 'pending',
            'payment_url' => $res['payment_url'],
            'provider_transaction_id' => $res['provider_transaction_id'],
            'updated_at' => now(),
        ], 'id = :id', ['id' => $txnId]);
        Audit::log('payment.initiated', 'transaction', $txnId, ['installment' => $inst['id'], 'channel' => $channel]);
        return $res['payment_url'];
    }

    /**
     * Webhook entry point. Returns HTTP status to answer the provider with.
     */
    public static function handleWebhook(string $provider, array $headers, array $payload, string $rawBody): int
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        try {
            $gw = GatewayFactory::make($provider);
        } catch (\Throwable) {
            return 404;
        }
        $eventKey = hash('sha256', $provider . '|' . $rawBody);
        $existing = Database::one('SELECT id, processed FROM payment_webhooks WHERE provider = ? AND event_key = ?', [$provider, $eventKey]);
        if ($existing && $existing['processed']) {
            return 200; // Already handled: idempotent.
        }
        $reference = $gw->verifyWebhook($headers, $payload, $rawBody);
        $hookId = $existing['id'] ?? Database::insert('payment_webhooks', [
            'provider' => $provider,
            'event_key' => $eventKey,
            'transaction_reference' => $reference ?? mb_substr((string) ($payload['cpm_trans_id'] ?? $payload['reference'] ?? ''), 0, 40),
            'payload' => mb_substr($rawBody, 0, 60000),
            'signature_valid' => $reference !== null ? 1 : 0,
            'ip_address' => client_ip(),
            'received_at' => now(),
        ]);
        if ($existing && $reference !== null) {
            Database::update('payment_webhooks', ['signature_valid' => 1, 'transaction_reference' => $reference], 'id = :id', ['id' => $hookId]);
        }
        if ($reference === null) {
            Database::update('payment_webhooks', ['error' => 'invalid signature'], 'id = :id', ['id' => $hookId]);
            Logger::error('webhook rejected: invalid signature', ['provider' => $provider]);
            return 401;
        }
        try {
            self::confirm($reference);
            Database::update('payment_webhooks', ['processed' => 1, 'processed_at' => now(), 'error' => null], 'id = :id', ['id' => $hookId]);
            return 200;
        } catch (\Throwable $e) {
            Database::update('payment_webhooks', ['error' => mb_substr($e->getMessage(), 0, 255)], 'id = :id', ['id' => $hookId]);
            Logger::error('webhook processing failed', ['ref' => $reference, 'error' => $e->getMessage()]);
            return 500;
        }
    }

    /** Server-side verification with the provider, then state update. */
    public static function confirm(string $reference): ?array
    {
        $txn = Database::one('SELECT * FROM transactions WHERE reference = ?', [$reference]);
        if (!$txn) {
            return null;
        }
        if (in_array($txn['status'], ['succeeded', 'refunded'], true)) {
            return $txn;
        }
        $result = GatewayFactory::make($txn['provider'])->verify($reference);
        return self::apply($txn, $result);
    }

    public static function apply(array $txn, PaymentResult $result): array
    {
        return Database::transaction(function () use ($txn, $result) {
            // Lock the row so concurrent webhook + return URL cannot double-apply.
            $txn = Database::one('SELECT * FROM transactions WHERE id = ? FOR UPDATE', [$txn['id']]);
            if (in_array($txn['status'], ['succeeded', 'refunded'], true)) {
                return $txn;
            }
            if ($result->status === PaymentResult::SUCCEEDED && $result->amount !== null && $result->amount < (int) $txn['amount']) {
                $result = new PaymentResult(PaymentResult::FAILED, $result->providerTransactionId, $result->channel, $result->amount, 'AMOUNT_MISMATCH', 'Montant reçu inférieur au montant dû');
            }
            $update = [
                'provider_status' => $result->providerStatus,
                'updated_at' => now(),
            ];
            if ($result->providerTransactionId) {
                $update['provider_transaction_id'] = $result->providerTransactionId;
            }
            $inst = $txn['installment_id'] ? Database::one('SELECT * FROM subscription_installments WHERE id = ? FOR UPDATE', [$txn['installment_id']]) : null;

            switch ($result->status) {
                case PaymentResult::SUCCEEDED:
                    $update += ['status' => 'succeeded', 'verified_at' => now(), 'failure_reason' => null];
                    Database::update('transactions', $update, 'id = :id', ['id' => $txn['id']]);
                    $txn = array_merge($txn, $update);
                    if ($inst && $inst['status'] !== 'paid') {
                        SubscriptionService::onInstallmentPaid($inst, $txn);
                        $inst = Database::one('SELECT * FROM subscription_installments WHERE id = ?', [$inst['id']]);
                    }
                    $invoiceId = InvoiceService::issueForTransaction($txn, $inst);
                    if ($inst && (int) $inst['sequence'] === 1) {
                        self::maybeCreateMandate($txn, $result);
                    }
                    $num = Database::value('SELECT number FROM invoices WHERE id = ?', [$invoiceId]);
                    NotificationService::notify((int) $txn['user_id'], 'billing', 'Paiement confirmé',
                        'Votre paiement de ' . money($txn['amount']) . ' a été confirmé par le prestataire. Reçu n° ' . $num . '.'
                        . ($txn['is_test'] ? ' (Transaction de test, aucun montant réel.)' : ''),
                        '/espace/paiements');
                    Audit::log('payment.succeeded', 'transaction', $txn['id']);
                    break;

                case PaymentResult::FAILED:
                case PaymentResult::CANCELLED:
                    $update += [
                        'status' => $result->status === PaymentResult::FAILED ? 'failed' : 'cancelled',
                        'verified_at' => now(),
                        'failure_reason' => $result->message ? mb_substr($result->message, 0, 255) : null,
                    ];
                    Database::update('transactions', $update, 'id = :id', ['id' => $txn['id']]);
                    $txn = array_merge($txn, $update);
                    if ($inst && $inst['status'] !== 'paid' && $txn['type'] === 'renewal') {
                        BillingScheduler::registerFailure($inst);
                    }
                    if ($result->status === PaymentResult::FAILED) {
                        NotificationService::notify((int) $txn['user_id'], 'billing', 'Paiement non abouti',
                            'Le paiement de ' . money($txn['amount']) . ' n\'a pas pu être confirmé par le prestataire. '
                            . 'Vous pouvez réessayer depuis votre espace avec le moyen de paiement de votre choix.',
                            '/espace/abonnement');
                    }
                    Audit::log('payment.' . $txn['status'], 'transaction', $txn['id']);
                    break;

                default:
                    Database::update('transactions', $update, 'id = :id', ['id' => $txn['id']]);
                    $txn = array_merge($txn, $update);
            }
            return $txn;
        });
    }

    /**
     * Register a mandate after the first payment only when: the participant gave explicit consent,
     * the provider adapter truly supports mandates, and the channel used supports them.
     */
    private static function maybeCreateMandate(array $txn, PaymentResult $result): void
    {
        $sub = Database::one('SELECT * FROM subscriptions WHERE id = ?', [$txn['subscription_id']]);
        if (!$sub || !$sub['auto_renew_consent_at']) {
            return;
        }
        $gw = GatewayFactory::make($txn['provider']);
        if (!$gw instanceof RecurringGateway || !$gw->supportsRecurring((string) $txn['channel'])) {
            NotificationService::notify((int) $txn['user_id'], 'billing', 'Renouvellement par paiement manuel',
                'Le moyen de paiement utilisé ne permet pas le prélèvement automatique chez notre prestataire. '
                . 'Vous recevrez un lien de paiement 7 jours avant chaque échéance trimestrielle.', '/espace/abonnement', false);
            return;
        }
        $pmId = Database::insert('payment_methods', [
            'user_id' => $txn['user_id'],
            'provider' => $gw->name(),
            'channel' => $txn['channel'],
            'label' => $result->maskedLabel ?? 'Moyen de paiement enregistré',
            'provider_token_ref' => $result->tokenRef,
            'supports_recurring' => 1,
            'is_default' => 1,
            'created_at' => now(),
        ]);
        $mandate = [
            'reference' => Numbers::mandate(),
            'user_id' => $txn['user_id'],
            'subscription_id' => $sub['id'],
            'payment_method_id' => $pmId,
            'provider' => $gw->name(),
            'status' => 'pending',
            'max_amount' => $sub['amount'],
            'consent_text' => SubscriptionService::consentText((int) $sub['amount']),
            'consent_at' => $sub['auto_renew_consent_at'],
            'consent_ip' => $sub['auto_renew_consent_ip'] ?? '',
            'created_at' => now(),
        ];
        $mandateId = Database::insert('payment_mandates', $mandate);
        $ref = $gw->createMandate($mandate + ['id' => $mandateId], $txn);
        if ($ref) {
            Database::update('payment_mandates', ['status' => 'active', 'provider_mandate_ref' => $ref, 'activated_at' => now()], 'id = :id', ['id' => $mandateId]);
            Database::update('subscriptions', ['renewal_mode' => 'automatic'], 'id = :id', ['id' => $sub['id']]);
            Audit::log('mandate.activated', 'payment_mandate', $mandateId);
        } else {
            Database::update('payment_mandates', ['status' => 'failed'], 'id = :id', ['id' => $mandateId]);
        }
    }

    /** Merchant-initiated charge of a due installment, only through an active mandate. */
    public static function chargeWithMandate(array $installment, array $mandate): array
    {
        $gw = GatewayFactory::make($mandate['provider']);
        if (!$gw instanceof RecurringGateway) {
            throw new \LogicException('Provider does not support mandates: automatic charge refused.');
        }
        if ((int) $installment['amount'] > (int) $mandate['max_amount']) {
            throw new \LogicException('Amount exceeds the authorised mandate.');
        }
        $pm = $mandate['payment_method_id'] ? Database::one('SELECT channel FROM payment_methods WHERE id = ?', [$mandate['payment_method_id']]) : null;
        $txnId = Database::insert('transactions', [
            'reference' => Numbers::transaction(),
            'user_id' => $mandate['user_id'],
            'subscription_id' => $installment['subscription_id'],
            'installment_id' => $installment['id'],
            'mandate_id' => $mandate['id'],
            'provider' => $gw->name(),
            'channel' => $pm['channel'] ?? null,
            'type' => 'renewal',
            'amount' => (int) $installment['amount'],
            'currency' => 'XOF',
            'status' => 'pending',
            'is_test' => $gw->isTestMode() ? 1 : 0,
            'created_at' => now(),
        ]);
        $txn = Database::one('SELECT * FROM transactions WHERE id = ?', [$txnId]);
        Database::update('subscription_installments', [
            'attempts' => (int) $installment['attempts'] + 1, 'last_attempt_at' => now(),
        ], 'id = :id', ['id' => $installment['id']]);
        $result = $gw->chargeMandate($mandate, $txn);
        return self::apply($txn, $result);
    }
}
