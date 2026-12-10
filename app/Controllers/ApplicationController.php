<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Services\ApplicationService;
use App\Services\Payment\GatewayFactory;
use App\Services\PaymentService;
use App\Services\SubscriptionService;

final class ApplicationController extends Controller
{
    public function form(): void
    {
        if (Auth::check() && Auth::user()['role_slug'] === 'student') {
            $app = Database::one('SELECT number, status FROM applications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [Auth::id()]);
            if ($app && $app['status'] === 'payment_pending') {
                $this->redirect('/inscription/paiement/' . $app['number'], 'Votre candidature est enregistrée : il reste à effectuer le premier règlement.', 'info');
            }
            $this->redirect('/espace', 'Vous disposez déjà d\'un dossier de candidature.', 'info');
        }
        $courses = Database::all('SELECT c.id, c.title, c.summary, c.duration_months, c.price_per_quarter, c.is_demo FROM courses c WHERE c.status = "published"' . demo_filter('c') . ' ORDER BY c.position');
        // Prefill from the short form of the home page (GET).
        foreach (['last_name', 'first_name', 'email'] as $k) {
            if (isset($_GET[$k]) && !isset($GLOBALS['_old'][$k])) {
                $GLOBALS['_old'][$k] = mb_substr((string) $_GET[$k], 0, 190);
            }
        }
        $selected = (int) ($GLOBALS['_old']['course_id'] ?? $_GET['course'] ?? ($courses[0]['id'] ?? 0));
        $this->view('public/apply', [
            'courses' => $courses, 'selected' => $selected, 'pageTitle' => 'Candidature',
            'levels' => ApplicationService::EDUCATION_LEVELS, 'documents' => ApplicationService::DOCUMENTS,
            'consent' => SubscriptionService::consentText(360000),
        ]);
    }

    public function submit(): void
    {
        $res = ApplicationService::submit($_POST, $_FILES, client_ip());
        if (!$res['ok']) {
            $this->back($res['errors'], 'Votre dossier comporte des erreurs. Merci de les corriger.', '/inscription');
        }
        Auth::login((int) $res['application']['user_id']);
        $this->redirect('/inscription/paiement/' . $res['application']['number'], 'Candidature ' . $res['application']['number'] . ' enregistrée. Un e-mail de confirmation vous a été envoyé.');
    }

    private function load(string $number): array
    {
        $app = Database::one(
            'SELECT a.*, c.title AS course_title, c.duration_months, c.price_per_quarter, s.id AS subscription_id, s.renewal_mode, s.auto_renew_consent_at, s.status AS sub_status
             FROM applications a JOIN courses c ON c.id = a.course_id JOIN enrollments e ON e.application_id = a.id JOIN subscriptions s ON s.enrollment_id = e.id
             WHERE a.number = ? ORDER BY s.id DESC LIMIT 1',
            [$number]
        );
        if (!$app || (int) $app['user_id'] !== Auth::id()) {
            throw new HttpException(404);
        }
        return $app;
    }

    public function payment(string $number): void
    {
        $app = $this->load($number);
        $inst = Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND sequence = 1', [$app['subscription_id']]);
        if (!$inst || $inst['status'] === 'paid') {
            $this->redirect('/espace', 'Le premier règlement est déjà enregistré.', 'info');
        }
        $gw = GatewayFactory::default();
        $quarters = SubscriptionService::installmentsFor((int) $app['duration_months']);
        $schedule = [];
        $d = new \DateTimeImmutable('today');
        for ($i = 0; $i < $quarters; $i++) {
            $schedule[] = ['label' => $i === 0 ? 'Aujourd\'hui, à l\'inscription' : 'Après ' . ($i * 3) . ' mois', 'date' => $d->modify('+' . ($i * 3) . ' months')->format('Y-m-d'), 'amount' => (int) $app['price_per_quarter']];
        }
        $channels = [];
        foreach ($gw->channels() as $code => $label) {
            $channels[$code] = ['label' => $label, 'recurring' => $gw instanceof \App\Services\Payment\RecurringGateway && $gw->supportsRecurring($code)];
        }
        $this->view('public/payment', [
            'app' => $app, 'inst' => $inst, 'schedule' => $schedule, 'quarters' => $quarters, 'channels' => $channels,
            'testMode' => $gw->isTestMode(), 'pageTitle' => 'Premier règlement',
            'pending' => Database::all('SELECT * FROM transactions WHERE installment_id = ? ORDER BY id DESC LIMIT 5', [$inst['id']]),
        ]);
    }

    public function pay(string $number): void
    {
        $app = $this->load($number);
        $inst = Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND sequence = 1', [$app['subscription_id']]);
        $channel = (string) input('channel', '');
        if (!in_array($_POST['confirm_amount'] ?? '', ['1', 'on'], true)) {
            $this->back(['confirm_amount' => 'Veuillez confirmer le montant à régler.'], 'Veuillez confirmer le montant à régler.');
        }
        try {
            $url = PaymentService::startInstallmentPayment((int) $inst['id'], (int) Auth::id(), $channel);
        } catch (\Throwable $e) {
            $this->back([], $e->getMessage() ?: 'Le paiement n\'a pas pu être initié.');
        }
        Response::redirect($url);
    }
}
