<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use App\Services\Payment\GatewayFactory;
use App\Services\Payment\RecurringGateway;

/**
 * Quarterly subscription lifecycle.
 * One installment = one quarter (3 months) = course price per quarter (360 000 FCFA).
 * The number of installments is the course duration divided by three.
 */
final class SubscriptionService
{
    public const CONSENT_VERSION = '2026-01';

    public static function consentText(int $amount): string
    {
        return sprintf(
            "J'autorise la Presidential Security & Diplomatic Academy à débiter le moyen de paiement que j'aurai validé "
            . "d'un montant de %s tous les trois mois, à chaque échéance de ma formation, jusqu'à son terme. "
            . "Je serai informé(e) au moins 7 jours avant chaque prélèvement et je peux résilier ce renouvellement "
            . "à tout moment depuis mon espace, sans frais, avec effet à la fin du trimestre en cours.",
            money($amount)
        );
    }

    public static function installmentsFor(int $durationMonths): int
    {
        return max(1, (int) ceil($durationMonths / 3));
    }

    public static function create(int $userId, int $enrollmentId, array $course, bool $autoRenewConsent, string $ip): int
    {
        return Database::transaction(function () use ($userId, $enrollmentId, $course, $autoRenewConsent, $ip) {
            $today = gmdate('Y-m-d');
            $subId = Database::insert('subscriptions', [
                'reference' => Numbers::subscription(),
                'user_id' => $userId,
                'enrollment_id' => $enrollmentId,
                'amount' => (int) $course['price_per_quarter'],
                'currency' => $course['currency'],
                'interval_months' => 3,
                'status' => 'pending',
                'renewal_mode' => 'manual',
                'auto_renew_consent_at' => $autoRenewConsent ? now() : null,
                'auto_renew_consent_ip' => $autoRenewConsent ? $ip : null,
                'consent_text_version' => $autoRenewConsent ? self::CONSENT_VERSION : null,
                'next_due_date' => $today,
                'created_at' => now(),
            ]);
            Database::insert('subscription_installments', [
                'subscription_id' => $subId,
                'sequence' => 1,
                'due_date' => $today,
                'period_start' => $today,
                'period_end' => self::periodEnd($today),
                'amount' => (int) $course['price_per_quarter'],
                'status' => 'pending',
                'created_at' => now(),
            ]);
            return $subId;
        });
    }

    public static function periodEnd(string $start): string
    {
        return (new \DateTimeImmutable($start))->modify('+3 months')->modify('-1 day')->format('Y-m-d');
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT s.*, e.course_id, e.status AS enrollment_status, c.title AS course_title, c.duration_months
             FROM subscriptions s JOIN enrollments e ON e.id = s.enrollment_id JOIN courses c ON c.id = e.course_id WHERE s.id = ?',
            [$id]
        );
    }

    /** Called inside the payment transaction once an installment is confirmed paid by the provider. */
    public static function onInstallmentPaid(array $installment, array $txn): void
    {
        $sub = self::find((int) $installment['subscription_id']);
        $seq = (int) $installment['sequence'];
        if ($seq === 1) {
            $start = gmdate('Y-m-d');
        } else {
            $prevEnd = (string) Database::value('SELECT period_end FROM subscription_installments WHERE subscription_id = ? AND sequence = ?', [$sub['id'], $seq - 1]);
            $start = (new \DateTimeImmutable($prevEnd))->modify('+1 day')->format('Y-m-d');
        }
        $end = self::periodEnd($start);
        Database::update('subscription_installments', [
            'status' => 'paid', 'paid_at' => now(), 'period_start' => $start, 'period_end' => $end, 'next_retry_at' => null,
        ], 'id = :id', ['id' => $installment['id']]);

        $total = self::installmentsFor((int) $sub['duration_months']);
        $nextDue = null;
        if ($seq < $total && !$sub['cancel_at_period_end']) {
            $nextDue = (new \DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d');
            Database::query(
                'INSERT IGNORE INTO subscription_installments (subscription_id, sequence, due_date, period_start, period_end, amount, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, "scheduled", ?)',
                [$sub['id'], $seq + 1, $nextDue, $nextDue, self::periodEnd($nextDue), $sub['amount'], now()]
            );
        }
        Database::update('subscriptions', [
            'status' => 'active',
            'current_period_start' => $start,
            'current_period_end' => $end,
            'next_due_date' => $nextDue,
            'updated_at' => now(),
        ], 'id = :id', ['id' => $sub['id']]);

        // Course access requires both: payment up to date and an approved application.
        $approved = Database::value(
            'SELECT 1 FROM enrollments e LEFT JOIN applications a ON a.id = e.application_id WHERE e.id = ? AND (a.id IS NULL OR a.status = "approved")',
            [$sub['enrollment_id']]
        );
        if ($approved) {
            Database::query('UPDATE enrollments SET status = "active", started_at = COALESCE(started_at, ?) WHERE id = ? AND status IN ("awaiting_payment","suspended")', [now(), $sub['enrollment_id']]);
        }
        Database::query('UPDATE applications a JOIN enrollments e ON e.application_id = a.id SET a.status = "under_review", a.updated_at = ? WHERE e.id = ? AND a.status = "payment_pending"', [now(), $sub['enrollment_id']]);
    }

    /** Stop future renewals; access remains until the end of the paid quarter. */
    public static function cancelRenewal(int $subscriptionId, string $reason, ?int $byUserId = null): void
    {
        Database::transaction(function () use ($subscriptionId, $reason) {
            $sub = self::find($subscriptionId);
            if (!$sub || in_array($sub['status'], ['cancelled', 'expired'], true)) {
                return;
            }
            $immediate = $sub['status'] === 'pending';
            Database::update('subscriptions', [
                'cancel_at_period_end' => 1,
                'cancelled_at' => now(),
                'cancel_reason' => mb_substr($reason, 0, 255),
                'renewal_mode' => 'manual',
                'next_due_date' => null,
                'status' => $immediate ? 'cancelled' : $sub['status'],
                'updated_at' => now(),
            ], 'id = :id', ['id' => $subscriptionId]);
            Database::query('UPDATE subscription_installments SET status = "cancelled" WHERE subscription_id = ? AND status IN ("scheduled","pending","failed")', [$subscriptionId]);
            self::revokeMandates($subscriptionId);
            NotificationService::notify((int) $sub['user_id'], 'billing', 'Renouvellement résilié',
                'Le renouvellement trimestriel de votre formation a été résilié. Aucun nouveau prélèvement ne sera effectué.'
                . ($sub['current_period_end'] ? ' Votre accès reste ouvert jusqu\'au ' . fr_date($sub['current_period_end']) . '.' : ''),
                '/espace/abonnement');
        });
        Audit::log('subscription.cancel_renewal', 'subscription', $subscriptionId, ['reason' => $reason]);
    }

    public static function resumeRenewal(int $subscriptionId): bool
    {
        $sub = self::find($subscriptionId);
        if (!$sub || !$sub['cancel_at_period_end'] || !in_array($sub['status'], ['active', 'past_due'], true)) {
            return false;
        }
        Database::transaction(function () use ($sub) {
            $last = Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND status = "paid" ORDER BY sequence DESC LIMIT 1', [$sub['id']]);
            $total = self::installmentsFor((int) $sub['duration_months']);
            $nextDue = null;
            if ($last && (int) $last['sequence'] < $total) {
                $nextDue = (new \DateTimeImmutable($last['period_end']))->modify('+1 day')->format('Y-m-d');
                $existing = Database::value('SELECT id FROM subscription_installments WHERE subscription_id = ? AND sequence = ?', [$sub['id'], $last['sequence'] + 1]);
                if ($existing) {
                    Database::update('subscription_installments', ['status' => 'scheduled', 'attempts' => 0, 'reminder_sent_at' => null], 'id = :id', ['id' => $existing]);
                } else {
                    Database::insert('subscription_installments', [
                        'subscription_id' => $sub['id'], 'sequence' => $last['sequence'] + 1, 'due_date' => $nextDue,
                        'period_start' => $nextDue, 'period_end' => self::periodEnd($nextDue), 'amount' => $sub['amount'],
                        'status' => 'scheduled', 'created_at' => now(),
                    ]);
                }
            }
            Database::update('subscriptions', ['cancel_at_period_end' => 0, 'cancelled_at' => null, 'cancel_reason' => null, 'next_due_date' => $nextDue, 'updated_at' => now()], 'id = :id', ['id' => $sub['id']]);
        });
        Audit::log('subscription.resume_renewal', 'subscription', $subscriptionId);
        return true;
    }

    /** Switch to manual payments (keeps the subscription, removes merchant-initiated charges). */
    public static function disableAutomatic(int $subscriptionId): void
    {
        self::revokeMandates($subscriptionId);
        Database::update('subscriptions', ['renewal_mode' => 'manual', 'updated_at' => now()], 'id = :id', ['id' => $subscriptionId]);
        Audit::log('subscription.disable_automatic', 'subscription', $subscriptionId);
    }

    public static function revokeMandates(int $subscriptionId): void
    {
        $mandates = Database::all('SELECT * FROM payment_mandates WHERE subscription_id = ? AND status IN ("pending","active")', [$subscriptionId]);
        foreach ($mandates as $m) {
            try {
                $gw = GatewayFactory::make($m['provider']);
                if ($gw instanceof RecurringGateway) {
                    $gw->revokeMandate($m);
                }
            } catch (\Throwable) {
                // Revocation is recorded locally in all cases: no charge will be initiated anymore.
            }
            Database::update('payment_mandates', ['status' => 'revoked', 'revoked_at' => now()], 'id = :id', ['id' => $m['id']]);
        }
    }

    public static function activeMandate(int $subscriptionId): ?array
    {
        return Database::one('SELECT * FROM payment_mandates WHERE subscription_id = ? AND status = "active" ORDER BY id DESC LIMIT 1', [$subscriptionId]);
    }
}
