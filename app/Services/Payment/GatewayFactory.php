<?php
declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\Env;

final class GatewayFactory
{
    private static array $instances = [];

    public static function default(): PaymentGateway
    {
        return self::make((string) Env::get('PAYMENT_PROVIDER', 'sandbox'));
    }

    public static function make(string $provider): PaymentGateway
    {
        return self::$instances[$provider] ??= match ($provider) {
            'cinetpay' => new CinetPayGateway(),
            'sandbox' => new SandboxGateway(),
            default => throw new \InvalidArgumentException('Unknown payment provider'),
        };
    }

    public static function swap(string $provider, PaymentGateway $gateway): void
    {
        self::$instances[$provider] = $gateway;
    }
}
