<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Logger;
use App\Services\PaymentService;

final class PaymentController extends Controller
{
    /** Browser return from the provider. The status shown always comes from a server-side check. */
    public function return(string $reference): void
    {
        $txn = Database::one('SELECT * FROM transactions WHERE reference = ?', [$reference]);
        $this->notFoundUnless($txn);
        try {
            $txn = PaymentService::confirm($reference) ?? $txn;
        } catch (\Throwable $e) {
            Logger::error('return verify failed', ['ref' => $reference, 'error' => $e->getMessage()]);
        }
        $owner = Auth::check() && (int) $txn['user_id'] === Auth::id();
        $this->view('public/payment-result', ['txn' => $txn, 'owner' => $owner, 'pageTitle' => 'Résultat du paiement']);
    }

    public function webhook(string $provider): void
    {
        $raw = (string) file_get_contents('php://input');
        $payload = $_POST ?: (json_decode($raw, true) ?: []);
        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $headers[str_replace('_', '-', strtolower(substr($k, 5)))] = $v;
            }
        }
        $status = PaymentService::handleWebhook($provider, $headers, $payload, $raw);
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['received' => $status === 200]);
    }

    /** Test payment page: only with the sandbox gateway, never in production. */
    public function sandbox(string $reference): void
    {
        $txn = $this->sandboxTxn($reference);
        $this->view('public/sandbox', ['txn' => $txn, 'pageTitle' => 'Paiement de test']);
    }

    public function sandboxDecide(string $reference): void
    {
        $txn = $this->sandboxTxn($reference);
        $decision = (string) input('decision', '');
        $status = match ($decision) {
            'approve' => 'SANDBOX_APPROVED',
            'decline' => 'SANDBOX_DECLINED',
            default => 'SANDBOX_CANCELLED',
        };
        if (in_array($txn['status'], ['initiated', 'pending'], true)) {
            Database::update('transactions', ['provider_status' => $status, 'updated_at' => now()], 'id = :id', ['id' => $txn['id']]);
            // Emulates the provider: a signed server-to-server notification, processed by the same webhook code.
            $raw = json_encode(['reference' => $reference, 'event' => 'payment.updated']);
            PaymentService::handleWebhook('sandbox', ['x-sandbox-signature' => hash_hmac('sha256', $raw, (string) Env::get('SANDBOX_WEBHOOK_SECRET', 'sandbox-dev-secret'))], json_decode($raw, true), $raw);
        }
        $this->redirect('/paiement/retour/' . $reference);
    }

    private function sandboxTxn(string $reference): array
    {
        if (Env::get('APP_ENV') === 'production') {
            throw new HttpException(404);
        }
        $txn = Database::one('SELECT * FROM transactions WHERE reference = ? AND provider = "sandbox"', [$reference]);
        if (!$txn || (int) $txn['user_id'] !== Auth::id()) {
            throw new HttpException(404);
        }
        return $txn;
    }
}
