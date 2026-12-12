<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;

/**
 * Attestation of founder status. It states a role within the academy, never a training followed, and is
 * verifiable on the public verification page like a certificate. Issued and revoked by the management only.
 */
final class FounderAttestation
{
    public const QUALITIES = ['Fondateur', 'Fondatrice', 'Cofondateur', 'Cofondatrice'];

    /** @return array{0: array<string,string>, 1: array<string,mixed>} errors, clean data */
    public static function validate(array $in): array
    {
        $clean = fn (string $k) => trim((string) preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? '')));
        $d = [
            'holder_name' => $clean('holder_name'), 'quality' => $clean('quality'), 'founded_on' => $clean('founded_on'),
            'signatory_name' => $clean('signatory_name'), 'signatory_role' => $clean('signatory_role'),
        ];
        $errors = [];
        foreach (['holder_name' => [3, 170, 'Nom du titulaire'], 'signatory_name' => [3, 160, 'Nom du signataire'], 'signatory_role' => [3, 160, 'Fonction du signataire']] as $k => [$min, $max, $label]) {
            if (mb_strlen($d[$k]) < $min || mb_strlen($d[$k]) > $max) {
                $errors[$k] = $label . ' : entre ' . $min . ' et ' . $max . ' caractères.';
            }
        }
        if (!in_array($d['quality'], self::QUALITIES, true)) {
            $errors['quality'] = 'Qualité invalide.';
        }
        if ($d['founded_on'] === '') {
            $d['founded_on'] = null;
        } else {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $d['founded_on']);
            if (!$date || $date->format('Y-m-d') !== $d['founded_on'] || $date > new \DateTimeImmutable('today')) {
                $errors['founded_on'] = 'Date de fondation invalide ou future.';
            }
        }
        return [$errors, $d];
    }

    public static function issue(array $d): int
    {
        $id = Database::insert('founder_attestations', $d + [
            'number' => Numbers::unique('founder_attestations', 'number', fn () => 'PSDA-FOND-' . gmdate('Y') . '-' . Numbers::random(6)),
            'verification_code' => self::code(),
            'issued_by' => Auth::id(), 'status' => 'issued', 'issued_at' => now(),
        ]);
        Audit::log('founder_attestation.issued', 'founder_attestation', $id, ['quality' => $d['quality']]);
        return $id;
    }

    public static function revoke(int $id, string $reason): void
    {
        $n = Database::query('UPDATE founder_attestations SET status = "revoked", revoked_reason = ?, revoked_at = ? WHERE id = ? AND status = "issued"', [$reason, now(), $id])->rowCount();
        if ($n) {
            Audit::log('founder_attestation.revoked', 'founder_attestation', $id, ['reason' => $reason]);
        }
    }

    /** Verification codes are unique across certificates and attestations, which share the verification page. */
    private static function code(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $c = Numbers::random(12);
            if (!Database::value('SELECT 1 FROM certificates WHERE verification_code = ? UNION SELECT 1 FROM founder_attestations WHERE verification_code = ?', [$c, $c])) {
                return $c;
            }
        }
        throw new \RuntimeException('Unable to generate a unique verification code.');
    }
}
