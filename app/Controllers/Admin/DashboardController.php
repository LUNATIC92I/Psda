<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Services\Reports;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $includeTest = isset($_GET['test']);
        $k = Reports::kpis($includeTest);
        $this->view('admin/dashboard', [
            'k' => $k,
            'revenue' => Auth::can('billing.view') ? Reports::monthlyRevenue(12, $includeTest) : null,
            'signups' => Reports::monthlyApplications(12),
            'byCourse' => Reports::enrollmentsByCourse(),
            'pendingApps' => Auth::can('applications.manage') ? Database::all('SELECT a.id, a.number, a.first_name, a.last_name, a.status, a.created_at, c.title FROM applications a JOIN courses c ON c.id = a.course_id WHERE a.status IN ("under_review","payment_pending") ORDER BY a.id DESC LIMIT 6') : [],
            'dueSoon' => Auth::can('billing.view') ? Database::all('SELECT i.*, u.first_name, u.last_name, s.renewal_mode FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id JOIN users u ON u.id = s.user_id WHERE i.status IN ("scheduled","pending","failed") AND i.sequence > 1 ORDER BY i.due_date LIMIT 6') : [],
            'recent' => \App\Services\ActivityFeed::recent(10, $includeTest),
            'includeTest' => $includeTest,
            'pageTitle' => 'Tableau de bord',
        ], 'dashboard');
    }

    public function reports(): void
    {
        $period = in_array($_GET['periode'] ?? '', ['mensuel', 'trimestriel'], true) ? $_GET['periode'] : 'mensuel';
        $ref = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['mois'] ?? '')) ? $_GET['mois'] : gmdate('Y-m');
        [$from, $to, $label] = Reports::range($period, $ref);
        $includeTest = isset($_GET['test']);
        $report = Reports::period($from, $to, $includeTest);
        $this->view('admin/reports', compact('period', 'ref', 'from', 'to', 'label', 'report', 'includeTest') + ['pageTitle' => 'Rapports'], isset($_GET['imprimer']) ? 'document' : 'dashboard');
    }
}
