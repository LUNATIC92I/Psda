<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\HttpException;

final class HomeController extends Controller
{
    public static function catalogueData(): array
    {
        $modules = Database::all('SELECT m.*, (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id AND ' . \App\Services\LearningService::VISIBLE . ') AS lesson_count FROM modules m WHERE m.status = "published"' . demo_filter('m') . ' ORDER BY m.number');
        $courses = Database::all('SELECT * FROM courses c WHERE c.status = "published"' . demo_filter('c') . ' ORDER BY c.position');
        foreach ($courses as &$c) {
            $c['modules'] = Database::all('SELECT m.number, m.title, m.slug FROM course_modules cm JOIN modules m ON m.id = cm.module_id WHERE cm.course_id = ? AND m.status = "published"' . demo_filter('m') . ' ORDER BY cm.position', [$c['id']]);
        }
        return [$modules, $courses];
    }

    public function home(): void
    {
        [$modules, $courses] = self::catalogueData();
        $stats = [
            'modules' => count($modules),
            'hours' => (int) array_sum(array_column($modules, 'duration_hours')),
            'lessons' => (int) array_sum(array_column($modules, 'lesson_count')),
        ];
        $this->view('public/home', [
            'modules' => $modules, 'courses' => $courses, 'stats' => $stats, 'intro' => true,
            'price' => (int) ($courses[0]['price_per_quarter'] ?? 360000),
        ]);
    }

    public function catalogue(): void
    {
        [$modules, $courses] = self::catalogueData();
        $this->view('public/catalogue', ['modules' => $modules, 'courses' => $courses, 'pageTitle' => 'Formations']);
    }

    public function module(string $slug): void
    {
        $m = Database::one('SELECT m.*, CONCAT(u.first_name, " ", u.last_name) AS trainer_name, t.title AS trainer_title, t.slug AS trainer_slug FROM modules m
            LEFT JOIN trainers t ON t.id = m.trainer_id AND t.is_public = 1 AND t.is_demo = 0 AND t.status = "active"
            LEFT JOIN users u ON u.id = t.user_id AND u.status = "active" WHERE m.slug = ? AND m.status = "published"' . demo_filter('m'), [$slug]);
        $this->notFoundUnless($m);
        $lessons = Database::all('SELECT l.title, l.kind, l.duration_minutes, l.is_restricted, l.chapter_id, c.title AS chapter_title FROM lessons l LEFT JOIN chapters c ON c.id = l.chapter_id WHERE l.module_id = ? AND ' . \App\Services\LearningService::VISIBLE . ' ORDER BY ' . \App\Services\LearningService::ORDER, [$m['id']]);
        $courses = Database::all('SELECT c.title, c.slug, c.duration_months FROM course_modules cm JOIN courses c ON c.id = cm.course_id WHERE cm.module_id = ? AND c.status = "published"' . demo_filter('c') . ' ORDER BY c.position', [$m['id']]);
        // Only trainers who authorised a public profile are named; demonstration profiles never are.
        if (!$m['trainer_slug'] || !$m['trainer_name']) {
            $m['trainer_name'] = null;
        }
        $assessments = Database::all('SELECT title, kind, pass_mark, grading_scale FROM assessments WHERE module_id = ? AND status = "published" ORDER BY id', [$m['id']]);
        $assessment = $assessments[0] ?? null;
        $siblings = Database::all('SELECT m.number, m.title, m.slug FROM modules m WHERE m.status = "published"' . demo_filter('m') . ' ORDER BY m.number');
        $this->view('public/module', compact('m', 'lessons', 'courses', 'assessment', 'assessments', 'siblings') + ['pageTitle' => $m['title']]);
    }

    public function department(string $slug): void
    {
        $map = ['presidential-security' => 'security', 'diplomatic-protocol' => 'protocol'];
        if (!isset($map[$slug])) {
            throw new HttpException(404);
        }
        $dept = $map[$slug];
        $modules = Database::all('SELECT * FROM modules m WHERE m.department = ? AND m.status = "published"' . demo_filter('m') . ' ORDER BY m.number', [$dept]);
        $course = Database::one('SELECT * FROM courses c WHERE c.slug = ? AND c.status = "published"' . demo_filter('c'), [$slug]);
        $this->view('public/department', ['dept' => $dept, 'modules' => $modules, 'course' => $course, 'pageTitle' => $dept === 'security' ? 'Département Presidential Security' : 'Département Diplomatic Protocol']);
    }

    public function academy(): void
    {
        // Only trainers who authorised publication; demonstration profiles are never shown as real people.
        $trainers = Database::all('SELECT t.slug, t.title, t.specialty, CONCAT(u.first_name, " ", u.last_name) AS name FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.is_public = 1 AND t.is_demo = 0 AND t.status = "active" AND u.status = "active" ORDER BY u.last_name');
        $this->view('public/academy', ['trainers' => $trainers, 'pageTitle' => 'L\'Académie']);
    }

    public function legal(string $slug): void
    {
        $pages = [
            'conditions-generales' => 'Conditions générales',
            'confidentialite' => 'Politique de confidentialité',
            'paiements' => 'Paiements et renouvellement trimestriel',
            'mentions-legales' => 'Mentions légales',
        ];
        if (!isset($pages[$slug])) {
            throw new HttpException(404);
        }
        $this->view('public/legal', ['slug' => $slug, 'title' => $pages[$slug], 'pageTitle' => $pages[$slug], 'pages' => $pages]);
    }

    public function verifyForm(): void
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) ($_GET['code'] ?? '')));
        if ($code !== '') {
            \App\Core\Response::redirect('/verification/' . $code);
        }
        $this->view('public/verify', ['cert' => null, 'searched' => false, 'pageTitle' => 'Vérification d\'un certificat']);
    }

    public function verify(string $code): void
    {
        $code = strtoupper($code);
        $cert = Database::one('SELECT * FROM certificates WHERE verification_code = ? OR number = ?', [$code, $code]);
        $att = $cert ? null : Database::one('SELECT * FROM founder_attestations WHERE verification_code = ? OR number = ?', [$code, $code]);
        \App\Core\Audit::log('certificate.verified', $att ? 'founder_attestation' : 'certificate', $cert['id'] ?? $att['id'] ?? null, ['code' => mb_substr($code, 0, 40), 'found' => (bool) ($cert ?: $att)]);
        $this->view('public/verify', ['cert' => $cert, 'att' => $att, 'searched' => true, 'code' => $code, 'pageTitle' => 'Vérification d\'un certificat']);
    }
}
