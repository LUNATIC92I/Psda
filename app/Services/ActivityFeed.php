<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/**
 * Read-only activity overview for the connected areas: what staff members have to handle,
 * what happened recently, and the latest notifications of a participant.
 * Every query is limited by the permissions of the current user.
 */
final class ActivityFeed
{
    /** Items waiting for an action from the current staff member. */
    public static function todo(): array
    {
        $items = [];
        if (Auth::can('applications.manage')) {
            $n = (int) Database::value('SELECT COUNT(*) FROM applications WHERE status = "under_review"');
            if ($n) $items[] = ['label' => 'Dossiers de candidature à examiner', 'count' => $n, 'link' => '/admin/candidatures?statut=under_review', 'icon' => 'fa-regular fa-folder-open', 'tone' => 'wait'];
        }
        if (Auth::can('billing.view')) {
            $n = (int) Database::value('SELECT COUNT(*) FROM refunds WHERE status = "requested"');
            if ($n) $items[] = ['label' => 'Remboursements à traiter', 'count' => $n, 'link' => '/admin/remboursements', 'icon' => 'fa-solid fa-rotate-left', 'tone' => 'wait'];
            $n = (int) Database::value('SELECT COUNT(*) FROM subscriptions WHERE status IN ("past_due","suspended")');
            if ($n) $items[] = ['label' => 'Abonnements impayés ou suspendus', 'count' => $n, 'link' => '/admin/abonnements?statut=past_due', 'icon' => 'fa-regular fa-clock', 'tone' => 'alert'];
            $n = (int) Database::value('SELECT COUNT(*) FROM subscription_installments WHERE status = "failed"');
            if ($n) $items[] = ['label' => 'Échéances en échec de paiement', 'count' => $n, 'link' => '/admin/echeances?vue=echecs', 'icon' => 'fa-solid fa-triangle-exclamation', 'tone' => 'alert'];
        }
        return $items;
    }

    /**
     * Latest events visible to the current staff member, newest first.
     * Test transactions are left out unless asked for, so that they are never mistaken for real payments.
     */
    public static function recent(int $limit = 8, bool $includeTest = false): array
    {
        $events = [];
        if (Auth::can('applications.manage')) {
            foreach (Database::all('SELECT a.id, a.number, a.first_name, a.last_name, a.status, a.created_at, c.title FROM applications a JOIN courses c ON c.id = a.course_id ORDER BY a.created_at DESC LIMIT ' . $limit) as $a) {
                $events[] = ['kind' => 'application', 'icon' => 'fa-regular fa-folder-open', 'title' => 'Candidature ' . $a['number'], 'text' => $a['last_name'] . ' ' . $a['first_name'] . ' · ' . $a['title'], 'at' => $a['created_at'], 'status' => $a['status'], 'link' => '/admin/candidatures/' . $a['id']];
            }
        }
        if (Auth::can('students.view')) {
            foreach (Database::all('SELECT e.user_id, e.status, e.created_at, u.first_name, u.last_name, c.title FROM enrollments e JOIN users u ON u.id = e.user_id JOIN courses c ON c.id = e.course_id ORDER BY e.created_at DESC LIMIT ' . $limit) as $e) {
                $events[] = ['kind' => 'enrollment', 'icon' => 'fa-solid fa-user-graduate', 'title' => 'Inscription', 'text' => $e['last_name'] . ' ' . $e['first_name'] . ' · ' . $e['title'], 'at' => $e['created_at'], 'status' => $e['status'], 'link' => '/admin/etudiants/' . $e['user_id']];
            }
        }
        if (Auth::can('billing.view')) {
            $tc = $includeTest ? '' : 'AND t.is_test = 0';
            foreach (Database::all("SELECT t.reference, t.amount, t.channel, t.status, t.is_test, COALESCE(t.verified_at, t.updated_at) AS at, u.first_name, u.last_name FROM transactions t JOIN users u ON u.id = t.user_id WHERE t.status IN ('succeeded','failed','refunded') $tc ORDER BY at DESC LIMIT " . $limit) as $t) {
                $events[] = ['kind' => 'transaction', 'icon' => 'fa-solid fa-money-bill-transfer', 'title' => money((int) $t['amount']) . ' · ' . channel_label($t['channel']), 'text' => $t['last_name'] . ' ' . $t['first_name'] . ' · ' . $t['reference'], 'at' => $t['at'], 'status' => $t['status'], 'test' => (bool) $t['is_test'], 'link' => '/admin/transactions?q=' . rawurlencode($t['reference']) . ($t['is_test'] ? '&tests=1' : '')];
            }
        }
        if (Auth::can('certificates.view')) {
            foreach (Database::all('SELECT number, holder_name, course_title, status, issued_at FROM certificates ORDER BY issued_at DESC LIMIT ' . $limit) as $c) {
                $events[] = ['kind' => 'certificate', 'icon' => 'fa-solid fa-award', 'title' => 'Certificat ' . $c['number'], 'text' => $c['holder_name'] . ' · ' . $c['course_title'], 'at' => $c['issued_at'], 'status' => $c['status'], 'link' => '/admin/certifications'];
            }
        }
        usort($events, static fn ($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
        return array_slice($events, 0, $limit);
    }

    /** Latest notifications of a participant. */
    public static function notifications(int $userId, int $limit = 8): array
    {
        return Database::all('SELECT id, type, title, body, link, read_at, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit, [$userId]);
    }
}
