<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Upload;
use App\Core\Validator;
use App\Services\Scope;
use App\Services\Workflow;
use App\Support\HtmlSanitizer;

/**
 * Modules, chapters and lessons. Trainers work only inside the modules assigned to them (Scope);
 * validated or published content is locked for them until the academic direction reopens it.
 */
final class CourseController extends Controller
{
    private const DEPARTMENTS = 'security,protocol,joint,general';

    public function module(string $id): void
    {
        $m = Database::one('SELECT * FROM modules WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($m);
        Scope::assertModule((int) $m['id']);
        $mid = (int) $m['id'];
        $chapters = Database::all('SELECT * FROM chapters WHERE module_id = ? ORDER BY position, id', [$mid]);
        $lessons = Database::all('SELECT l.*, (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.lesson_id = l.id) AS readers FROM lessons l WHERE l.module_id = ? ORDER BY l.position, l.id', [$mid]);
        $byChapter = [];
        foreach ($lessons as $l) {
            $byChapter[(int) $l['chapter_id']][] = $l;
        }
        foreach ($chapters as &$ch) {
            $ch['actions'] = Workflow::available('chapter', $ch);
            $ch['locked'] = Workflow::isLocked($ch);
        }
        unset($ch);
        $courses = Database::all('SELECT c.id, c.title, c.code FROM course_modules cm JOIN courses c ON c.id = cm.course_id WHERE cm.module_id = ? ORDER BY c.position', [$mid]);
        $units = $courses ? Database::all('SELECT u.id, u.code, u.title, c.code AS course FROM teaching_units u JOIN courses c ON c.id = u.course_id WHERE u.course_id IN (' . implode(',', array_map('intval', array_column($courses, 'id'))) . ') ORDER BY c.position, u.position') : [];
        $coTrainers = array_map('intval', array_column(Database::all('SELECT trainer_id FROM module_trainers WHERE module_id = ?', [$mid]), 'trainer_id'));
        $assessments = Database::all('SELECT a.*, (SELECT COUNT(*) FROM questions q WHERE q.assessment_id = a.id) AS questions FROM assessments a WHERE a.module_id = ? ORDER BY a.id', [$mid]);
        $this->view('admin/module', [
            'm' => $m, 'chapters' => $chapters, 'byChapter' => $byChapter, 'courses' => $courses, 'units' => $units,
            'trainers' => ProgrammeController::trainers(), 'coTrainers' => $coTrainers, 'assessments' => $assessments,
            'actions' => Workflow::available('module', $m), 'history' => Workflow::history('module', $mid),
            'resources' => ResourceController::listFor('module', $mid),
            'canEdit' => Workflow::canEdit('module', $m) && !Workflow::isLocked($m),
            'canAuthor' => Workflow::canEdit('lesson', ['module_id' => $mid]),
            'canAssign' => Scope::all(),
            'pageTitle' => 'Module ' . $m['number'],
        ], 'dashboard');
    }

    public function createModule(): void
    {
        if (!Scope::all()) {
            throw new HttpException(403, 'La création de modules relève de la direction académique.');
        }
        $d = $this->validateModule(true);
        $d['slug'] = ProgrammeController::uniqueSlug('modules', $d['title']);
        $d['number'] = (int) Database::value('SELECT COALESCE(MAX(number), 0) + 1 FROM modules');
        $id = Database::transaction(function () use ($d) {
            $id = Database::insert('modules', $d + ['status' => 'draft', 'created_by' => Auth::id(), 'created_at' => now()]);
            Workflow::log('module', $id, 'created', null, 'draft');
            return $id;
        });
        Audit::log('module.created', 'module', $id);
        $this->redirect('/admin/modules/' . $id, 'Module créé en brouillon. Ajoutez ses chapitres et leçons puis soumettez-le à validation.');
    }

    public function updateModule(string $id): void
    {
        $m = $this->editableModule($id);
        $d = $this->validateModule(Scope::all());
        Database::transaction(function () use ($m, $d) {
            Database::update('modules', $d + ['updated_at' => now()], 'id = :id', ['id' => $m['id']]);
            Workflow::recordEdit('module', (int) $m['id'], $m, $d);
            if (Scope::all()) {
                $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['co_trainers'] ?? [])))));
                Database::query('DELETE FROM module_trainers WHERE module_id = ?', [$m['id']]);
                foreach ($ids as $tid) {
                    if ($tid !== (int) ($d['trainer_id'] ?? 0) && Database::value('SELECT 1 FROM trainers WHERE id = ?', [$tid])) {
                        Database::insert('module_trainers', ['module_id' => $m['id'], 'trainer_id' => $tid]);
                    }
                }
            }
        });
        Audit::log('module.updated', 'module', (int) $m['id']);
        $this->redirect('/admin/modules/' . $m['id'], 'Fiche du module enregistrée.');
    }

    /* Chapters */

    public function storeChapter(string $id): void
    {
        $m = $this->authorModule((int) $this->int($id));
        $d = $this->chapterData();
        $cid = Database::transaction(function () use ($m, $d) {
            $cid = Database::insert('chapters', $d + [
                'module_id' => $m['id'], 'status' => 'draft', 'is_demo' => (int) $m['is_demo'], 'created_by' => Auth::id(), 'created_at' => now(),
                'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM chapters WHERE module_id = ?', [$m['id']]),
            ]);
            Workflow::log('chapter', $cid, 'created', null, 'draft');
            return $cid;
        });
        Audit::log('chapter.created', 'chapter', $cid);
        $this->redirect('/admin/modules/' . $m['id'] . '#chapitre-' . $cid, 'Chapitre créé en brouillon.');
    }

    public function updateChapter(string $id): void
    {
        $ch = $this->editable('chapter', $id);
        $d = $this->chapterData();
        Database::update('chapters', $d + ['updated_at' => now()], 'id = :id', ['id' => $ch['id']]);
        Workflow::recordEdit('chapter', (int) $ch['id'], $ch, $d);
        $this->redirect('/admin/modules/' . $ch['module_id'] . '#chapitre-' . $ch['id'], 'Chapitre enregistré.');
    }

    public function deleteChapter(string $id): void
    {
        $ch = $this->editable('chapter', $id);
        Database::transaction(function () use ($ch) {
            Database::query('UPDATE lessons SET chapter_id = NULL WHERE chapter_id = ?', [$ch['id']]);
            Database::query('DELETE FROM chapters WHERE id = ?', [$ch['id']]);
            Workflow::log('chapter', (int) $ch['id'], 'deleted', $ch['status'], null, $ch['title']);
        });
        Audit::log('chapter.deleted', 'chapter', (int) $ch['id'], ['title' => $ch['title']]);
        $this->redirect('/admin/modules/' . $ch['module_id'], 'Chapitre supprimé. Ses leçons sont conservées hors chapitre.');
    }

    public function moveChapter(string $id): void
    {
        $ch = Database::one('SELECT * FROM chapters WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($ch);
        $this->authorModule((int) $ch['module_id']);
        $order = ProgrammeController::move(array_map('intval', array_column(Database::all('SELECT id FROM chapters WHERE module_id = ? ORDER BY position, id', [$ch['module_id']]), 'id')), (int) $ch['id'], (string) input('dir'));
        $this->reorder('chapters', $order);
        $this->redirect('/admin/modules/' . $ch['module_id'] . '#chapitre-' . $ch['id'], 'Ordre des chapitres mis à jour.');
    }

    /* Lessons */

    public function storeLesson(string $id): void
    {
        $m = $this->authorModule((int) $this->int($id));
        $v = Validator::make($_POST, ['title' => 'required|max:190', 'kind' => 'required|in:' . implode(',', array_keys(LESSON_KINDS))], ['title' => 'Titre', 'kind' => 'Nature']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Leçon non créée.');
        }
        $d = $v->validated();
        $chapter = $this->chapterOf((int) $m['id']);
        $lid = Database::transaction(function () use ($m, $d, $chapter) {
            $lid = Database::insert('lessons', [
                'module_id' => $m['id'], 'chapter_id' => $chapter, 'title' => $d['title'], 'kind' => $d['kind'], 'type' => 'text', 'body' => '',
                'duration_minutes' => 45, 'status' => 'draft', 'is_demo' => (int) $m['is_demo'], 'created_by' => Auth::id(), 'created_at' => now(),
                'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?', [$m['id']]),
            ]);
            Workflow::log('lesson', $lid, 'created', null, 'draft');
            return $lid;
        });
        Audit::log('lesson.created', 'lesson', $lid);
        $this->redirect('/admin/lecons/' . $lid, 'Leçon créée en brouillon. Rédigez son contenu.');
    }

    public function editLesson(string $id): void
    {
        $l = Database::one('SELECT l.*, m.title AS module_title, m.number AS module_number, m.is_demo AS module_demo FROM lessons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?', [$this->int($id)]);
        $this->notFoundUnless($l);
        Scope::assertModule((int) $l['module_id']);
        $this->view('admin/lesson', [
            'l' => $l, 'chapters' => Database::all('SELECT id, title FROM chapters WHERE module_id = ? ORDER BY position, id', [$l['module_id']]),
            'actions' => Workflow::available('lesson', $l), 'history' => Workflow::history('lesson', (int) $l['id']),
            'resources' => ResourceController::listFor('lesson', (int) $l['id']),
            'canEdit' => Workflow::canEdit('lesson', $l) && !Workflow::isLocked($l),
            'pageTitle' => $l['title'],
        ], 'dashboard');
    }

    public function previewLesson(string $id): void
    {
        $l = Database::one('SELECT l.*, m.title AS module_title, m.number AS module_number, m.restricted_note, ch.title AS chapter_title FROM lessons l JOIN modules m ON m.id = l.module_id LEFT JOIN chapters ch ON ch.id = l.chapter_id WHERE l.id = ?', [$this->int($id)]);
        $this->notFoundUnless($l);
        Scope::assertModule((int) $l['module_id']);
        $this->view('admin/lesson-preview', ['l' => $l, 'resources' => ResourceController::listFor('lesson', (int) $l['id']), 'pageTitle' => 'Aperçu · ' . $l['title']], 'dashboard');
    }

    public function updateLesson(string $id): void
    {
        $l = $this->editable('lesson', $id);
        $v = Validator::make($_POST, [
            'title' => 'required|max:190', 'kind' => 'required|in:' . implode(',', array_keys(LESSON_KINDS)), 'type' => 'required|in:text,video',
            'duration_minutes' => 'required|integer',
        ], ['title' => 'Titre', 'kind' => 'Nature', 'type' => 'Format', 'duration_minutes' => 'Durée']);
        $errors = $v->errors();
        $video = trim((string) input('video_url', ''));
        if ($video !== '' && !preg_match('#^https://[^\s<>"]+$#', $video)) {
            $errors['video_url'] = 'L\'adresse vidéo doit commencer par https://';
        }
        $d = $v->validated();
        if (!$errors && ((int) $d['duration_minutes'] < 1 || (int) $d['duration_minutes'] > 1440)) {
            $errors['duration_minutes'] = 'Durée comprise entre 1 et 1440 minutes.';
        }
        $file = $_FILES['pdf'] ?? null;
        $newFile = null;
        if (!$errors && $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $newFile = Upload::store($file, 'lessons', ['application/pdf' => 'pdf'], 20 * 1024 * 1024);
            } catch (\RuntimeException $e) {
                $errors['pdf'] = $e->getMessage();
            }
        }
        if ($errors) {
            $this->back($errors, 'Leçon non enregistrée.');
        }
        $data = [
            'title' => $d['title'], 'kind' => $d['kind'], 'type' => $d['type'], 'duration_minutes' => (int) $d['duration_minutes'],
            'body' => HtmlSanitizer::clean((string) input('body', '')), 'video_url' => $video ?: null,
            'is_restricted' => input('is_restricted') ? 1 : 0, 'chapter_id' => $this->chapterOf((int) $l['module_id']),
        ];
        $old = $l['file_path'];
        if ($newFile) {
            $data['file_path'] = $newFile['path'];
        } elseif (input('remove_pdf') && $old) {
            $data['file_path'] = null;
        }
        Database::transaction(function () use ($l, $data) {
            Database::update('lessons', $data + ['updated_at' => now()], 'id = :id', ['id' => $l['id']]);
            Workflow::recordEdit('lesson', (int) $l['id'], $l, $data);
        });
        if ($old && array_key_exists('file_path', $data) && ($abs = Upload::absolute($old))) {
            @unlink($abs);
        }
        Audit::log('lesson.updated', 'lesson', (int) $l['id']);
        $this->redirect(input('then') === 'preview' ? '/admin/lecons/' . $l['id'] . '/apercu' : '/admin/lecons/' . $l['id'], 'Leçon enregistrée.');
    }

    public function moveLesson(string $id): void
    {
        $l = Database::one('SELECT * FROM lessons WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($l);
        $this->authorModule((int) $l['module_id']);
        $siblings = Database::all('SELECT id FROM lessons WHERE module_id = ? AND ' . ($l['chapter_id'] ? 'chapter_id = ' . (int) $l['chapter_id'] : 'chapter_id IS NULL') . ' ORDER BY position, id', [$l['module_id']]);
        $order = ProgrammeController::move(array_map('intval', array_column($siblings, 'id')), (int) $l['id'], (string) input('dir'));
        // Keep the module-wide ordering consistent: chapters first, in their order, then lessons without chapter.
        $all = Database::all('SELECT l.id, l.chapter_id FROM lessons l LEFT JOIN chapters ch ON ch.id = l.chapter_id WHERE l.module_id = ? ORDER BY ch.id IS NULL, ch.position, ch.id, l.position, l.id', [$l['module_id']]);
        $group = (int) $l['chapter_id'];
        $final = [];
        $inserted = false;
        foreach ($all as $row) {
            if ((int) $row['chapter_id'] === $group) {
                if (!$inserted) {
                    array_push($final, ...$order);
                    $inserted = true;
                }
                continue;
            }
            $final[] = (int) $row['id'];
        }
        $this->reorder('lessons', $final);
        $this->redirect('/admin/modules/' . $l['module_id'] . ($l['chapter_id'] ? '#chapitre-' . $l['chapter_id'] : '#hors-chapitre'), 'Ordre des leçons mis à jour.');
    }

    public function deleteLesson(string $id): void
    {
        $l = $this->editable('lesson', $id);
        Database::transaction(function () use ($l) {
            Database::query('DELETE FROM lessons WHERE id = ?', [$l['id']]);
            Database::query('DELETE FROM resources WHERE owner_type = "lesson" AND owner_id = ?', [$l['id']]);
            Workflow::log('lesson', (int) $l['id'], 'deleted', $l['status'], null, $l['title']);
        });
        Audit::log('lesson.deleted', 'lesson', (int) $l['id'], ['title' => $l['title']]);
        $this->redirect('/admin/modules/' . $l['module_id'], 'Leçon supprimée.');
    }

    public function lessonFile(string $id): void
    {
        $l = Database::one('SELECT * FROM lessons WHERE id = ? AND file_path IS NOT NULL', [$this->int($id)]);
        $this->notFoundUnless($l);
        Scope::assertModule((int) $l['module_id']);
        Upload::stream($l['file_path'], preg_replace('/[^A-Za-z0-9_-]+/', '-', $l['title']) . '.pdf', 'application/pdf');
    }

    /* Helpers */

    private function authorModule(int $mid): array
    {
        $m = Database::one('SELECT * FROM modules WHERE id = ?', [$mid]);
        $this->notFoundUnless($m);
        if (!Workflow::canEdit('lesson', ['module_id' => $mid])) {
            throw new HttpException(403, 'Ce module ne vous est pas attribué.');
        }
        if ($m['status'] === 'archived') {
            $this->redirect('/admin/modules/' . $mid, 'Module archivé : restaurez-le avant de le modifier.', 'error');
        }
        return $m;
    }

    private function editableModule(string $id): array
    {
        return $this->editable('module', $id);
    }

    private function editable(string $entity, string $id): array
    {
        $row = Workflow::row($entity, $this->int($id));
        if (!Workflow::canEdit($entity, $row)) {
            throw new HttpException(403, 'Ce contenu ne relève pas de votre périmètre.');
        }
        if (Workflow::isLocked($row)) {
            $this->redirect(Workflow::link($entity, $row), 'Contenu en validation ou publié : la direction académique doit le rouvrir avant toute modification.', 'error');
        }
        return $row;
    }

    private function chapterOf(int $moduleId): ?int
    {
        $c = (int) input('chapter_id', 0);
        return $c && Database::value('SELECT 1 FROM chapters WHERE id = ? AND module_id = ?', [$c, $moduleId]) ? $c : null;
    }

    private function chapterData(): array
    {
        $v = Validator::make($_POST, ['title' => 'required|max:190', 'summary' => 'max:2000'], ['title' => 'Titre du chapitre', 'summary' => 'Résumé']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Chapitre non enregistré.');
        }
        $d = $v->validated();
        return ['title' => $d['title'], 'summary' => ($d['summary'] ?? '') !== '' ? $d['summary'] : null];
    }

    private function reorder(string $table, array $ids): void
    {
        Database::transaction(function () use ($table, $ids) {
            foreach (array_values($ids) as $i => $id) {
                Database::query('UPDATE ' . $table . ' SET position = ? WHERE id = ?', [$i + 1, $id]);
            }
        });
    }

    private function validateModule(bool $assign): array
    {
        $v = Validator::make($_POST, [
            'title' => 'required|max:190', 'department' => 'required|in:' . self::DEPARTMENTS, 'summary' => 'required|max:2000',
            'objectives' => 'required|max:5000', 'skills' => 'max:5000', 'prerequisites' => 'max:5000', 'materials' => 'max:5000', 'evaluation' => 'max:5000',
            'duration_hours' => 'required|integer', 'duration_weeks' => 'required|integer',
        ], ['title' => 'Intitulé', 'department' => 'Département', 'summary' => 'Présentation', 'objectives' => 'Objectifs', 'skills' => 'Compétences', 'prerequisites' => 'Prérequis', 'materials' => 'Supports', 'evaluation' => 'Évaluation', 'duration_hours' => 'Volume horaire', 'duration_weeks' => 'Durée en semaines']);
        $errors = $v->errors();
        $d = $v->validated();
        if (!$errors && ((int) $d['duration_hours'] < 1 || (int) $d['duration_hours'] > 999 || (int) $d['duration_weeks'] < 1 || (int) $d['duration_weeks'] > 104)) {
            $errors['duration_hours'] = 'Volume entre 1 et 999 heures, durée entre 1 et 104 semaines.';
        }
        if ($errors) {
            $this->back($errors, 'Fiche du module incomplète.');
        }
        foreach (['objectives', 'skills', 'prerequisites', 'materials'] as $k) {
            $d[$k] = implode("\n", array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) $d[$k])))));
        }
        $d['evaluation'] = trim((string) $d['evaluation']);
        $d['duration_hours'] = (int) $d['duration_hours'];
        $d['duration_weeks'] = (int) $d['duration_weeks'];
        $d['restricted_note'] = mb_substr(trim((string) input('restricted_note', '')), 0, 255) ?: null;
        $unit = (int) input('unit_id', 0);
        $d['unit_id'] = $unit && Database::value('SELECT 1 FROM teaching_units WHERE id = ?', [$unit]) ? $unit : null;
        if ($assign) {
            $t = (int) input('trainer_id', 0);
            $d['trainer_id'] = $t && Database::value('SELECT 1 FROM trainers WHERE id = ?', [$t]) ? $t : null;
        }
        return $d;
    }
}
