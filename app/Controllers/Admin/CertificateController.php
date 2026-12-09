<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Services\CertificateService;

final class CertificateController extends Controller
{
    public function index(): void
    {
        $candidates = Database::all('SELECT e.id, e.progress, e.status, c.title AS course, u.first_name, u.last_name, sp.student_number FROM enrollments e JOIN users u ON u.id = e.user_id JOIN courses c ON c.id = e.course_id LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE e.status IN ("active","completed") AND NOT EXISTS (SELECT 1 FROM certificates ce WHERE ce.enrollment_id = e.id AND ce.status = "issued") ORDER BY e.progress DESC LIMIT 200');
        foreach ($candidates as &$c) {
            $c['elig'] = CertificateService::eligibility((int) $c['id']);
        }
        unset($c);
        $issued = Database::all('SELECT * FROM certificates ORDER BY id DESC LIMIT 300');
        $signer = Database::one('SELECT * FROM trainers WHERE user_id = ? AND status = "active"', [Auth::id()]);
        $this->view('admin/certificates', ['candidates' => $candidates, 'issued' => $issued, 'canSign' => (bool) ($signer['can_certify'] ?? false), 'pageTitle' => 'Certifications'], 'dashboard');
    }

    public function issue(string $enrollment): void
    {
        try {
            $id = CertificateService::issue($this->int($enrollment), (int) Auth::id());
        } catch (\RuntimeException $e) {
            $this->redirect('/admin/certifications', $e->getMessage(), 'error');
        }
        $num = Database::value('SELECT number FROM certificates WHERE id = ?', [$id]);
        $this->redirect('/admin/certifications', 'Certificat ' . $num . ' délivré. Le participant est notifié.');
    }

    public function revoke(string $id): void
    {
        $reason = trim((string) input('reason', ''));
        if (mb_strlen($reason) < 5) {
            $this->redirect('/admin/certifications', 'Indiquez le motif de la révocation.', 'error');
        }
        CertificateService::revoke($this->int($id), mb_substr($reason, 0, 255));
        $this->redirect('/admin/certifications', 'Certificat révoqué. La page de vérification publique l\'indique désormais.');
    }
}
