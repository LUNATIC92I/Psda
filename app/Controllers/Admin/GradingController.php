<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\LearningService;
use App\Services\NotificationService;
use App\Services\Scope;

/**
 * Manual correction of open and practical answers, and the results area for trainers and the academic direction.
 * Trainers only see papers of the modules assigned to them.
 */
final class GradingController extends Controller
{
    public function queue(): void
    {
        $rows = Database::all('SELECT r.id, r.attempt, r.submitted_at, r.score, r.max_score, a.title, a.kind, m.number, m.title AS module, u.first_name, u.last_name
            FROM results r JOIN assessments a ON a.id = r.assessment_id JOIN modules m ON m.id = a.module_id JOIN users u ON u.id = r.user_id
            WHERE r.status = "pending_review" AND ' . Scope::moduleSql('a.module_id') . ' ORDER BY r.submitted_at LIMIT 300');
        $recent = Database::all('SELECT r.id, r.percent, r.passed, r.graded_at, a.title, a.grading_scale, u.first_name, u.last_name
            FROM results r JOIN assessments a ON a.id = r.assessment_id JOIN users u ON u.id = r.user_id
            WHERE r.grader_id IS NOT NULL AND ' . Scope::moduleSql('a.module_id') . ' ORDER BY r.graded_at DESC LIMIT 15');
        $this->view('admin/grading', ['rows' => $rows, 'recent' => $recent, 'pageTitle' => 'Corrections'], 'dashboard');
    }

    public function show(string $id): void
    {
        if (!Auth::can('grading.manage') && !Auth::can('results.view')) {
            throw new HttpException(403);
        }
        $r = $this->result($id);
        $questions = Database::all('SELECT * FROM questions WHERE assessment_id = ? ORDER BY position, id', [$r['assessment_id']]);
        $responses = json_decode((string) $r['responses'], true) ?: [];
        foreach ($questions as &$q) {
            $q['answers'] = Database::all('SELECT id, body, is_correct FROM answers WHERE question_id = ? ORDER BY position, id', [$q['id']]);
            $q['response'] = $responses[$q['id']] ?? null;
        }
        unset($q);
        $this->view('admin/grade', ['r' => $r, 'questions' => $questions, 'canGrade' => Auth::can('grading.manage'), 'pageTitle' => 'Copie de ' . $r['first_name'] . ' ' . $r['last_name']], 'dashboard');
    }

    public function grade(string $id): void
    {
        if (!Auth::can('grading.manage')) {
            throw new HttpException(403);
        }
        $r = $this->result($id);
        $responses = json_decode((string) $r['responses'], true) ?: [];
        $questions = Database::all('SELECT id, type, points FROM questions WHERE assessment_id = ?', [$r['assessment_id']]);
        $given = (array) ($_POST['points'] ?? []);
        $score = 0.0;
        $max = 0;
        $errors = [];
        foreach ($questions as $q) {
            $max += (int) $q['points'];
            $qid = (int) $q['id'];
            if (in_array($q['type'], ['open', 'practical'], true)) {
                $raw = str_replace(',', '.', trim((string) ($given[$qid] ?? '')));
                if ($raw === '' || !is_numeric($raw) || (float) $raw < 0 || (float) $raw > (int) $q['points']) {
                    $errors['points_' . $qid] = 'Note entre 0 et ' . (int) $q['points'] . '.';
                    continue;
                }
                $pts = round((float) $raw * 2) / 2;
                $responses[$qid] = ['text' => (string) ($responses[$qid]['text'] ?? ''), 'points' => $pts, 'comment' => mb_substr(trim((string) ($_POST['comment'][$qid] ?? '')), 0, 2000)];
                $score += $pts;
            } elseif (!empty($responses[$qid]['correct'])) {
                $score += (int) $q['points'];
            }
        }
        if ($errors) {
            $this->back($errors, 'Correction incomplète : attribuez une note à chaque réponse rédigée (demi-points acceptés).');
        }
        $percent = $max ? round($score * 100 / $max, 2) : 0;
        $passed = $percent >= (int) $r['pass_mark'];
        $wasGraded = $r['status'] === 'graded';
        Database::transaction(function () use ($r, $responses, $score, $max, $percent, $passed) {
            Database::update('results', [
                'responses' => json_encode($responses, JSON_UNESCAPED_UNICODE), 'score' => $score, 'max_score' => $max, 'percent' => $percent,
                'passed' => $passed ? 1 : 0, 'status' => 'graded', 'feedback' => mb_substr(trim((string) input('feedback', '')), 0, 5000) ?: null,
                'grader_id' => Auth::id(), 'graded_at' => now(),
            ], 'id = :id', ['id' => $r['id']]);
            $enr = LearningService::enrollmentForModule((int) $r['user_id'], (int) $r['module_id']);
            if ($enr) {
                LearningService::refreshProgress((int) $enr['id']);
            }
        });
        Audit::log($wasGraded ? 'result.regraded' : 'result.graded', 'result', (int) $r['id'], ['percent' => $percent]);
        NotificationService::notify((int) $r['user_id'], 'result.graded', 'Copie corrigée', 'Votre copie de « ' . $r['title'] . ' » est corrigée : ' . LearningService::onScale($percent, (int) $r['grading_scale']) . ($passed ? ', évaluation validée.' : '.'), '/espace/resultats');
        $this->redirect('/admin/corrections', 'Correction enregistrée. L\'étudiant a été informé de sa note.');
    }

    public function results(): void
    {
        $assessment = ctype_digit((string) ($_GET['evaluation'] ?? '')) ? (int) $_GET['evaluation'] : 0;
        $list = Database::all('SELECT a.id, a.title, m.number FROM assessments a JOIN modules m ON m.id = a.module_id WHERE ' . Scope::moduleSql('a.module_id') . ' AND EXISTS (SELECT 1 FROM results r WHERE r.assessment_id = a.id) ORDER BY m.number, a.id');
        $rows = Database::all('SELECT r.id, r.attempt, r.percent, r.passed, r.status, r.submitted_at, a.title, a.grading_scale, a.pass_mark, m.number, u.first_name, u.last_name
            FROM results r JOIN assessments a ON a.id = r.assessment_id JOIN modules m ON m.id = a.module_id JOIN users u ON u.id = r.user_id
            WHERE ' . Scope::moduleSql('a.module_id') . ($assessment ? ' AND a.id = ' . $assessment : '') . ' ORDER BY r.submitted_at DESC LIMIT 500');
        $graded = array_filter($rows, fn ($x) => $x['status'] === 'graded');
        $stats = [
            'papers' => count($rows), 'pending' => count($rows) - count($graded),
            'average' => $graded ? round(array_sum(array_column($graded, 'percent')) / count($graded), 1) : null,
            'pass_rate' => $graded ? round(count(array_filter($graded, fn ($x) => $x['passed'])) * 100 / count($graded)) : null,
        ];
        $this->view('admin/results', ['rows' => $rows, 'list' => $list, 'assessment' => $assessment, 'stats' => $stats, 'pageTitle' => 'Résultats'], 'dashboard');
    }

    private function result(string $id): array
    {
        $r = Database::one('SELECT r.*, a.title, a.kind, a.pass_mark, a.grading_scale, a.module_id, m.number, m.title AS module, u.first_name, u.last_name, CONCAT(g.first_name, " ", g.last_name) AS grader
            FROM results r JOIN assessments a ON a.id = r.assessment_id JOIN modules m ON m.id = a.module_id JOIN users u ON u.id = r.user_id LEFT JOIN users g ON g.id = r.grader_id WHERE r.id = ?', [$this->int($id)]);
        $this->notFoundUnless($r);
        Scope::assertModule((int) $r['module_id']);
        return $r;
    }
}
