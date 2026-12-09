<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\CertificateService;

final class DocumentController extends Controller
{
    public function certificates(): void
    {
        $uid = (int) Auth::id();
        $certs = Database::all('SELECT * FROM certificates WHERE user_id = ? ORDER BY id DESC', [$uid]);
        $enrollments = Database::all('SELECT e.id, e.status, c.title FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? AND e.status IN ("active","completed")', [$uid]);
        foreach ($enrollments as &$e) {
            $e['eligibility'] = CertificateService::eligibility((int) $e['id']);
        }
        unset($e);
        $this->view('student/certificates', ['certs' => $certs, 'enrollments' => $enrollments, 'pageTitle' => 'Certificats'], 'dashboard');
    }

    public function certificate(string $number): void
    {
        $cert = Database::one('SELECT * FROM certificates WHERE number = ?', [$number]);
        if (!$cert || ((int) $cert['user_id'] !== Auth::id() && !Auth::can('certificates.view'))) {
            throw new HttpException(404);
        }
        $this->view('documents/certificate', ['cert' => $cert, 'url' => CertificateService::verificationUrl($cert), 'pageTitle' => 'Certificat ' . $cert['number']], 'document');
    }

    public function card(): void
    {
        $p = Database::one(
            'SELECT u.first_name, u.last_name, u.id, sp.student_number, sp.nationality, c.title AS course_title, e.status, e.started_at, s.current_period_end
             FROM users u JOIN student_profiles sp ON sp.user_id = u.id LEFT JOIN enrollments e ON e.user_id = u.id LEFT JOIN courses c ON c.id = e.course_id LEFT JOIN subscriptions s ON s.enrollment_id = e.id
             WHERE u.id = ? ORDER BY e.id DESC, s.id DESC LIMIT 1', [Auth::id()]);
        if (!$p || !in_array($p['status'], ['active', 'completed'], true)) {
            $this->redirect('/espace', 'La carte d\'étudiant est disponible une fois l\'inscription active.', 'info');
        }
        $this->view('documents/student-card', ['p' => $p, 'pageTitle' => 'Carte d\'étudiant'], 'document');
    }
}
