<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Database;
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function index(): void
    {
        $roles = Database::all('SELECT id, slug, name FROM roles ORDER BY id');
        $courses = Database::all('SELECT id, title FROM courses ORDER BY position');
        $history = Database::all('SELECT action, meta, created_at, user_id FROM audit_logs WHERE action = "notification.broadcast" ORDER BY id DESC LIMIT 30');
        $this->view('admin/notifications', compact('roles', 'courses', 'history') + ['pageTitle' => 'Notifications'], 'dashboard');
    }

    public function send(): void
    {
        $target = (string) input('target', '');
        $title = trim((string) input('title', ''));
        $body = trim((string) input('body', ''));
        $email = (bool) input('email');
        $errors = [];
        if (mb_strlen($title) < 3) $errors['title'] = 'Objet trop court.';
        if (mb_strlen($body) < 10) $errors['body'] = 'Message trop court.';
        $recipients = [];
        if (str_starts_with($target, 'role:')) {
            $recipients = Database::all('SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = ? AND u.status = "active"', [substr($target, 5)]);
        } elseif (str_starts_with($target, 'course:')) {
            $recipients = Database::all('SELECT DISTINCT e.user_id AS id FROM enrollments e JOIN users u ON u.id = e.user_id WHERE e.course_id = ? AND e.status IN ("active","completed") AND u.status = "active"', [(int) substr($target, 7)]);
        } elseif ($target === 'all-students') {
            $recipients = Database::all('SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = "student" AND u.status = "active"');
        } else {
            $errors['target'] = 'Choisissez les destinataires.';
        }
        if ($errors) {
            $this->back($errors, 'Message non envoyé.');
        }
        foreach ($recipients as $r) {
            NotificationService::notify((int) $r['id'], 'announcement', mb_substr($title, 0, 190), mb_substr($body, 0, 5000), null, $email);
        }
        Audit::log('notification.broadcast', 'notification', null, ['target' => $target, 'title' => $title, 'count' => count($recipients), 'email' => $email]);
        $this->redirect('/admin/notifications', count($recipients) . ' destinataire(s) notifié(s).');
    }
}
