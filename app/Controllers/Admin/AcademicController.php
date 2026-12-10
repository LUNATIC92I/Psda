<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Services\Completeness;
use App\Services\Scope;

/**
 * Academic steering: figures computed from recorded data only, and completeness of each formation.
 */
final class AcademicController extends Controller
{
    public function index(): void
    {
        $live = 'status <> "archived"';
        $count = fn (string $sql, array $p = []) => (int) Database::value($sql, $p);
        $k = [
            'courses' => $count('SELECT COUNT(*) FROM courses WHERE ' . $live),
            'courses_published' => $count('SELECT COUNT(*) FROM courses WHERE status = "published"'),
            'modules' => $count('SELECT COUNT(*) FROM modules WHERE ' . $live),
            'chapters' => $count('SELECT COUNT(*) FROM chapters WHERE ' . $live),
            'lessons' => $count('SELECT COUNT(*) FROM lessons WHERE ' . $live),
            'lessons_empty' => $count('SELECT COUNT(*) FROM lessons WHERE ' . $live . ' AND TRIM(COALESCE(body, "")) = "" AND file_path IS NULL AND video_url IS NULL'),
            'assessments' => $count('SELECT COUNT(*) FROM assessments WHERE ' . $live),
            'sessions' => $count('SELECT COUNT(*) FROM course_sessions WHERE status <> "cancelled" AND starts_at >= ?', [now()]),
            'trainers' => $count('SELECT COUNT(*) FROM trainers WHERE status = "active"'),
            'trainers_pending' => $count('SELECT COUNT(*) FROM trainers WHERE status = "pending"'),
            'students' => $count('SELECT COUNT(DISTINCT user_id) FROM enrollments WHERE status = "active"'),
            'pending' => 0,
            'grading' => $count('SELECT COUNT(*) FROM results WHERE status = "pending_review"'),
            'demo' => $count('SELECT (SELECT COUNT(*) FROM courses WHERE is_demo = 1) + (SELECT COUNT(*) FROM modules WHERE is_demo = 1)'),
        ];
        foreach (['courses', 'modules', 'chapters', 'lessons', 'assessments'] as $t) {
            $k['pending'] += $count('SELECT COUNT(*) FROM ' . $t . ' WHERE status = "pending"');
        }
        $courses = Database::all('SELECT c.* FROM courses c WHERE c.status <> "archived" AND ' . Scope::courseSql('c.id') . ' ORDER BY c.position, c.id');
        foreach ($courses as &$c) {
            $c['completeness'] = Completeness::course($c);
        }
        unset($c);
        $upcoming = Database::all('SELECT s.id, s.title, s.starts_at, s.kind, s.status, s.is_demo, c.title AS course FROM course_sessions s LEFT JOIN courses c ON c.id = s.course_id
            WHERE s.starts_at >= ? AND s.status <> "cancelled" ORDER BY s.starts_at LIMIT 6', [now()]);
        $this->view('admin/academic', ['k' => $k, 'courses' => $courses, 'upcoming' => $upcoming, 'pageTitle' => 'Pilotage académique'], 'dashboard');
    }
}
