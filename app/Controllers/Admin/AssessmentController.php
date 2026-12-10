<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Validator;
use App\Services\NotificationService;
use App\Services\Scope;
use App\Services\Workflow;

/**
 * Assessments: multiple-choice (auto-corrected), open questions, case studies and practical exercises
 * (corrected by the trainer), midterm and final exams. Publication follows the validation workflow.
 */
final class AssessmentController extends Controller
{
    private const LABELS = [
        'module_id' => 'Module', 'title' => 'Intitulé', 'kind' => 'Type', 'pass_mark' => 'Seuil de réussite', 'grading_scale' => 'Barème',
        'duration_minutes' => 'Durée', 'max_attempts' => 'Tentatives', 'opens_at' => 'Ouverture', 'closes_at' => 'Clôture', 'instructions' => 'Consignes',
    ];

    public function index(): void
    {
        $module = ctype_digit((string) ($_GET['module'] ?? '')) ? (int) $_GET['module'] : 0;
        $rows = Database::all('SELECT a.*, m.number, m.title AS module,
                (SELECT COUNT(*) FROM questions q WHERE q.assessment_id = a.id) AS questions,
                (SELECT COUNT(*) FROM results r WHERE r.assessment_id = a.id) AS attempts,
                (SELECT COUNT(*) FROM results r WHERE r.assessment_id = a.id AND r.status = "pending_review") AS to_grade,
                (SELECT ROUND(AVG(r.percent),1) FROM results r WHERE r.assessment_id = a.id AND r.status = "graded") AS avg_percent
            FROM assessments a JOIN modules m ON m.id = a.module_id WHERE ' . Scope::moduleSql('a.module_id') . ($module ? ' AND a.module_id = ' . $module : '') . ' ORDER BY a.status = "archived", m.number, a.id');
        $this->view('admin/assessments', ['rows' => $rows, 'modules' => $this->modules(), 'module' => $module, 'pageTitle' => 'Évaluations'], 'dashboard');
    }

    public function store(): void
    {
        $d = $this->validated();
        $module = Database::one('SELECT id, is_demo FROM modules WHERE id = ?', [$d['module_id']]);
        $id = Database::transaction(function () use ($d, $module) {
            $id = Database::insert('assessments', $d + ['status' => 'draft', 'is_demo' => (int) $module['is_demo'], 'created_by' => Auth::id(), 'created_at' => now()]);
            Workflow::log('assessment', $id, 'created', null, 'draft');
            return $id;
        });
        Audit::log('assessment.created', 'assessment', $id);
        $this->redirect('/admin/evaluations/' . $id, 'Évaluation créée en brouillon. Ajoutez les questions puis soumettez-la à validation.');
    }

    public function edit(string $id): void
    {
        $a = Database::one('SELECT a.*, m.number, m.title AS module FROM assessments a JOIN modules m ON m.id = a.module_id WHERE a.id = ?', [$this->int($id)]);
        $this->notFoundUnless($a);
        Scope::assertModule((int) $a['module_id']);
        $questions = Database::all('SELECT * FROM questions WHERE assessment_id = ? ORDER BY position, id', [$a['id']]);
        foreach ($questions as &$q) {
            $q['answers'] = Database::all('SELECT * FROM answers WHERE question_id = ? ORDER BY position, id', [$q['id']]);
        }
        unset($q);
        $this->view('admin/assessment', [
            'a' => $a, 'questions' => $questions, 'modules' => $this->modules(),
            'submissions' => (int) Database::value('SELECT COUNT(*) FROM results WHERE assessment_id = ?', [$a['id']]),
            'actions' => Workflow::available('assessment', $a), 'history' => Workflow::history('assessment', (int) $a['id']),
            'resources' => ResourceController::listFor('assessment', (int) $a['id']),
            'canEdit' => Workflow::canEdit('assessment', $a) && !Workflow::isLocked($a),
            'pageTitle' => $a['title'],
        ], 'dashboard');
    }

    public function update(string $id): void
    {
        $a = $this->editable($id);
        $d = $this->validated();
        Database::transaction(function () use ($a, $d) {
            Database::update('assessments', $d + ['updated_at' => now()], 'id = :id', ['id' => $a['id']]);
            Workflow::recordEdit('assessment', (int) $a['id'], $a, $d);
        });
        Audit::log('assessment.updated', 'assessment', (int) $a['id']);
        if ($a['status'] === 'published') {
            $changed = [];
            foreach (['opens_at' => 'ouverture', 'closes_at' => 'clôture', 'duration_minutes' => 'durée', 'max_attempts' => 'tentatives', 'pass_mark' => 'seuil', 'instructions' => 'consignes', 'title' => 'intitulé'] as $k => $label) {
                if ((string) $a[$k] !== (string) ($d[$k] ?? '')) {
                    $changed[] = $label;
                }
            }
            if ($changed) {
                NotificationService::many(NotificationService::studentsOfModule((int) $d['module_id']), 'assessment.updated', 'Évaluation modifiée', 'Modifications sur « ' . $d['title'] . ' » : ' . implode(', ', $changed) . '.', '/espace/evaluations');
            }
        }
        $this->redirect('/admin/evaluations/' . $a['id'], 'Évaluation enregistrée.');
    }

    public function storeQuestion(string $id): void
    {
        $a = $this->editable($id);
        $aid = (int) $a['id'];
        $body = trim((string) input('body', ''));
        $type = in_array(input('type'), ['single', 'multiple', 'open', 'practical'], true) ? (string) input('type') : 'single';
        $choice = in_array($type, ['single', 'multiple'], true);
        $answers = $choice ? array_values(array_filter(array_map('trim', (array) ($_POST['answers'] ?? [])), fn ($x) => $x !== '')) : [];
        $correct = array_map('intval', (array) ($_POST['correct'] ?? []));
        $errors = [];
        if ($body === '') {
            $errors['body'] = 'Saisissez l\'énoncé.';
        }
        $validCorrect = [];
        if ($choice) {
            if (count($answers) < 2) {
                $errors['answers'] = 'Au moins deux propositions sont nécessaires.';
            }
            $validCorrect = array_values(array_filter($correct, fn ($i) => isset($answers[$i])));
            if (!$validCorrect) {
                $errors['correct'] = 'Indiquez la ou les bonnes réponses.';
            } elseif ($type === 'single' && count($validCorrect) > 1) {
                $errors['correct'] = 'Une question à choix unique n\'admet qu\'une bonne réponse.';
            }
        }
        $points = (int) input('points', 1);
        if ($points < 1 || $points > 100) {
            $errors['points'] = 'Entre 1 et 100 points.';
        }
        if ($errors) {
            $this->back($errors, 'Question non enregistrée.');
        }
        Database::transaction(function () use ($aid, $body, $type, $answers, $validCorrect, $points) {
            $pos = (int) Database::value('SELECT COALESCE(MAX(position),0)+1 FROM questions WHERE assessment_id = ?', [$aid]);
            $qid = Database::insert('questions', [
                'assessment_id' => $aid, 'body' => mb_substr($body, 0, 5000), 'type' => $type, 'points' => $points,
                'explanation' => mb_substr(trim((string) input('explanation', '')), 0, 2000) ?: null,
                'guidance' => mb_substr(trim((string) input('guidance', '')), 0, 5000) ?: null, 'position' => $pos,
            ]);
            foreach ($answers as $i => $text) {
                Database::insert('answers', ['question_id' => $qid, 'body' => mb_substr($text, 0, 500), 'is_correct' => in_array($i, $validCorrect, true) ? 1 : 0, 'position' => $i]);
            }
            Audit::log('question.created', 'question', $qid);
        });
        $this->redirect('/admin/evaluations/' . $aid . '#questions', 'Question ajoutée.');
    }

    public function deleteQuestion(string $id): void
    {
        $q = Database::one('SELECT * FROM questions WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($q);
        $a = $this->editable((string) $q['assessment_id']);
        if (Database::value('SELECT COUNT(*) FROM results WHERE assessment_id = ?', [$a['id']])) {
            $this->redirect('/admin/evaluations/' . $a['id'], 'Des copies ont déjà été remises : supprimer une question fausserait leur note. Créez plutôt une nouvelle évaluation.', 'error');
        }
        Database::query('DELETE FROM questions WHERE id = ?', [$q['id']]);
        Audit::log('question.deleted', 'question', (int) $q['id']);
        $this->redirect('/admin/evaluations/' . $a['id'] . '#questions', 'Question supprimée.');
    }

    private function editable(string $id): array
    {
        $a = Workflow::row('assessment', $this->int($id));
        if (!Workflow::canEdit('assessment', $a)) {
            throw new HttpException(403, 'Cette évaluation ne relève pas de vos modules.');
        }
        if (Workflow::isLocked($a)) {
            $this->redirect('/admin/evaluations/' . $a['id'], 'Évaluation en validation ou publiée : la direction académique doit la rouvrir avant toute modification.', 'error');
        }
        return $a;
    }

    private function modules(): array
    {
        return Database::all('SELECT id, number, title FROM modules WHERE status <> "archived" AND ' . Scope::moduleSql('id') . ' ORDER BY number');
    }

    private function validated(): array
    {
        $v = Validator::make($_POST, [
            'module_id' => 'required|integer', 'title' => 'required|max:190', 'kind' => 'required|in:' . implode(',', array_keys(ASSESSMENT_KINDS)),
            'pass_mark' => 'required|integer', 'grading_scale' => 'required|integer', 'duration_minutes' => 'required|integer', 'max_attempts' => 'required|integer',
            'opens_at' => 'max:20', 'closes_at' => 'max:20', 'instructions' => 'max:5000',
        ], self::LABELS);
        $errors = $v->errors();
        $d = $v->validated();
        $dt = function (?string $raw, string $field) use (&$errors): ?string {
            $raw = trim((string) $raw);
            if ($raw === '') {
                return null;
            }
            $x = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw);
            if (!$x) {
                $errors[$field] = 'Date et heure invalides.';
                return null;
            }
            return $x->format('Y-m-d H:i:s');
        };
        $opens = $dt($d['opens_at'] ?? null, 'opens_at');
        $closes = $dt($d['closes_at'] ?? null, 'closes_at');
        if (!$errors) {
            if ($d['pass_mark'] < 1 || $d['pass_mark'] > 100) $errors['pass_mark'] = 'Entre 1 et 100.';
            if (!in_array((int) $d['grading_scale'], [10, 20, 100], true)) $errors['grading_scale'] = 'Barème sur 10, 20 ou 100.';
            if ($d['duration_minutes'] < 5 || $d['duration_minutes'] > 480) $errors['duration_minutes'] = 'Entre 5 et 480 minutes.';
            if ($d['max_attempts'] < 1 || $d['max_attempts'] > 10) $errors['max_attempts'] = 'Entre 1 et 10.';
            if (!Database::value('SELECT 1 FROM modules WHERE id = ?', [(int) $d['module_id']])) $errors['module_id'] = 'Module inconnu.';
            elseif (!Scope::canModule((int) $d['module_id'])) $errors['module_id'] = 'Ce module ne vous est pas attribué.';
            if ($opens && $closes && $closes <= $opens) $errors['closes_at'] = 'La clôture doit suivre l\'ouverture.';
        }
        if ($errors) {
            $this->back($errors, 'Évaluation non enregistrée : ' . reset($errors));
        }
        return [
            'module_id' => (int) $d['module_id'], 'title' => $d['title'], 'kind' => $d['kind'],
            'instructions' => ($d['instructions'] ?? '') !== '' ? $d['instructions'] : null,
            'pass_mark' => (int) $d['pass_mark'], 'grading_scale' => (int) $d['grading_scale'], 'duration_minutes' => (int) $d['duration_minutes'],
            'max_attempts' => (int) $d['max_attempts'], 'opens_at' => $opens, 'closes_at' => $closes,
        ];
    }
}
