<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Services\NotificationService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;

final class BillingController extends Controller
{
    public function subscriptions(): void
    {
        $status = (string) ($_GET['statut'] ?? '');
        $params = [];
        $where = '1=1';
        if ($status !== '') {
            $where = 's.status = ?';
            $params[] = $status;
        }
        $rows = Database::all("SELECT s.*, u.first_name, u.last_name, u.email, c.title AS course, (SELECT COUNT(*) FROM subscription_installments i WHERE i.subscription_id = s.id AND i.status = 'paid') AS paid_count, (SELECT COUNT(*) FROM subscription_installments i WHERE i.subscription_id = s.id) AS total_count, (SELECT pm.status FROM payment_mandates pm WHERE pm.subscription_id = s.id ORDER BY pm.id DESC LIMIT 1) AS mandate_status FROM subscriptions s JOIN users u ON u.id = s.user_id JOIN enrollments e ON e.id = s.enrollment_id JOIN courses c ON c.id = e.course_id WHERE $where ORDER BY s.id DESC LIMIT 500", $params);
        $counts = array_column(Database::all('SELECT status, COUNT(*) n FROM subscriptions GROUP BY status'), 'n', 'status');
        $this->view('admin/subscriptions', compact('rows', 'status', 'counts') + ['pageTitle' => 'Abonnements'], 'dashboard');
    }

    public function cancel(string $id): void
    {
        $sid = $this->int($id);
        $this->notFoundUnless(SubscriptionService::find($sid));
        $reason = trim((string) input('reason', ''));
        if (mb_strlen($reason) < 5) {
            $this->redirect('/admin/abonnements', 'Indiquez le motif de la résiliation.', 'error');
        }
        SubscriptionService::cancelRenewal($sid, $reason, (int) Auth::id());
        $this->redirect('/admin/abonnements', 'Renouvellement résilié. Aucune nouvelle échéance ne sera réclamée.');
    }

    public function installments(): void
    {
        $filter = (string) ($_GET['vue'] ?? 'a-venir');
        $today = gmdate('Y-m-d');
        [$where, $params] = match ($filter) {
            'retard' => ['i.status IN ("scheduled","pending","failed") AND i.due_date < ?', [$today]],
            'echecs' => ['i.status = "failed"', []],
            'reglees' => ['i.status = "paid"', []],
            default => ['i.status IN ("scheduled","pending") AND i.due_date >= ?', [$today]],
        };
        $rows = Database::all("SELECT i.*, s.reference AS sub_ref, s.renewal_mode, s.status AS sub_status, u.id AS user_id, u.first_name, u.last_name, u.email FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id JOIN users u ON u.id = s.user_id WHERE $where AND s.status NOT IN ('cancelled','expired') ORDER BY i.due_date " . ($filter === 'reglees' ? 'DESC' : 'ASC') . ' LIMIT 500', $params);
        $this->view('admin/installments', compact('rows', 'filter') + ['pageTitle' => 'Échéances'], 'dashboard');
    }

    public function remind(string $id): void
    {
        $i = Database::one('SELECT i.*, s.user_id FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id WHERE i.id = ?', [$this->int($id)]);
        $this->notFoundUnless($i);
        if ($i['status'] === 'paid' || $i['status'] === 'cancelled') {
            $this->redirect('/admin/echeances', 'Cette échéance n\'appelle aucune relance.', 'error');
        }
        NotificationService::notify((int) $i['user_id'], 'billing', 'Rappel : échéance trimestrielle',
            sprintf('Votre échéance n° %d de %s (trimestre du %s au %s) était attendue le %s. Vous pouvez la régler depuis votre espace, rubrique Abonnement.', $i['sequence'], money($i['amount']), fr_date($i['period_start']), fr_date($i['period_end']), fr_date($i['due_date'])),
            '/espace/abonnement');
        Audit::log('installment.reminded', 'installment', $i['id']);
        $this->redirect('/admin/echeances?vue=' . rawurlencode((string) input('vue', 'retard')), 'Relance envoyée au participant.');
    }

    public function transactions(): void
    {
        $status = (string) ($_GET['statut'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));
        $includeTest = isset($_GET['tests']);
        $where = [$includeTest ? '1=1' : 't.is_test = 0'];
        $params = [];
        if ($status !== '') {
            $where[] = 't.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(t.reference LIKE ? OR t.provider_transaction_id LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $rows = Database::all('SELECT t.*, u.first_name, u.last_name, u.email, (SELECT COUNT(*) FROM refunds r WHERE r.transaction_id = t.id) AS refund_count FROM transactions t JOIN users u ON u.id = t.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY t.id DESC LIMIT 500', $params);
        $testCount = (int) Database::value('SELECT COUNT(*) FROM transactions WHERE is_test = 1');
        $this->view('admin/transactions', compact('rows', 'status', 'q', 'includeTest', 'testCount') + ['pageTitle' => 'Transactions'], 'dashboard');
    }

    public function verify(string $id): void
    {
        $t = Database::one('SELECT * FROM transactions WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        try {
            $after = PaymentService::confirm($t['reference']);
        } catch (\Throwable $e) {
            $this->redirect('/admin/transactions', 'Vérification impossible : ' . $e->getMessage(), 'error');
        }
        Audit::log('transaction.verified', 'transaction', $t['id'], ['status' => $after['status'] ?? null]);
        $this->redirect('/admin/transactions?q=' . rawurlencode($t['reference']), 'Statut confirmé auprès du prestataire : ' . status_label((string) ($after['status'] ?? 'inconnu')) . '.');
    }

    public function requestRefund(string $id): void
    {
        $t = Database::one('SELECT * FROM transactions WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        $reason = trim((string) input('reason', ''));
        $amount = (int) input('amount', $t['amount']);
        $already = (int) Database::value('SELECT COALESCE(SUM(amount),0) FROM refunds WHERE transaction_id = ? AND status <> "rejected"', [$t['id']]);
        if ($t['status'] !== 'succeeded') {
            $this->redirect('/admin/transactions', 'Seule une transaction réussie peut être remboursée.', 'error');
        }
        if ($amount < 1 || $amount + $already > (int) $t['amount'] || mb_strlen($reason) < 5) {
            $this->redirect('/admin/transactions', 'Montant ou motif invalide (le total remboursé ne peut dépasser le montant encaissé).', 'error');
        }
        $rid = Database::insert('refunds', ['transaction_id' => $t['id'], 'amount' => $amount, 'reason' => mb_substr($reason, 0, 255), 'status' => 'requested', 'requested_by' => Auth::id(), 'created_at' => now()]);
        Audit::log('refund.requested', 'refund', $rid, ['amount' => $amount]);
        $this->redirect('/admin/remboursements', 'Demande de remboursement enregistrée. Elle doit être traitée par la comptabilité.');
    }

    public function refunds(): void
    {
        $rows = Database::all('SELECT r.*, t.reference, t.provider, t.channel, t.is_test, u.first_name, u.last_name, CONCAT(a.first_name, " ", a.last_name) AS requester, CONCAT(p.first_name, " ", p.last_name) AS processor FROM refunds r JOIN transactions t ON t.id = r.transaction_id JOIN users u ON u.id = t.user_id LEFT JOIN users a ON a.id = r.requested_by LEFT JOIN users p ON p.id = r.processed_by ORDER BY r.status = "requested" DESC, r.id DESC LIMIT 300');
        $this->view('admin/refunds', ['rows' => $rows, 'pageTitle' => 'Remboursements'], 'dashboard');
    }

    /**
     * Records the outcome of a refund executed in the payment provider's back office.
     * The platform does not push refunds through an API it cannot verify.
     */
    public function processRefund(string $id): void
    {
        $r = Database::one('SELECT r.*, t.user_id, t.amount AS txn_amount, t.id AS txn_id FROM refunds r JOIN transactions t ON t.id = r.transaction_id WHERE r.id = ?', [$this->int($id)]);
        $this->notFoundUnless($r);
        if ($r['status'] !== 'requested') {
            $this->redirect('/admin/remboursements', 'Ce remboursement a déjà été traité.', 'error');
        }
        $decision = input('decision') === 'processed' ? 'processed' : 'rejected';
        $ref = trim((string) input('provider_reference', ''));
        if ($decision === 'processed' && mb_strlen($ref) < 4) {
            $this->redirect('/admin/remboursements', 'Saisissez la référence du remboursement fournie par le prestataire.', 'error');
        }
        Database::transaction(function () use ($r, $decision, $ref) {
            Database::update('refunds', ['status' => $decision, 'provider_reference' => $ref ?: null, 'processed_by' => Auth::id(), 'processed_at' => now()], 'id = :id', ['id' => $r['id']]);
            if ($decision === 'processed') {
                $total = (int) Database::value('SELECT COALESCE(SUM(amount),0) FROM refunds WHERE transaction_id = ? AND status = "processed"', [$r['txn_id']]);
                if ($total >= (int) $r['txn_amount']) {
                    Database::update('transactions', ['status' => 'refunded', 'updated_at' => now()], 'id = :id', ['id' => $r['txn_id']]);
                    Database::update('invoices', ['status' => 'refunded'], 'transaction_id = :t', ['t' => $r['txn_id']]);
                }
            }
        });
        if ($decision === 'processed') {
            NotificationService::notify((int) $r['user_id'], 'billing', 'Remboursement effectué', 'Un remboursement de ' . money($r['amount']) . ' a été émis (référence ' . $ref . '). Le délai de réception dépend de votre opérateur ou de votre banque.', '/espace/paiements');
        }
        Audit::log('refund.' . $decision, 'refund', $r['id'], ['provider_reference' => $ref]);
        $this->redirect('/admin/remboursements', $decision === 'processed' ? 'Remboursement enregistré.' : 'Demande de remboursement rejetée.');
    }

    public function webhooks(): void
    {
        $rows = Database::all('SELECT id, provider, transaction_reference, signature_valid, processed, error, ip_address, received_at, processed_at, LEFT(payload, 400) AS excerpt FROM payment_webhooks ORDER BY id DESC LIMIT 300');
        $this->view('admin/webhooks', ['rows' => $rows, 'pageTitle' => 'Webhooks de paiement'], 'dashboard');
    }
}
