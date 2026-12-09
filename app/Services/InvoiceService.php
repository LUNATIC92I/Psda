<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class InvoiceService
{
    /** Issue a paid invoice (receipt) for a successful transaction. Idempotent per transaction. */
    public static function issueForTransaction(array $txn, ?array $installment): int
    {
        $existing = Database::value('SELECT id FROM invoices WHERE transaction_id = ?', [$txn['id']]);
        if ($existing) {
            return (int) $existing;
        }
        $course = Database::one(
            'SELECT c.title FROM subscriptions s JOIN enrollments e ON e.id = s.enrollment_id JOIN courses c ON c.id = e.course_id WHERE s.id = ?',
            [$txn['subscription_id']]
        );
        $label = 'Frais de formation trimestriels' . ($course ? ' : ' . $course['title'] : '');
        if ($installment) {
            $label .= ' (échéance ' . $installment['sequence'] . ')';
        }
        return Database::insert('invoices', [
            'number' => Numbers::invoice(),
            'user_id' => $txn['user_id'],
            'subscription_id' => $txn['subscription_id'],
            'installment_id' => $installment['id'] ?? null,
            'transaction_id' => $txn['id'],
            'description' => $label,
            'amount' => $txn['amount'],
            'currency' => $txn['currency'],
            'status' => 'paid',
            'period_start' => $installment['period_start'] ?? null,
            'period_end' => $installment['period_end'] ?? null,
            'is_test' => $txn['is_test'],
            'issued_at' => now(),
            'paid_at' => now(),
        ]);
    }
}
