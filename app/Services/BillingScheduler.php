<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Services\Payment\GatewayFactory;

/**
 * Daily billing job (bin/cron.php). Steps:
 *  1. Pre-due notices (7 days before by default) with the amount and the date.
 *  2. Due installments: automatic charge through an active mandate, otherwise a manual payment request.
 *  3. Retry of failed automatic charges (every 3 days, at most 3 attempts), then manual fallback.
 *  4. Grace period: subscription past_due, then suspended (course access paused).
 *  5. End of renewals: cancellation at period end, expiry after the last quarter.
 *  6. Reconciliation of pending transactions with the provider.
 */
final class BillingScheduler
{
    public const MAX_ATTEMPTS = 3;
    public const RETRY_DAYS = 3;

    public static function run(?string $today = null): array
    {
        $today ??= gmdate('Y-m-d');
        $report = ['reminders' => 0, 'charged' => 0, 'manual_requests' => 0, 'failures' => 0, 'suspended' => 0, 'ended' => 0, 'reconciled' => 0];
        $reminderDays = (int) Env::get('BILLING_REMINDER_DAYS', 7);
        $graceDays = (int) Env::get('BILLING_GRACE_DAYS', 10);

        // 1. Pre-due reminders.
        $limit = (new \DateTimeImmutable($today))->modify("+$reminderDays days")->format('Y-m-d');
        $upcoming = Database::all(
            'SELECT i.*, s.user_id, s.renewal_mode, s.id AS sid FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id
             WHERE i.status = "scheduled" AND i.reminder_sent_at IS NULL AND i.due_date <= ? AND s.status IN ("active","past_due") AND s.cancel_at_period_end = 0',
            [$limit]
        );
        foreach ($upcoming as $i) {
            $auto = $i['renewal_mode'] === 'automatic' && SubscriptionService::activeMandate((int) $i['sid']);
            $body = $auto
                ? sprintf("Conformément à votre autorisation, un prélèvement de %s sera effectué le %s pour le trimestre du %s au %s. Vous pouvez résilier le renouvellement depuis votre espace avant cette date.",
                    money($i['amount']), fr_date($i['due_date']), fr_date($i['period_start']), fr_date($i['period_end']))
                : sprintf("Votre prochaine échéance trimestrielle de %s arrive le %s. Vous pouvez la régler dès maintenant depuis votre espace (Orange Money, MTN MoMo, Moov Money, Wave ou carte bancaire).",
                    money($i['amount']), fr_date($i['due_date']));
            NotificationService::notify((int) $i['user_id'], 'billing', 'Échéance trimestrielle à venir', $body, '/espace/abonnement');
            Database::update('subscription_installments', ['reminder_sent_at' => now(), 'status' => 'pending'], 'id = :id', ['id' => $i['id']]);
            $report['reminders']++;
        }

        // 2 & 3. Due installments and retries.
        $due = Database::all(
            'SELECT i.*, s.user_id, s.renewal_mode FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id
             WHERE i.status IN ("scheduled","pending","failed") AND i.due_date <= ? AND i.sequence > 1
               AND s.status IN ("active","past_due") AND s.cancel_at_period_end = 0
               AND (i.next_retry_at IS NULL OR i.next_retry_at <= ?)',
            [$today, $today . ' 23:59:59']
        );
        foreach ($due as $i) {
            $mandate = $i['renewal_mode'] === 'automatic' ? SubscriptionService::activeMandate((int) $i['subscription_id']) : null;
            $pendingTxn = Database::value('SELECT 1 FROM transactions WHERE installment_id = ? AND status IN ("initiated","pending") AND type = "renewal"', [$i['id']]);
            if ($pendingTxn) {
                continue;
            }
            if ($mandate && (int) $i['attempts'] < self::MAX_ATTEMPTS) {
                try {
                    $txn = PaymentService::chargeWithMandate($i, $mandate);
                    $txn['status'] === 'succeeded' ? $report['charged']++ : $report['failures']++;
                } catch (\Throwable $e) {
                    Logger::error('mandate charge error', ['installment' => $i['id'], 'error' => $e->getMessage()]);
                    self::registerFailure(Database::one('SELECT * FROM subscription_installments WHERE id = ?', [$i['id']]));
                    $report['failures']++;
                }
            } elseif ($i['status'] !== 'pending' || $i['due_date'] === $today) {
                Database::update('subscription_installments', ['status' => 'pending', 'next_retry_at' => null], 'id = :id', ['id' => $i['id']]);
                NotificationService::notify((int) $i['user_id'], 'billing', 'Échéance trimestrielle due',
                    sprintf('Votre échéance de %s est due depuis le %s. Merci de la régler depuis votre espace pour conserver l\'accès à vos cours.', money($i['amount']), fr_date($i['due_date'])),
                    '/espace/abonnement');
                $report['manual_requests']++;
            }
        }

        // 4. Grace period handling.
        $overdue = Database::all(
            'SELECT DISTINCT s.id, s.user_id, s.status, s.enrollment_id, MIN(i.due_date) AS oldest FROM subscriptions s
             JOIN subscription_installments i ON i.subscription_id = s.id
             WHERE s.status IN ("active","past_due") AND i.status IN ("pending","failed") AND i.sequence > 1 AND i.due_date < ?
             GROUP BY s.id, s.user_id, s.status, s.enrollment_id',
            [$today]
        );
        foreach ($overdue as $s) {
            $daysLate = (int) ((strtotime($today) - strtotime($s['oldest'])) / 86400);
            if ($daysLate > $graceDays) {
                Database::update('subscriptions', ['status' => 'suspended', 'updated_at' => now()], 'id = :id', ['id' => $s['id']]);
                Database::update('enrollments', ['status' => 'suspended'], 'id = :id', ['id' => $s['enrollment_id']]);
                NotificationService::notify((int) $s['user_id'], 'billing', 'Accès aux cours suspendu',
                    'Votre échéance reste impayée au terme du délai de grâce. L\'accès aux cours est suspendu ; il sera rétabli dès réception du paiement.', '/espace/abonnement');
                $report['suspended']++;
            } elseif ($s['status'] === 'active') {
                Database::update('subscriptions', ['status' => 'past_due', 'updated_at' => now()], 'id = :id', ['id' => $s['id']]);
            }
        }

        // 5. End of paid period for cancelled or completed subscriptions.
        $ending = Database::all(
            'SELECT s.*, c.duration_months FROM subscriptions s JOIN enrollments e ON e.id = s.enrollment_id JOIN courses c ON c.id = e.course_id
             WHERE s.status = "active" AND s.current_period_end < ? AND (s.cancel_at_period_end = 1 OR s.next_due_date IS NULL)',
            [$today]
        );
        foreach ($ending as $s) {
            $status = $s['cancel_at_period_end'] ? 'cancelled' : 'expired';
            Database::update('subscriptions', ['status' => $status, 'updated_at' => now()], 'id = :id', ['id' => $s['id']]);
            $report['ended']++;
        }

        // 6. Reconcile transactions left pending for more than 30 minutes.
        $stale = Database::all('SELECT reference FROM transactions WHERE status IN ("initiated","pending") AND created_at < ? AND created_at > ?', [
            gmdate('Y-m-d H:i:s', time() - 1800), gmdate('Y-m-d H:i:s', time() - 7 * 86400),
        ]);
        foreach ($stale as $t) {
            try {
                PaymentService::confirm($t['reference']);
                $report['reconciled']++;
            } catch (\Throwable $e) {
                Logger::error('reconcile failed', ['ref' => $t['reference'], 'error' => $e->getMessage()]);
            }
        }
        // Abandon checkout sessions older than 7 days.
        Database::query('UPDATE transactions SET status = "cancelled", failure_reason = "Session de paiement expirée", updated_at = ? WHERE status IN ("initiated","pending") AND created_at <= ?', [now(), gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);

        Logger::info('billing run', $report);
        return $report;
    }

    public static function registerFailure(array $installment): void
    {
        $attempts = (int) Database::value('SELECT attempts FROM subscription_installments WHERE id = ?', [$installment['id']]);
        $sub = Database::one('SELECT id, user_id FROM subscriptions WHERE id = ?', [$installment['subscription_id']]);
        if ($attempts >= self::MAX_ATTEMPTS) {
            Database::update('subscription_installments', ['status' => 'pending', 'next_retry_at' => null, 'final_notice_sent_at' => now()], 'id = :id', ['id' => $installment['id']]);
            Database::update('subscriptions', ['status' => 'past_due', 'updated_at' => now()], 'id = :id', ['id' => $sub['id']]);
            NotificationService::notify((int) $sub['user_id'], 'billing', 'Prélèvement refusé : paiement manuel requis',
                'Les tentatives de prélèvement n\'ont pas abouti. Merci de régler l\'échéance de ' . money($installment['amount']) . ' depuis votre espace.', '/espace/abonnement');
            return;
        }
        $retry = gmdate('Y-m-d 08:00:00', strtotime('+' . self::RETRY_DAYS . ' days'));
        Database::update('subscription_installments', ['status' => 'failed', 'next_retry_at' => $retry], 'id = :id', ['id' => $installment['id']]);
        NotificationService::notify((int) $sub['user_id'], 'billing', 'Prélèvement refusé',
            'Le prélèvement de ' . money($installment['amount']) . ' a été refusé. Une nouvelle tentative aura lieu le ' . fr_date($retry) . '. Vous pouvez aussi régler manuellement depuis votre espace.',
            '/espace/abonnement');
    }

    /** Data retention policy (see docs/SECURITE.md). */
    public static function purge(): array
    {
        $loginDays = (int) Env::get('RETENTION_LOGIN_ATTEMPTS_DAYS', 90);
        $hookDays = (int) Env::get('RETENTION_WEBHOOKS_DAYS', 365);
        $auditDays = (int) Env::get('RETENTION_AUDIT_DAYS', 1825);
        $appDays = (int) Env::get('RETENTION_REJECTED_APPLICATIONS_DAYS', 365);
        $out = [];
        $out['login_attempts'] = Database::query('DELETE FROM login_attempts WHERE attempted_at < ?', [gmdate('Y-m-d H:i:s', strtotime("-$loginDays days"))])->rowCount();
        $out['password_resets'] = Database::query('DELETE FROM password_resets WHERE expires_at < ?', [now()])->rowCount();
        $out['webhooks'] = Database::query('DELETE FROM payment_webhooks WHERE received_at < ?', [gmdate('Y-m-d H:i:s', strtotime("-$hookDays days"))])->rowCount();
        $out['audit_logs'] = Database::query('DELETE FROM audit_logs WHERE created_at < ?', [gmdate('Y-m-d H:i:s', strtotime("-$auditDays days"))])->rowCount();
        // Supporting documents of rejected applications are deleted after the retention period.
        $docs = Database::all('SELECT d.id, d.path FROM application_documents d JOIN applications a ON a.id = d.application_id WHERE a.status IN ("rejected","cancelled") AND a.updated_at < ?', [gmdate('Y-m-d H:i:s', strtotime("-$appDays days"))]);
        foreach ($docs as $d) {
            $abs = \App\Core\Upload::absolute($d['path']);
            if ($abs) {
                @unlink($abs);
            }
            Database::query('DELETE FROM application_documents WHERE id = ?', [$d['id']]);
        }
        $out['documents'] = count($docs);
        return $out;
    }
}
