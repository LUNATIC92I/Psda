<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Unique human-readable identifiers. */
final class Numbers
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function random(int $len): string
    {
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        return $out;
    }

    /** Generate a unique code for table.column. */
    public static function unique(string $table, string $column, callable $make): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = $make();
            if (!Database::value("SELECT 1 FROM `$table` WHERE `$column` = ?", [$candidate])) {
                return $candidate;
            }
        }
        throw new \RuntimeException('Unable to allocate a unique number');
    }

    public static function application(): string
    {
        return self::unique('applications', 'number', fn () => 'CAND-' . gmdate('y') . '-' . self::random(6));
    }

    public static function student(): string
    {
        return self::unique('student_profiles', 'student_number', fn () => 'PSDA-' . gmdate('y') . self::random(5));
    }

    public static function transaction(): string
    {
        return self::unique('transactions', 'reference', fn () => 'TX' . gmdate('ymd') . self::random(8));
    }

    public static function subscription(): string
    {
        return self::unique('subscriptions', 'reference', fn () => 'ABN-' . self::random(8));
    }

    public static function mandate(): string
    {
        return self::unique('payment_mandates', 'reference', fn () => 'MDT-' . self::random(10));
    }

    /** Sequential invoice numbers per year (legal requirement for invoices). */
    public static function invoice(): string
    {
        $year = gmdate('Y');
        $last = Database::value('SELECT number FROM invoices WHERE number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE', ["FAC-$year-%"]);
        $next = $last ? ((int) substr((string) $last, -6)) + 1 : 1;
        return sprintf('FAC-%s-%06d', $year, $next);
    }

    public static function certificate(): string
    {
        return self::unique('certificates', 'number', fn () => 'PSDA-CERT-' . gmdate('Y') . '-' . self::random(6));
    }

    public static function verificationCode(): string
    {
        return self::unique('certificates', 'verification_code', fn () => self::random(12));
    }
}
