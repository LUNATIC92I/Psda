<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Core\Upload;
use App\Services\LearningService;

final class LearningController extends Controller
{
    private function activeEnrollments(): array
    {
        return Database::all('SELECT e.*, c.title, c.slug, c.duration_months FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? ORDER BY e.id DESC', [Auth::id()]);
    }

    private function accessibleModule(int $moduleId): array
    {
        $enr = LearningService::enrollmentForModule((int) Auth::id(), $moduleId);
        if (!$enr) {
            throw new HttpException(403, 'Ce contenu est accessible aux participants dont l\'inscription est active (dossier admis et échéance réglée).');
        }
        return $enr;
    }

    public function courses(): void
    {
        $uid = (int) Auth::id();
        $enrollments = $this->activeEnrollments();
        foreach ($enrollments as &$e) {
            $e['stats'] = LearningService::courseStats($uid, (int) $e['course_id']);
            $e['modules'] = LearningService::modulesForCourse((int) $e['course_id']);
            foreach ($e['modules'] as &$m) {
                $m['progress'] = LearningService::moduleProgress($uid, (int) $m['id']);
                $m['lessons'] = (int) Database::value('SELECT COUNT(*) FROM lessons l WHERE l.module_id = ? AND ' . LearningService::VISIBLE, [$m['id']]);
            }
        }
        unset($e, $m);
        $this->view('student/courses', ['enrollments' => $enrollments, 'pageTitle' => 'Mes formations'], 'dashboard');
    }

    public function module(string $slug): void
    {
        $m = Database::one('SELECT * FROM modules WHERE slug = ? AND status = "published"', [$slug]);
        $this->notFoundUnless($m);
        $this->accessibleModule((int) $m['id']);
        $uid = (int) Auth::id();
        $lessons = Database::all('SELECT l.*, lp.completed_at FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.user_id = ? WHERE l.module_id = ? AND ' . LearningService::VISIBLE . ' ORDER BY ' . LearningService::ORDER, [$uid, $m['id']]);
        $assessments = Database::all('SELECT * FROM assessments WHERE module_id = ? AND status = "published"', [$m['id']]);
        foreach ($assessments as &$a) {
            $a['best'] = LearningService::bestResult($uid, (int) $a['id']);
            $a['used'] = LearningService::attemptsUsed($uid, (int) $a['id']);
        }
        unset($a);
        $chapters = Database::all('SELECT id, title, summary FROM chapters WHERE module_id = ? AND status = "published" ORDER BY position, id', [$m['id']]);
        $resources = Database::all('SELECT id, title, description, kind, url, mime, size, is_downloadable FROM resources WHERE owner_type = "module" AND owner_id = ? AND kind <> "image" ORDER BY position, id', [$m['id']]);
        $this->view('student/module', ['m' => $m, 'lessons' => $lessons, 'chapters' => $chapters, 'resources' => $resources, 'assessments' => $assessments, 'progress' => LearningService::moduleProgress($uid, (int) $m['id']), 'pageTitle' => $m['title']], 'dashboard');
    }

    /** Printable course book of a module (enrolled participants only), personalised to discourage redistribution. */
    public function courseBook(string $slug): void
    {
        $m = Database::one('SELECT * FROM modules WHERE slug = ? AND status = "published"', [$slug]);
        $this->notFoundUnless($m);
        $this->accessibleModule((int) $m['id']);
        $lessons = Database::all('SELECT l.id, l.title, l.kind, l.body, l.duration_minutes, l.is_restricted, l.video_url, l.file_path, l.chapter_id, c.title AS chapter_title, c.summary AS chapter_summary
            FROM lessons l LEFT JOIN chapters c ON c.id = l.chapter_id WHERE l.module_id = ? AND ' . LearningService::VISIBLE . ' ORDER BY ' . LearningService::ORDER, [$m['id']]);
        $u = Auth::user();
        \App\Core\Audit::log('course_book.viewed', 'module', (int) $m['id']);
        $this->view('documents/course-book', ['m' => $m, 'lessons' => $lessons, 'reader' => $u['first_name'] . ' ' . $u['last_name'], 'pageTitle' => 'Recueil · Module ' . $m['number']], 'document');
    }

    public function lesson(string $id): void
    {
        $lesson = Database::one('SELECT l.*, m.slug AS module_slug, m.title AS module_title, m.number AS module_number, m.is_demo AS module_demo, (SELECT title FROM chapters WHERE id = l.chapter_id) AS chapter_title FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ? AND ' . LearningService::VISIBLE . ' AND m.status = "published"', [$this->int($id)]);
        $this->notFoundUnless($lesson);
        $this->accessibleModule((int) $lesson['module_id']);
        $uid = (int) Auth::id();
        $siblings = Database::all('SELECT l.id, l.title, l.type, l.chapter_id, (SELECT title FROM chapters WHERE id = l.chapter_id) AS chapter_title, lp.completed_at FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.user_id = ? WHERE l.module_id = ? AND ' . LearningService::VISIBLE . ' ORDER BY ' . LearningService::ORDER, [$uid, $lesson['module_id']]);
        $idx = array_search((int) $lesson['id'], array_map('intval', array_column($siblings, 'id')), true);
        $resources = Database::all('SELECT id, title, description, kind, url, mime, size, is_downloadable FROM resources WHERE owner_type = "lesson" AND owner_id = ? AND kind <> "image" ORDER BY position, id', [$lesson['id']]);
        $this->view('student/lesson', [
            'resources' => $resources, 'restrictedNote' => Database::value('SELECT restricted_note FROM modules WHERE id = ?', [$lesson['module_id']]),
            'lesson' => $lesson, 'siblings' => $siblings,
            'prev' => $siblings[$idx - 1] ?? null, 'next' => $siblings[$idx + 1] ?? null,
            'done' => (bool) ($siblings[$idx]['completed_at'] ?? null),
            'progress' => LearningService::moduleProgress($uid, (int) $lesson['module_id']),
            'pageTitle' => $lesson['title'],
        ], 'dashboard');
    }

    public function lessonFile(string $id): void
    {
        $lesson = Database::one('SELECT l.* FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ? AND ' . LearningService::VISIBLE . ' AND m.status = "published" AND l.file_path IS NOT NULL', [$this->int($id)]);
        $this->notFoundUnless($lesson);
        $this->accessibleModule((int) $lesson['module_id']);
        Upload::stream($lesson['file_path'], preg_replace('/[^A-Za-z0-9_-]+/', '-', $lesson['title']) . '.pdf', 'application/pdf');
    }

    public function completeLesson(string $id): void
    {
        $lesson = Database::one('SELECT l.* FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ? AND ' . LearningService::VISIBLE . ' AND m.status = "published"', [$this->int($id)]);
        $this->notFoundUnless($lesson);
        $this->accessibleModule((int) $lesson['module_id']);
        LearningService::completeLesson((int) Auth::id(), (int) $lesson['id']);
        $progress = LearningService::moduleProgress((int) Auth::id(), (int) $lesson['module_id']);
        if (Response::isAjax()) {
            Response::json(['ok' => true, 'progress' => $progress]);
        }
        $this->redirect('/espace/lecons/' . $lesson['id'], 'Chapitre enregistré comme terminé.');
    }

    public function assessments(): void
    {
        $uid = (int) Auth::id();
        $rows = Database::all(
            'SELECT DISTINCT a.*, m.title AS module_title, m.number AS module_number FROM assessments a JOIN modules m ON m.id = a.module_id
             JOIN course_modules cm ON cm.module_id = m.id JOIN enrollments e ON e.course_id = cm.course_id
             WHERE e.user_id = ? AND a.status = "published" AND m.status = "published" ORDER BY m.number', [$uid]);
        foreach ($rows as &$a) {
            $a['best'] = LearningService::bestResult($uid, (int) $a['id']);
            $a['used'] = LearningService::attemptsUsed($uid, (int) $a['id']);
            $a['accessible'] = (bool) LearningService::enrollmentForModule($uid, (int) $a['module_id']);
            $a['pending'] = (bool) Database::value('SELECT 1 FROM results WHERE user_id = ? AND assessment_id = ? AND status = "pending_review"', [$uid, $a['id']]);
        }
        unset($a);
        $this->view('student/assessments', ['rows' => $rows, 'pageTitle' => 'Évaluations'], 'dashboard');
    }

    public function assessment(string $id): void
    {
        $a = Database::one('SELECT a.*, m.title AS module_title FROM assessments a JOIN modules m ON m.id = a.module_id WHERE a.id = ? AND a.status = "published"', [$this->int($id)]);
        $this->notFoundUnless($a);
        $this->accessibleModule((int) $a['module_id']);
        $uid = (int) Auth::id();
        $used = LearningService::attemptsUsed($uid, (int) $a['id']);
        $best = LearningService::bestResult($uid, (int) $a['id']);
        if ($used >= (int) $a['max_attempts'] || ($best && $best['passed'])) {
            $this->redirect('/espace/resultats', $best && $best['passed'] ? 'Évaluation déjà validée.' : 'Nombre maximal de tentatives atteint. Contactez votre formateur.', 'info');
        }
        if ($msg = $this->closedReason($a, $uid)) {
            $this->redirect('/espace/evaluations', $msg, 'info');
        }
        $questions = Database::all('SELECT id, body, type, points FROM questions WHERE assessment_id = ? ORDER BY position, id', [$a['id']]);
        foreach ($questions as &$q) {
            $q['answers'] = Database::all('SELECT id, body FROM answers WHERE question_id = ? ORDER BY RAND()', [$q['id']]);
        }
        unset($q);
        Session::put('assessment_started_' . $a['id'], time());
        $this->view('student/assessment', ['a' => $a, 'questions' => $questions, 'used' => $used, 'pageTitle' => $a['title']], 'dashboard');
    }

    public function submitAssessment(string $id): void
    {
        $a = Database::one('SELECT * FROM assessments WHERE id = ? AND status = "published"', [$this->int($id)]);
        $this->notFoundUnless($a);
        $this->accessibleModule((int) $a['module_id']);
        $started = (int) Session::get('assessment_started_' . $a['id'], 0);
        if (!$started) {
            $this->redirect('/espace/evaluations/' . $a['id'], 'Veuillez démarrer l\'évaluation depuis sa page.', 'error');
        }
        Session::forget('assessment_started_' . $a['id']);
        // The closing time is enforced with the same tolerance as the duration.
        if ($a['closes_at'] && now() > date('Y-m-d H:i:s', strtotime($a['closes_at']) + 120)) {
            $this->redirect('/espace/evaluations', 'L\'évaluation est close depuis le ' . fr_date($a['closes_at'], true) . ' : votre copie n\'a pas pu être enregistrée.', 'error');
        }
        // A 2 minute tolerance covers network latency; beyond it the attempt is still recorded but flagged late.
        $late = time() - $started > ((int) $a['duration_minutes'] * 60 + 120);
        try {
            $res = LearningService::submit((int) Auth::id(), $a, (array) ($_POST['q'] ?? []), gmdate('Y-m-d H:i:s', $started));
        } catch (\RuntimeException $e) {
            $this->redirect('/espace/resultats', $e->getMessage(), 'error');
        }
        if ($res['pending']) {
            $this->redirect('/espace/resultats', 'Copie remise. Vos réponses rédigées sont transmises au formateur : la note vous sera communiquée après correction.' . ($late ? ' Remise hors délai signalée au formateur.' : ''), 'success');
        }
        $msg = sprintf('Résultat : %s (%s %%). %s', LearningService::onScale((float) $res['percent'], (int) $a['grading_scale']), rtrim(rtrim(number_format($res['percent'], 2, ',', ''), '0'), ','), $res['passed'] ? 'Évaluation validée.' : 'Seuil de ' . $a['pass_mark'] . ' % non atteint.');
        $this->redirect('/espace/resultats', $msg . ($late ? ' Remise hors délai signalée au formateur.' : ''), $res['passed'] ? 'success' : 'info');
    }

    /** Why the assessment cannot be started now, or null. */
    private function closedReason(array $a, int $uid): ?string
    {
        if ($a['opens_at'] && $a['opens_at'] > now()) {
            return 'Cette évaluation ouvrira le ' . fr_date($a['opens_at'], true) . '.';
        }
        if ($a['closes_at'] && $a['closes_at'] < now()) {
            return 'Cette évaluation est close depuis le ' . fr_date($a['closes_at'], true) . '.';
        }
        if (Database::value('SELECT 1 FROM results WHERE user_id = ? AND assessment_id = ? AND status = "pending_review"', [$uid, $a['id']])) {
            return 'Votre copie précédente est en cours de correction : attendez votre note avant une nouvelle tentative.';
        }
        return null;
    }

    public function results(): void
    {
        $rows = Database::all('SELECT r.*, a.title, a.pass_mark, a.max_attempts, a.grading_scale, m.number AS module_number, m.title AS module_title FROM results r JOIN assessments a ON a.id = r.assessment_id JOIN modules m ON m.id = a.module_id WHERE r.user_id = ? ORDER BY r.submitted_at DESC', [Auth::id()]);
        $this->view('student/results', ['rows' => $rows, 'pageTitle' => 'Notes et résultats'], 'dashboard');
    }

    public function calendar(): void
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['mois'] ?? '')) ? $_GET['mois'] : gmdate('Y-m');
        $start = new \DateTimeImmutable($month . '-01');
        $end = $start->modify('last day of this month');
        $events = Database::all(
            'SELECT s.*, m.title AS module_title, CONCAT(u.first_name, " ", u.last_name) AS trainer FROM course_sessions s
             JOIN enrollments e ON e.course_id = s.course_id LEFT JOIN modules m ON m.id = s.module_id LEFT JOIN trainers t ON t.id = s.trainer_id LEFT JOIN users u ON u.id = t.user_id
             WHERE e.user_id = ? AND e.status IN ("active","completed") AND s.starts_at BETWEEN ? AND ? ORDER BY s.starts_at',
            [Auth::id(), $start->format('Y-m-d 00:00:00'), $end->format('Y-m-d 23:59:59')]
        );
        $upcoming = Database::all('SELECT s.*, m.title AS module_title FROM course_sessions s JOIN enrollments e ON e.course_id = s.course_id LEFT JOIN modules m ON m.id = s.module_id WHERE e.user_id = ? AND e.status IN ("active","completed") AND s.ends_at >= ? ORDER BY s.starts_at LIMIT 8', [Auth::id(), now()]);
        foreach ($upcoming as &$u) {
            $u['resources'] = Database::all('SELECT id, title, url, is_downloadable FROM resources WHERE owner_type = "session" AND owner_id = ? AND kind <> "image" ORDER BY position, id', [$u['id']]);
        }
        unset($u);
        $this->view('student/calendar', ['start' => $start, 'events' => $events, 'upcoming' => $upcoming, 'pageTitle' => 'Calendrier'], 'dashboard');
    }
}
