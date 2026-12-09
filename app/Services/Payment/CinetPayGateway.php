<?php
declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Env;
use App\Core\Logger;

/**
 * CinetPay adapter (API v2 Checkout): Orange Money, MTN MoMo, Moov Money, Wave, Visa / Mastercard.
 *
 * Endpoints used:
 *   POST https://api-checkout.cinetpay.com/v2/payment         (initialisation)
 *   POST https://api-checkout.cinetpay.com/v2/payment/check   (server-side verification)
 * Webhook (notify_url) is authenticated with the "x-token" header: HMAC-SHA256 of the
 * concatenated notification fields using the merchant secret key.
 *
 * The public Checkout API does not document merchant-initiated recurring charges,
 * so this adapter deliberately does NOT implement RecurringGateway. Renewals are
 * collected with a payment link sent before each due date. If your CinetPay contract
 * includes a tokenisation/mandate product, implement RecurringGateway in a subclass
 * using the endpoints given in that contract.
 */
class CinetPayGateway implements PaymentGateway
{
    private const BASE = 'https://api-checkout.cinetpay.com/v2';

    private const CHANNEL_MAP = [
        'orange_money' => 'MOBILE_MONEY',
        'mtn_momo' => 'MOBILE_MONEY',
        'moov_money' => 'MOBILE_MONEY',
        'wave' => 'WALLET',
        'card' => 'CREDIT_CARD',
    ];

    public function __construct(
        private ?string $apiKey = null,
        private ?string $siteId = null,
        private ?string $secretKey = null,
    ) {
        $this->apiKey ??= (string) Env::get('CINETPAY_API_KEY', '');
        $this->siteId ??= (string) Env::get('CINETPAY_SITE_ID', '');
        $this->secretKey ??= (string) Env::get('CINETPAY_SECRET_KEY', '');
    }

    public function name(): string
    {
        return 'cinetpay';
    }

    public function isTestMode(): bool
    {
        return false;
    }

    public function channels(): array
    {
        return [
            'orange_money' => 'Orange Money',
            'mtn_momo' => 'MTN Mobile Money',
            'moov_money' => 'Moov Money',
            'wave' => 'Wave',
            'card' => 'Carte Visa ou Mastercard',
        ];
    }

    public function supportsRecurring(string $channel): bool
    {
        return false;
    }

    public function initiate(array $transaction, array $customer, string $channel): array
    {
        $payload = [
            'apikey' => $this->apiKey,
            'site_id' => $this->siteId,
            'transaction_id' => $transaction['reference'],
            'amount' => (int) $transaction['amount'],
            'currency' => $transaction['currency'] ?? 'XOF',
            'description' => 'PSDA frais de formation trimestriels',
            'notify_url' => absolute_url('/webhooks/cinetpay'),
            'return_url' => absolute_url('/paiement/retour/' . $transaction['reference']),
            'channels' => self::CHANNEL_MAP[$channel] ?? 'ALL',
            'lang' => 'fr',
            'customer_id' => (string) $customer['id'],
            'customer_name' => $customer['last_name'],
            'customer_surname' => $customer['first_name'],
            'customer_email' => $customer['email'],
            'customer_phone_number' => $customer['phone'] ?? '',
            'customer_address' => $customer['address'] ?? 'N/A',
            'customer_city' => $customer['city'] ?? 'N/A',
            'customer_country' => $customer['country_code'] ?? 'CI',
            'customer_state' => $customer['country_code'] ?? 'CI',
            'customer_zip_code' => '00000',
            'metadata' => (string) $transaction['id'],
        ];
        $res = $this->post('/payment', $payload);
        if (($res['code'] ?? '') !== '201' || empty($res['data']['payment_url'])) {
            Logger::error('cinetpay init failed', ['code' => $res['code'] ?? null, 'message' => $res['message'] ?? null]);
            throw new \RuntimeException('Le prestataire de paiement est momentanément indisponible. Réessayez plus tard.');
        }
        return [
            'payment_url' => $res['data']['payment_url'],
            'provider_transaction_id' => $res['data']['payment_token'] ?? null,
        ];
    }

    public function verify(string $reference): PaymentResult
    {
        $res = $this->post('/payment/check', [
            'apikey' => $this->apiKey,
            'site_id' => $this->siteId,
            'transaction_id' => $reference,
        ]);
        $data = $res['data'] ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));
        $mapped = match (true) {
            ($res['code'] ?? '') === '00' && $status === 'ACCEPTED' => PaymentResult::SUCCEEDED,
            $status === 'REFUSED' => PaymentResult::FAILED,
            in_array($res['code'] ?? '', ['600', '627'], true) => PaymentResult::FAILED,
            $status === 'CANCELED' || $status === 'CANCELLED' => PaymentResult::CANCELLED,
            default => PaymentResult::PENDING,
        };
        return new PaymentResult(
            $mapped,
            $data['operator_id'] ?? null,
            isset($data['payment_method']) ? strtolower((string) $data['payment_method']) : null,
            isset($data['amount']) ? (int) $data['amount'] : null,
            $status ?: (string) ($res['message'] ?? ''),
            $res['message'] ?? null,
        );
    }

    public function verifyWebhook(array $headers, array $payload, string $rawBody): ?string
    {
        $token = $headers['x-token'] ?? '';
        if ($token === '' || $this->secretKey === '') {
            return null;
        }
        $fields = ['cpm_site_id', 'cpm_trans_id', 'cpm_trans_date', 'cpm_amount', 'cpm_currency', 'signature',
            'payment_method', 'cel_phone_num', 'cpm_phone_prefixe', 'cpm_language', 'cpm_version',
            'cpm_payment_config', 'cpm_page_action', 'cpm_custom', 'cpm_designation', 'cpm_error_message'];
        $data = '';
        foreach ($fields as $f) {
            $data .= (string) ($payload[$f] ?? '');
        }
        $expected = hash_hmac('sha256', $data, $this->secretKey);
        if (!hash_equals($expected, $token)) {
            return null;
        }
        if ((string) ($payload['cpm_site_id'] ?? '') !== $this->siteId) {
            return null;
        }
        return isset($payload['cpm_trans_id']) ? (string) $payload['cpm_trans_id'] : null;
    }

    protected function post(string $path, array $payload): array
    {
        $ch = curl_init(self::BASE . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            Logger::error('cinetpay http error', ['error' => $err]);
            return [];
        }
        return json_decode((string) $body, true) ?: [];
    }
}
