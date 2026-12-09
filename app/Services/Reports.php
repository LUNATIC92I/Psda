<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Financial and enrolment statistics. Test transactions (sandbox) are excluded unless explicitly requested.
 */
final class Reports
{
    private static function testClause(bool $includeTest, string $alias = 't'): string
    {
        return $includeTest ? '' : " AND $alias.is_test = 0";
    }

    public static function kpis(bool $includeTest = false): array
    {
        $tc = self::testClause($includeTest);
        return [
            'students' => (int) Database::value('SELECT COUNT(*) FROM enrollments WHERE status IN ("active","completed")'),
            'applications_review' => (int) Database::value('SELECT COUNT(*) FROM applications WHERE status = "under_review"'),
            'applications_total' => (int) Database::value('SELECT COUNT(*) FROM applications'),
            'revenue_month' => (int) Database::value("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.status = 'succeeded' AND t.verified_at >= ? $tc", [gmdate('Y-m-01 00:00:00')]),
            'revenue_total' => (int) Database::value("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.status = 'succeeded' $tc"),
            'active_subs' => (int) Database::value('SELECT COUNT(*) FROM subscriptions WHERE status = "active"'),
            'past_due' => (int) Database::value('SELECT COUNT(*) FROM subscriptions WHERE status IN ("past_due","suspended")'),
            'failed_30' => (int) Database::value("SELECT COUNT(*) FROM transactions t WHERE t.status = 'failed' AND t.created_at >= ? $tc", [gmdate('Y-m-d H:i:s', strtotime('-30 days'))]),
            'certificates' => (int) Database::value('SELECT COUNT(*) FROM certificates WHERE status = "issued"'),
            'automatic' => (int) Database::value('SELECT COUNT(*) FROM subscriptions WHERE renewal_mode = "automatic" AND status IN ("active","past_due")'),
            'test_transactions' => (int) Database::value('SELECT COUNT(*) FROM transactions WHERE is_test = 1'),
            'refunds_pending' => (int) Database::value('SELECT COUNT(*) FROM refunds WHERE status = "requested"'),
        ];
    }

    public static function monthlyRevenue(int $months, bool $includeTest = false): array
    {
        $tc = self::testClause($includeTest);
        $start = (new \DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');
        $rows = Database::all("SELECT DATE_FORMAT(t.verified_at, '%Y-%m') AS m, SUM(t.amount) AS total, COUNT(*) AS n FROM transactions t WHERE t.status = 'succeeded' AND t.verified_at >= ? $tc GROUP BY m", [$start->format('Y-m-d 00:00:00')]);
        $map = array_column($rows, 'total', 'm');
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->modify("+$i months");
            $out[] = ['label' => self::monthLabel($m), 'value' => (int) ($map[$m->format('Y-m')] ?? 0)];
        }
        return $out;
    }

    public static function monthlyApplications(int $months): array
    {
        $start = (new \DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');
        $rows = Database::all("SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS n FROM applications WHERE created_at >= ? GROUP BY m", [$start->format('Y-m-d 00:00:00')]);
        $map = array_column($rows, 'n', 'm');
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $m = $start->modify("+$i months");
            $out[] = ['label' => self::monthLabel($m), 'value' => (int) ($map[$m->format('Y-m')] ?? 0)];
        }
        return $out;
    }

    public static function enrollmentsByCourse(): array
    {
        return Database::all('SELECT c.title AS label, COUNT(e.id) AS value FROM courses c LEFT JOIN enrollments e ON e.course_id = c.id AND e.status IN ("active","completed","awaiting_payment") GROUP BY c.id, c.title ORDER BY c.position');
    }

    public static function monthLabel(\DateTimeImmutable $d): string
    {
        $m = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        return $m[(int) $d->format('n') - 1] . ' ' . $d->format('y');
    }

    /** @return array{0:string,1:string,2:string} */
    public static function range(string $period, string $ref): array
    {
        $d = new \DateTimeImmutable($ref . '-01');
        if ($period === 'trimestriel') {
            $q = intdiv((int) $d->format('n') - 1, 3);
            $from = $d->setDate((int) $d->format('Y'), $q * 3 + 1, 1);
            $to = $from->modify('+3 months')->modify('-1 day');
            return [$from->format('Y-m-d'), $to->format('Y-m-d'), 'Trimestre ' . ($q + 1) . ' ' . $d->format('Y')];
        }
        $months = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        return [$d->format('Y-m-01'), $d->format('Y-m-t'), $months[(int) $d->format('n') - 1] . ' ' . $d->format('Y')];
    }

    public static function period(string $from, string $to, bool $includeTest = false): array
    {
        $tc = self::testClause($includeTest);
        $p = [$from . ' 00:00:00', $to . ' 23:59:59'];
        return [
            'collected' => (int) Database::value("SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.status = 'succeeded' AND t.verified_at BETWEEN ? AND ? $tc", $p),
            'collected_count' => (int) Database::value("SELECT COUNT(*) FROM transactions t WHERE t.status = 'succeeded' AND t.verified_at BETWEEN ? AND ? $tc", $p),
            'failed' => (int) Database::value("SELECT COUNT(*) FROM transactions t WHERE t.status = 'failed' AND t.created_at BETWEEN ? AND ? $tc", $p),
            'refunded' => (int) Database::value('SELECT COALESCE(SUM(amount),0) FROM refunds WHERE status = "processed" AND processed_at BETWEEN ? AND ?', $p),
            'by_channel' => Database::all("SELECT COALESCE(t.channel,'autre') AS channel, COUNT(*) AS n, SUM(t.amount) AS total FROM transactions t WHERE t.status = 'succeeded' AND t.verified_at BETWEEN ? AND ? $tc GROUP BY t.channel ORDER BY total DESC", $p),
            'by_type' => Database::all("SELECT t.type, COUNT(*) AS n, SUM(t.amount) AS total FROM transactions t WHERE t.status = 'succeeded' AND t.verified_at BETWEEN ? AND ? $tc GROUP BY t.type", $p),
            'applications' => (int) Database::value('SELECT COUNT(*) FROM applications WHERE created_at BETWEEN ? AND ?', $p),
            'approved' => (int) Database::value('SELECT COUNT(*) FROM applications WHERE status = "approved" AND reviewed_at BETWEEN ? AND ?', $p),
            'rejected' => (int) Database::value('SELECT COUNT(*) FROM applications WHERE status = "rejected" AND reviewed_at BETWEEN ? AND ?', $p),
            'certificates' => (int) Database::value('SELECT COUNT(*) FROM certificates WHERE issued_at BETWEEN ? AND ?', $p),
            'expected' => (int) Database::value('SELECT COALESCE(SUM(amount),0) FROM subscription_installments WHERE due_date BETWEEN ? AND ? AND status <> "cancelled"', [$from, $to]),
            'outstanding' => (int) Database::value('SELECT COALESCE(SUM(amount),0) FROM subscription_installments WHERE due_date BETWEEN ? AND ? AND status IN ("pending","failed")', [$from, $to]),
        ];
    }
}
