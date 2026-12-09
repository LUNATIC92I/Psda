<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Database;
use App\Services\LearningService;

final class StudentController extends Controller
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $params = [];
        $where = 'r.slug = "student"';
        if ($q !== '') {
            $where .= ' AND (u.last_name LIKE ? OR u.first_name LIKE ? OR u.email LIKE ? OR sp.student_number LIKE ?)';
            $params = ["%$q%", "%$q%", "%$q%", "%$q%"];
        }
        $rows = Database::all(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.created_at, sp.student_number, sp.country_of_residence,
                    (SELECT c.title FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.user_id = u.id ORDER BY e.id DESC LIMIT 1) AS course,
                    (SELECT e.status FROM enrollments e WHERE e.user_id = u.id ORDER BY e.id DESC LIMIT 1) AS enr_status,
                    (SELECT e.progress FROM enrollments e WHERE e.user_id = u.id ORDER BY e.id DESC LIMIT 1) AS progress,
                    (SELECT s.status FROM subscriptions s WHERE s.user_id = u.id ORDER BY s.id DESC LIMIT 1) AS sub_status
             FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE $where ORDER BY u.id DESC LIMIT 500",
            $params
        );
        $this->view('admin/students', ['rows' => $rows, 'q' => $q, 'pageTitle' => 'Étudiants'], 'dashboard');
    }

    public function show(string $id): void
    {
        $u = Database::one('SELECT sp.*, u.* FROM users u JOIN student_profiles sp ON sp.user_id = u.id WHERE u.id = ?', [$this->int($id)]);
        $this->notFoundUnless($u);
        $enrollments = Database::all('SELECT e.*, c.title FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.user_id = ?', [$u['id']]);
        foreach ($enrollments as &$e) {
            $e['stats'] = LearningService::courseStats((int) $u['id'], (int) $e['course_id']);
        }
        unset($e);
        $results = Database::all('SELECT r.*, a.title FROM results r JOIN assessments a ON a.id = r.assessment_id WHERE r.user_id = ? ORDER BY r.id DESC', [$u['id']]);
        $txns = Database::all('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
        $apps = Database::all('SELECT id, number, status, created_at FROM applications WHERE user_id = ?', [$u['id']]);
        $this->view('admin/student', compact('u', 'enrollments', 'results', 'txns', 'apps') + ['pageTitle' => $u['first_name'] . ' ' . $u['last_name']], 'dashboard');
    }

    public function toggle(string $id): void
    {
        $uid = $this->int($id);
        $u = Database::one('SELECT u.id, u.status FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.slug = "student"', [$uid]);
        $this->notFoundUnless($u);
        $new = $u['status'] === 'active' ? 'suspended' : 'active';
        Database::update('users', ['status' => $new, 'updated_at' => now()], 'id = :id', ['id' => $uid]);
        Audit::log('student.' . $new, 'user', $uid);
        $this->redirect('/admin/etudiants/' . $uid, $new === 'active' ? 'Compte réactivé.' : 'Compte suspendu : la connexion est bloquée.');
    }
}
