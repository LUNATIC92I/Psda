<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Response;
use App\Services\Payment\GatewayFactory;
use App\Services\Payment\RecurringGateway;
use App\Services\PaymentService;
use App\Services\SubscriptionService;

final class BillingController extends Controller
{
    public function payments(): void
    {
        $uid = (int) Auth::id();
        $transactions = Database::all('SELECT t.*, i.sequence, inv.number AS invoice_number FROM transactions t LEFT JOIN subscription_installments i ON i.id = t.installment_id LEFT JOIN invoices inv ON inv.transaction_id = t.id WHERE t.user_id = ? ORDER BY t.id DESC', [$uid]);
        $invoices = Database::all('SELECT * FROM invoices WHERE user_id = ? ORDER BY id DESC', [$uid]);
        $paid = (int) Database::value('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND status = "succeeded"', [$uid]);
        $this->view('student/payments', compact('transactions', 'invoices', 'paid') + ['pageTitle' => 'Paiements et factures'], 'dashboard');
    }

    /** Invoice / receipt. Visible to its owner and to staff with billing.view. */
    public function invoice(string $number): void
    {
        $inv = Database::one(
            'SELECT inv.*, u.first_name, u.last_name, u.email, u.phone, sp.student_number, sp.address, sp.country_of_residence, t.reference AS txn_reference, t.channel, t.provider, t.verified_at, s.reference AS sub_reference
             FROM invoices inv JOIN users u ON u.id = inv.user_id LEFT JOIN student_profiles sp ON sp.user_id = u.id LEFT JOIN transactions t ON t.id = inv.transaction_id LEFT JOIN subscriptions s ON s.id = inv.subscription_id WHERE inv.number = ?',
            [$number]
        );
        if (!$inv || ((int) $inv['user_id'] !== Auth::id() && !Auth::can('billing.view'))) {
            throw new HttpException(404);
        }
        $this->view('documents/invoice', ['inv' => $inv, 'pageTitle' => 'Facture ' . $inv['number']], 'document');
    }

    public function subscription(): void
    {
        $uid = (int) Auth::id();
        $sub = Database::one('SELECT s.*, c.title AS course_title, c.duration_months FROM subscriptions s JOIN enrollments e ON e.id = s.enrollment_id JOIN courses c ON c.id = e.course_id WHERE s.user_id = ? ORDER BY s.id DESC LIMIT 1', [$uid]);
        $installments = $sub ? Database::all('SELECT * FROM subscription_installments WHERE subscription_id = ? ORDER BY sequence', [$sub['id']]) : [];
        $mandate = $sub ? Database::one('SELECT md.*, pm.label AS method_label FROM payment_mandates md LEFT JOIN payment_methods pm ON pm.id = md.payment_method_id WHERE md.subscription_id = ? ORDER BY md.id DESC LIMIT 1', [$sub['id']]) : null;
        $gw = GatewayFactory::default();
        $channels = [];
        foreach ($gw->channels() as $code => $label) {
            $channels[$code] = $label;
        }
        $this->view('student/subscription', [
            'sub' => $sub, 'installments' => $installments, 'mandate' => $mandate, 'channels' => $channels,
            'testMode' => $gw->isTestMode(), 'total' => $sub ? SubscriptionService::installmentsFor((int) $sub['duration_months']) : 0,
            'recurringAvailable' => $gw instanceof RecurringGateway, 'pageTitle' => 'Gestion de l\'abonnement',
        ], 'dashboard');
    }

    public function payInstallment(string $id): void
    {
        try {
            $url = PaymentService::startInstallmentPayment($this->int($id), (int) Auth::id(), (string) input('channel', ''));
        } catch (\Throwable $e) {
            $this->redirect('/espace/abonnement', $e->getMessage(), 'error');
        }
        Response::redirect($url);
    }

    private function mySubscription(): array
    {
        $sub = Database::one('SELECT * FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1', [Auth::id()]);
        $this->notFoundUnless($sub);
        return $sub;
    }

    public function cancel(): void
    {
        $sub = $this->mySubscription();
        if (!in_array($_POST['confirm'] ?? '', ['1', 'on'], true)) {
            $this->redirect('/espace/abonnement', 'Veuillez confirmer la résiliation.', 'error');
        }
        SubscriptionService::cancelRenewal((int) $sub['id'], mb_substr((string) input('reason', 'Résiliation par le participant'), 0, 255) ?: 'Résiliation par le participant');
        $this->redirect('/espace/abonnement', 'Le renouvellement est résilié. Aucun nouveau prélèvement ne sera effectué.');
    }

    public function resume(): void
    {
        $sub = $this->mySubscription();
        $ok = SubscriptionService::resumeRenewal((int) $sub['id']);
        $this->redirect('/espace/abonnement', $ok ? 'Le renouvellement trimestriel est réactivé, en paiement manuel. Vous serez prévenu avant chaque échéance.' : 'Le renouvellement ne peut pas être réactivé.', $ok ? 'success' : 'error');
    }

    public function disableAuto(): void
    {
        $sub = $this->mySubscription();
        SubscriptionService::disableAutomatic((int) $sub['id']);
        $this->redirect('/espace/abonnement', 'Le prélèvement automatique est désactivé. Vous réglerez chaque échéance en ligne.');
    }
}
