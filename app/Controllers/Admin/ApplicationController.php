<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Upload;
use App\Services\ApplicationService;

final class ApplicationController extends Controller
{
    public function index(): void
    {
        $status = (string) ($_GET['statut'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));
        $where = ['1=1'];
        $params = [];
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(a.number LIKE ? OR a.last_name LIKE ? OR a.first_name LIKE ? OR a.email LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        $rows = Database::all('SELECT a.*, c.title AS course_title FROM applications a JOIN courses c ON c.id = a.course_id WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC LIMIT 300', $params);
        $counts = array_column(Database::all('SELECT status, COUNT(*) n FROM applications GROUP BY status'), 'n', 'status');
        $this->view('admin/applications', compact('rows', 'status', 'q', 'counts') + ['pageTitle' => 'Candidatures'], 'dashboard');
    }

    public function show(string $id): void
    {
        $app = Database::one('SELECT a.*, c.title AS course_title, CONCAT(r.first_name, " ", r.last_name) AS reviewer FROM applications a JOIN courses c ON c.id = a.course_id LEFT JOIN users r ON r.id = a.reviewed_by WHERE a.id = ?', [$this->int($id)]);
        $this->notFoundUnless($app);
        $docs = Database::all('SELECT * FROM application_documents WHERE application_id = ?', [$app['id']]);
        $sub = Database::one('SELECT s.* FROM subscriptions s JOIN enrollments e ON e.id = s.enrollment_id WHERE e.application_id = ? ORDER BY s.id DESC LIMIT 1', [$app['id']]);
        $txns = $sub ? Database::all('SELECT * FROM transactions WHERE subscription_id = ? ORDER BY id DESC', [$sub['id']]) : [];
        Audit::log('application.viewed', 'application', $app['id']);
        $this->view('admin/application', compact('app', 'docs', 'sub', 'txns') + ['pageTitle' => 'Candidature ' . $app['number']], 'dashboard');
    }

    public function decide(string $id): void
    {
        $decision = (string) input('decision', '');
        try {
            ApplicationService::decide($this->int($id), $decision, (string) input('note', ''), (int) Auth::id());
        } catch (\Throwable $e) {
            $this->redirect('/admin/candidatures/' . $id, $e->getMessage(), 'error');
        }
        $this->redirect('/admin/candidatures/' . $id, $decision === 'approved' ? 'Candidature admise. Le participant est notifié.' : 'Candidature non retenue. Un remboursement a été placé en file de traitement.');
    }

    public function document(string $id): void
    {
        $doc = Database::one('SELECT * FROM application_documents WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($doc);
        Audit::log('application.document_viewed', 'application_document', $doc['id']);
        Upload::stream($doc['path'], $doc['original_name'], $doc['mime']);
    }
}
