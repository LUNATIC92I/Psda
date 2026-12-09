<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Validator;

final class AssessmentController extends Controller
{
    private const RULES = ['module_id' => 'required|integer', 'title' => 'required|max:190', 'pass_mark' => 'required|integer', 'duration_minutes' => 'required|integer', 'max_attempts' => 'required|integer'];
    private const LABELS = ['module_id' => 'Module', 'title' => 'Intitulé', 'pass_mark' => 'Seuil de réussite', 'duration_minutes' => 'Durée', 'max_attempts' => 'Tentatives'];

    public function index(): void
    {
        $rows = Database::all('SELECT a.*, m.number, m.title AS module, (SELECT COUNT(*) FROM questions q WHERE q.assessment_id = a.id) AS questions, (SELECT COUNT(*) FROM results r WHERE r.assessment_id = a.id) AS attempts, (SELECT ROUND(AVG(r.percent),1) FROM results r WHERE r.assessment_id = a.id) AS avg_percent FROM assessments a JOIN modules m ON m.id = a.module_id ORDER BY m.number, a.id');
        $modules = Database::all('SELECT id, number, title FROM modules ORDER BY number');
        $this->view('admin/assessments', compact('rows', 'modules') + ['pageTitle' => 'Évaluations'], 'dashboard');
    }

    public function store(): void
    {
        $d = $this->validated();
        $id = Database::insert('assessments', $d + ['status' => 'draft', 'created_at' => now()]);
        Audit::log('assessment.created', 'assessment', $id);
        $this->redirect('/admin/evaluations/' . $id, 'Évaluation créée en brouillon. Ajoutez les questions puis publiez-la.');
    }

    public function edit(string $id): void
    {
        $a = Database::one('SELECT a.*, m.number, m.title AS module FROM assessments a JOIN modules m ON m.id = a.module_id WHERE a.id = ?', [$this->int($id)]);
        $this->notFoundUnless($a);
        $questions = Database::all('SELECT * FROM questions WHERE assessment_id = ? ORDER BY position, id', [$a['id']]);
        foreach ($questions as &$q) {
            $q['answers'] = Database::all('SELECT * FROM answers WHERE question_id = ? ORDER BY position, id', [$q['id']]);
        }
        unset($q);
        $modules = Database::all('SELECT id, number, title FROM modules ORDER BY number');
        $this->view('admin/assessment', compact('a', 'questions', 'modules') + ['pageTitle' => $a['title']], 'dashboard');
    }

    public function update(string $id): void
    {
        $aid = $this->int($id);
        $this->notFoundUnless(Database::value('SELECT 1 FROM assessments WHERE id = ?', [$aid]));
        $d = $this->validated();
        $d['status'] = input('status') === 'published' ? 'published' : 'draft';
        if ($d['status'] === 'published' && !Database::value('SELECT COUNT(*) FROM questions WHERE assessment_id = ?', [$aid])) {
            $this->back(['status' => 'Ajoutez au moins une question avant de publier.'], 'Publication impossible.');
        }
        Database::update('assessments', $d, 'id = :id', ['id' => $aid]);
        Audit::log('assessment.updated', 'assessment', $aid, ['status' => $d['status']]);
        $this->redirect('/admin/evaluations/' . $aid, 'Évaluation enregistrée.');
    }

    public function storeQuestion(string $id): void
    {
        $aid = $this->int($id);
        $this->notFoundUnless(Database::value('SELECT 1 FROM assessments WHERE id = ?', [$aid]));
        $body = trim((string) input('body', ''));
        $type = input('type') === 'multiple' ? 'multiple' : 'single';
        $answers = array_values(array_filter(array_map('trim', (array) ($_POST['answers'] ?? [])), fn ($a) => $a !== ''));
        $correct = array_map('intval', (array) ($_POST['correct'] ?? []));
        $errors = [];
        if ($body === '') {
            $errors['body'] = 'Saisissez l\'énoncé.';
        }
        if (count($answers) < 2) {
            $errors['answers'] = 'Au moins deux propositions sont nécessaires.';
        }
        $validCorrect = array_values(array_filter($correct, fn ($i) => isset($answers[$i])));
        if (!$validCorrect) {
            $errors['correct'] = 'Indiquez la ou les bonnes réponses.';
        } elseif ($type === 'single' && count($validCorrect) > 1) {
            $errors['correct'] = 'Une question à choix unique n\'admet qu\'une bonne réponse.';
        }
        if ($errors) {
            $this->back($errors, 'Question non enregistrée.');
        }
        Database::transaction(function () use ($aid, $body, $type, $answers, $validCorrect) {
            $pos = (int) Database::value('SELECT COALESCE(MAX(position),0)+1 FROM questions WHERE assessment_id = ?', [$aid]);
            $qid = Database::insert('questions', ['assessment_id' => $aid, 'body' => mb_substr($body, 0, 2000), 'type' => $type, 'points' => max(1, min(10, (int) input('points', 1))), 'explanation' => mb_substr((string) input('explanation', ''), 0, 2000) ?: null, 'position' => $pos]);
            foreach ($answers as $i => $text) {
                Database::insert('answers', ['question_id' => $qid, 'body' => mb_substr($text, 0, 500), 'is_correct' => in_array($i, $validCorrect, true) ? 1 : 0, 'position' => $i]);
            }
            Audit::log('question.created', 'question', $qid);
        });
        $this->redirect('/admin/evaluations/' . $aid, 'Question ajoutée.');
    }

    public function deleteQuestion(string $id): void
    {
        $q = Database::one('SELECT * FROM questions WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($q);
        Database::query('DELETE FROM questions WHERE id = ?', [$q['id']]);
        Audit::log('question.deleted', 'question', $q['id']);
        $this->redirect('/admin/evaluations/' . $q['assessment_id'], 'Question supprimée.');
    }

    private function validated(): array
    {
        $v = Validator::make($_POST, self::RULES, self::LABELS);
        $errors = $v->errors();
        $d = $v->validated();
        if (!$errors) {
            if ($d['pass_mark'] < 1 || $d['pass_mark'] > 100) $errors['pass_mark'] = 'Entre 1 et 100.';
            if ($d['duration_minutes'] < 5 || $d['duration_minutes'] > 240) $errors['duration_minutes'] = 'Entre 5 et 240 minutes.';
            if ($d['max_attempts'] < 1 || $d['max_attempts'] > 10) $errors['max_attempts'] = 'Entre 1 et 10.';
            if (!Database::value('SELECT 1 FROM modules WHERE id = ?', [(int) $d['module_id']])) $errors['module_id'] = 'Module inconnu.';
        }
        if ($errors) {
            $this->back($errors, 'Formulaire incomplet.');
        }
        return ['module_id' => (int) $d['module_id'], 'title' => $d['title'], 'instructions' => mb_substr((string) input('instructions', ''), 0, 2000) ?: null, 'pass_mark' => (int) $d['pass_mark'], 'duration_minutes' => (int) $d['duration_minutes'], 'max_attempts' => (int) $d['max_attempts']];
    }
}
