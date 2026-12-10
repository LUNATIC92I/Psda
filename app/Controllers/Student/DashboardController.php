<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Response;
use App\Core\Validator;
use App\Services\LearningService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $u = $this->user();
        $profile = Database::one('SELECT * FROM student_profiles WHERE user_id = ?', [$u['id']]);
        $application = Database::one('SELECT a.*, c.title AS course_title FROM applications a JOIN courses c ON c.id = a.course_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 1', [$u['id']]);
        $enrollments = Database::all('SELECT e.*, c.title, c.slug, c.duration_months FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? ORDER BY e.id DESC', [$u['id']]);
        $stats = null;
        $modules = [];
        foreach ($enrollments as &$en) {
            $en['stats'] = LearningService::courseStats((int) $u['id'], (int) $en['course_id']);
        }
        unset($en);
        $main = $enrollments[0] ?? null;
        if ($main) {
            foreach (LearningService::modulesForCourse((int) $main['course_id']) as $m) {
                $modules[] = ['label' => 'Module ' . $m['number'], 'title' => $m['title'], 'value' => LearningService::moduleProgress((int) $u['id'], (int) $m['id'])];
            }
        }
        $sub = Database::one('SELECT * FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$u['id']]);
        $nextInst = $sub ? Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND status IN ("scheduled","pending","failed") ORDER BY sequence LIMIT 1', [$sub['id']]) : null;
        $sessions = $main ? Database::all('SELECT * FROM course_sessions s WHERE s.course_id = ? AND s.starts_at >= ?' . demo_sessions_sql() . ' ORDER BY s.starts_at LIMIT 4', [$main['course_id'], now()]) : [];
        $notifications = Database::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 4', [$u['id']]);
        $results = Database::all('SELECT r.percent, r.passed, r.submitted_at, a.title FROM results r JOIN assessments a ON a.id = r.assessment_id WHERE r.user_id = ? ORDER BY r.id DESC LIMIT 4', [$u['id']]);
        $this->view('student/dashboard', compact('u', 'profile', 'application', 'enrollments', 'main', 'modules', 'sub', 'nextInst', 'sessions', 'notifications', 'results') + ['pageTitle' => 'Tableau de bord'], 'dashboard');
    }

    public function profile(): void
    {
        $u = $this->user();
        $profile = Database::one('SELECT sp.*, u.email, u.phone, u.first_name, u.last_name, u.created_at FROM users u LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE u.id = ?', [$u['id']]);
        $this->view('student/profile', ['profile' => $profile, 'pageTitle' => 'Informations personnelles'], 'dashboard');
    }

    public function updateProfile(): void
    {
        $u = $this->user();
        $v = Validator::make($_POST, [
            'phone' => 'required|phone', 'country_of_residence' => 'required|max:80', 'address' => 'max:255',
            'profession' => 'required|max:120', 'organization' => 'max:160',
        ], ['phone' => 'Téléphone', 'country_of_residence' => 'Pays de résidence', 'profession' => 'Profession']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Certaines informations sont invalides.');
        }
        $d = $v->validated();
        Database::update('users', ['phone' => $d['phone'], 'updated_at' => now()], 'id = :id', ['id' => $u['id']]);
        Database::update('student_profiles', ['country_of_residence' => $d['country_of_residence'], 'address' => $d['address'] ?: null, 'profession' => $d['profession'], 'organization' => $d['organization'] ?: null, 'updated_at' => now()], 'user_id = :id', ['id' => $u['id']]);
        Audit::log('profile.updated', 'user', $u['id']);
        $this->redirect('/espace/profil', 'Vos informations ont été mises à jour.');
    }

    public function password(): void
    {
        $u = $this->user();
        $hash = (string) Database::value('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
            $this->back(['current_password' => 'Mot de passe actuel incorrect.'], 'Mot de passe actuel incorrect.');
        }
        $v = Validator::make($_POST, ['password' => 'required|password|confirmed'], ['password' => 'Nouveau mot de passe']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Le nouveau mot de passe ne respecte pas les règles.');
        }
        Database::update('users', ['password_hash' => Auth::hash((string) $_POST['password']), 'updated_at' => now()], 'id = :id', ['id' => $u['id']]);
        Audit::log('auth.password_changed', 'user', $u['id']);
        $this->redirect('/espace/profil', 'Mot de passe modifié.');
    }

    public function notifications(): void
    {
        $u = $this->user();
        $items = Database::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$u['id']]);
        $this->view('student/notifications', ['items' => $items, 'pageTitle' => 'Notifications'], 'dashboard');
    }

    public function readNotification(string $id): void
    {
        Database::update('notifications', ['read_at' => now()], 'id = :id AND user_id = :u AND read_at IS NULL', ['id' => $this->int($id), 'u' => Auth::id()]);
        if (Response::isAjax()) {
            Response::json(['ok' => true]);
        }
        $this->redirect('/espace/notifications');
    }

    public function readAll(): void
    {
        Database::update('notifications', ['read_at' => now()], 'user_id = :u AND read_at IS NULL', ['u' => Auth::id()]);
        if (Response::isAjax()) {
            Response::json(['ok' => true]);
        }
        $this->redirect('/espace/notifications', 'Toutes les notifications sont marquées comme lues.');
    }
}
