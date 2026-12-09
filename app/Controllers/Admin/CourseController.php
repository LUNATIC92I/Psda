<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Validator;
use App\Support\HtmlSanitizer;

final class CourseController extends Controller
{
    public function index(): void
    {
        $courses = Database::all('SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ("active","completed")) AS learners FROM courses c ORDER BY c.position');
        foreach ($courses as &$c) {
            $c['modules'] = Database::all('SELECT m.id, m.number, m.title, cm.is_mandatory FROM course_modules cm JOIN modules m ON m.id = cm.module_id WHERE cm.course_id = ? ORDER BY cm.position', [$c['id']]);
        }
        unset($c);
        $modules = Database::all('SELECT m.*, CONCAT(u.first_name, " ", u.last_name) AS trainer, (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id) AS lessons FROM modules m LEFT JOIN trainers t ON t.id = m.trainer_id LEFT JOIN users u ON u.id = t.user_id ORDER BY m.number');
        $trainers = $this->trainers();
        $this->view('admin/courses', compact('courses', 'modules', 'trainers') + ['pageTitle' => 'Formations et modules'], 'dashboard');
    }

    public function updateCourse(string $id): void
    {
        $cid = $this->int($id);
        $c = Database::one('SELECT * FROM courses WHERE id = ?', [$cid]);
        $this->notFoundUnless($c);
        $v = Validator::make($_POST, ['title' => 'required|max:190', 'summary' => 'required|max:2000', 'status' => 'required|in:draft,published'], ['title' => 'Intitulé', 'summary' => 'Présentation']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Formulaire incomplet.');
        }
        $d = $v->validated();
        Database::update('courses', ['title' => $d['title'], 'summary' => $d['summary'], 'status' => $d['status'], 'updated_at' => now()], 'id = :id', ['id' => $cid]);
        Audit::log('course.updated', 'course', $cid, ['status' => $d['status']]);
        $this->redirect('/admin/formations', 'Formation mise à jour.');
    }

    public function module(string $id): void
    {
        $m = Database::one('SELECT * FROM modules WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($m);
        $lessons = Database::all('SELECT * FROM lessons WHERE module_id = ? ORDER BY position, id', [$m['id']]);
        $trainers = $this->trainers();
        $edit = isset($_GET['lecon']) && ctype_digit((string) $_GET['lecon']) ? Database::one('SELECT * FROM lessons WHERE id = ? AND module_id = ?', [(int) $_GET['lecon'], $m['id']]) : null;
        $this->view('admin/module', compact('m', 'lessons', 'trainers', 'edit') + ['pageTitle' => 'Module ' . $m['number']], 'dashboard');
    }

    public function createModule(): void
    {
        $d = $this->validateModule();
        $next = (int) Database::value('SELECT COALESCE(MAX(number), 0) + 1 FROM modules');
        $slug = $this->slug($d['title']);
        $id = Database::insert('modules', $d + ['slug' => $slug, 'number' => $next, 'status' => 'draft', 'created_at' => now()]);
        Audit::log('module.created', 'module', $id);
        $this->redirect('/admin/modules/' . $id, 'Module créé en brouillon. Ajoutez ses chapitres puis publiez-le.');
    }

    public function updateModule(string $id): void
    {
        $mid = $this->int($id);
        $this->notFoundUnless(Database::value('SELECT 1 FROM modules WHERE id = ?', [$mid]));
        $d = $this->validateModule();
        $d['status'] = input('status') === 'published' ? 'published' : 'draft';
        Database::update('modules', $d + ['updated_at' => now()], 'id = :id', ['id' => $mid]);
        Audit::log('module.updated', 'module', $mid, ['status' => $d['status']]);
        $this->redirect('/admin/modules/' . $mid, 'Module enregistré.');
    }

    public function storeLesson(string $id): void
    {
        $mid = $this->int($id);
        $this->notFoundUnless(Database::value('SELECT 1 FROM modules WHERE id = ?', [$mid]));
        $d = $this->validateLesson();
        $d['position'] = (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?', [$mid]);
        $lid = Database::insert('lessons', $d + ['module_id' => $mid, 'created_at' => now()]);
        Audit::log('lesson.created', 'lesson', $lid);
        $this->redirect('/admin/modules/' . $mid, 'Chapitre ajouté.');
    }

    public function updateLesson(string $id): void
    {
        $lid = $this->int($id);
        $l = Database::one('SELECT * FROM lessons WHERE id = ?', [$lid]);
        $this->notFoundUnless($l);
        $d = $this->validateLesson();
        Database::update('lessons', $d + ['updated_at' => now()], 'id = :id', ['id' => $lid]);
        Audit::log('lesson.updated', 'lesson', $lid);
        $this->redirect('/admin/modules/' . $l['module_id'], 'Chapitre enregistré.');
    }

    public function deleteLesson(string $id): void
    {
        $lid = $this->int($id);
        $l = Database::one('SELECT * FROM lessons WHERE id = ?', [$lid]);
        $this->notFoundUnless($l);
        Database::query('DELETE FROM lessons WHERE id = ?', [$lid]);
        Audit::log('lesson.deleted', 'lesson', $lid, ['title' => $l['title']]);
        $this->redirect('/admin/modules/' . $l['module_id'], 'Chapitre supprimé.');
    }

    public function sessions(): void
    {
        $rows = Database::all('SELECT s.*, c.title AS course, m.title AS module, CONCAT(u.first_name, " ", u.last_name) AS trainer FROM course_sessions s JOIN courses c ON c.id = s.course_id LEFT JOIN modules m ON m.id = s.module_id LEFT JOIN trainers t ON t.id = s.trainer_id LEFT JOIN users u ON u.id = t.user_id WHERE s.ends_at >= ? ORDER BY s.starts_at LIMIT 200', [date('Y-m-d', strtotime('-30 days'))]);
        $courses = Database::all('SELECT id, title FROM courses ORDER BY position');
        $modules = Database::all('SELECT id, number, title FROM modules ORDER BY number');
        $trainers = $this->trainers();
        $this->view('admin/sessions', compact('rows', 'courses', 'modules', 'trainers') + ['pageTitle' => 'Calendrier'], 'dashboard');
    }

    public function storeSession(): void
    {
        $v = Validator::make($_POST, ['course_id' => 'required|integer', 'title' => 'required|max:190', 'kind' => 'required|in:lecture,workshop,exercise,exam,ceremony', 'date' => 'required|date', 'start' => 'required', 'end' => 'required', 'location' => 'required|max:190'], ['course_id' => 'Formation', 'title' => 'Intitulé', 'kind' => 'Nature', 'start' => 'Début', 'end' => 'Fin', 'location' => 'Lieu']);
        $errors = $v->errors();
        $d = $v->validated();
        $starts = $ends = null;
        if (!$errors) {
            $starts = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['start']);
            $ends = \DateTimeImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['end']);
            if (!$starts || !$ends || $ends <= $starts) {
                $errors['end'] = 'L\'heure de fin doit suivre l\'heure de début.';
            }
        }
        if ($errors) {
            $this->back($errors, 'Séance non enregistrée.');
        }
        $id = Database::insert('course_sessions', [
            'course_id' => (int) $d['course_id'],
            'module_id' => ctype_digit((string) input('module_id', '')) ? (int) input('module_id') : null,
            'trainer_id' => ctype_digit((string) input('trainer_id', '')) ? (int) input('trainer_id') : null,
            'title' => $d['title'], 'kind' => $d['kind'], 'starts_at' => $starts->format('Y-m-d H:i:s'), 'ends_at' => $ends->format('Y-m-d H:i:s'), 'location' => $d['location'], 'created_at' => now(),
        ]);
        Audit::log('session.created', 'course_session', $id);
        $this->redirect('/admin/calendrier', 'Séance ajoutée au calendrier.');
    }

    public function deleteSession(string $id): void
    {
        $sid = $this->int($id);
        Database::query('DELETE FROM course_sessions WHERE id = ?', [$sid]);
        Audit::log('session.deleted', 'course_session', $sid);
        $this->redirect('/admin/calendrier', 'Séance retirée.');
    }

    private function trainers(): array
    {
        return Database::all('SELECT t.id, CONCAT(u.first_name, " ", u.last_name) AS name FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.status = "active" ORDER BY u.last_name');
    }

    private function validateModule(): array
    {
        $v = Validator::make($_POST, [
            'title' => 'required|max:190', 'department' => 'required|in:security,protocol', 'summary' => 'required|max:2000',
            'objectives' => 'required', 'skills' => 'required', 'prerequisites' => 'required', 'materials' => 'required', 'evaluation' => 'required',
            'duration_hours' => 'required|integer', 'duration_weeks' => 'required|integer',
        ], ['title' => 'Intitulé', 'department' => 'Département', 'summary' => 'Présentation', 'objectives' => 'Objectifs', 'skills' => 'Compétences', 'prerequisites' => 'Prérequis', 'materials' => 'Supports', 'evaluation' => 'Évaluation', 'duration_hours' => 'Volume horaire', 'duration_weeks' => 'Durée en semaines']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Formulaire incomplet.');
        }
        $d = $v->validated();
        foreach (['objectives', 'skills', 'prerequisites', 'materials'] as $k) {
            $d[$k] = implode("\n", array_filter(array_map('trim', explode("\n", str_replace("\r", '', $d[$k])))));
        }
        $d['duration_hours'] = (int) $d['duration_hours'];
        $d['duration_weeks'] = (int) $d['duration_weeks'];
        $d['restricted_note'] = mb_substr(trim((string) input('restricted_note', '')), 0, 255) ?: null;
        $d['trainer_id'] = ctype_digit((string) input('trainer_id', '')) ? (int) input('trainer_id') : null;
        return $d;
    }

    private function validateLesson(): array
    {
        $v = Validator::make($_POST, ['title' => 'required|max:190', 'type' => 'required|in:text,video', 'duration_minutes' => 'required|integer'], ['title' => 'Titre', 'type' => 'Format', 'duration_minutes' => 'Durée']);
        $errors = $v->errors();
        $video = trim((string) input('video_url', ''));
        if ($video !== '' && !preg_match('#^https://#', $video)) {
            $errors['video_url'] = 'L\'adresse vidéo doit commencer par https://';
        }
        if ($errors) {
            $this->back($errors, 'Chapitre non enregistré.');
        }
        $d = $v->validated();
        return [
            'title' => $d['title'], 'type' => $d['type'], 'duration_minutes' => (int) $d['duration_minutes'],
            'body' => HtmlSanitizer::clean((string) input('body', '')),
            'video_url' => $video ?: null,
            'is_restricted' => input('is_restricted') ? 1 : 0,
            'status' => input('status') === 'published' ? 'published' : 'draft',
        ];
    }

    private function slug(string $title): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $title) ?: 'module'), '-')) ?: 'module';
        $slug = $base;
        $i = 2;
        while (Database::value('SELECT 1 FROM modules WHERE slug = ?', [$slug])) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }
}
