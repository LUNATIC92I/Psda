<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Services\Completeness;
use App\Services\NotificationService;
use App\Services\Scope;
use App\Services\Workflow;

/**
 * Formations (programmes): full record, parcours, teaching units, attached modules and trainers.
 * Creating and editing a formation requires programmes.manage; trainers only see the modules they teach.
 */
final class ProgrammeController extends Controller
{
    private const DEPARTMENTS = ['security' => 'Sécurité', 'protocol' => 'Protocole', 'joint' => 'Commun', 'general' => 'Transversal'];

    public function index(): void
    {
        $courses = Database::all('SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ("active","completed")) AS learners FROM courses c WHERE ' . Scope::courseSql('c.id') . ' ORDER BY c.status = "archived", c.position, c.id');
        foreach ($courses as &$c) {
            $c['completeness'] = Completeness::course($c);
        }
        unset($c);
        $modules = Database::all('SELECT m.*, CONCAT(u.first_name, " ", u.last_name) AS trainer,
                (SELECT COUNT(*) FROM chapters ch WHERE ch.module_id = m.id) AS chapters,
                (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id) AS lessons,
                (SELECT GROUP_CONCAT(c.code ORDER BY c.position SEPARATOR ", ") FROM course_modules cm JOIN courses c ON c.id = cm.course_id WHERE cm.module_id = m.id) AS courses
            FROM modules m LEFT JOIN trainers t ON t.id = m.trainer_id LEFT JOIN users u ON u.id = t.user_id WHERE ' . Scope::moduleSql('m.id') . ' ORDER BY m.status = "archived", m.number');
        $this->view('admin/programmes', [
            'courses' => $courses, 'modules' => $modules, 'trainers' => self::trainers(),
            'deps' => self::DEPARTMENTS, 'pageTitle' => 'Formations et modules',
        ], 'dashboard');
    }

    public function create(): void
    {
        $this->view('admin/programme-form', ['c' => [], 'staff' => self::leads(), 'deps' => self::DEPARTMENTS, 'pageTitle' => 'Nouvelle formation'], 'dashboard');
    }

    public function store(): void
    {
        $d = $this->validated();
        $d['slug'] = self::uniqueSlug('courses', $d['title']);
        $d['code'] = $this->code($d);
        $id = Database::transaction(function () use ($d) {
            $id = Database::insert('courses', $d + [
                'status' => 'draft', 'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM courses'),
                'created_by' => Auth::id(), 'created_at' => now(),
            ]);
            Workflow::log('course', $id, 'created', null, 'draft');
            return $id;
        });
        Audit::log('course.created', 'course', $id, ['title' => $d['title']]);
        NotificationService::many(NotificationService::staffWith('academic.view'), 'course.created', 'Nouvelle formation', 'La formation « ' . $d['title'] . ' » a été créée en brouillon.', '/admin/formations/' . $id, false);
        $this->redirect('/admin/formations/' . $id, 'Formation créée en brouillon. Complétez sa fiche, rattachez ses modules puis soumettez-la à validation.');
    }

    public function show(string $id): void
    {
        $c = Database::one('SELECT c.*, CONCAT(u.first_name, " ", u.last_name) AS lead_name FROM courses c LEFT JOIN users u ON u.id = c.lead_user_id WHERE c.id = ?', [$this->int($id)]);
        $this->notFoundUnless($c);
        if (!Scope::all() && !in_array((int) $c['id'], Scope::courseIds() ?? [], true)) {
            throw new \App\Core\HttpException(403, 'Cette formation ne vous est pas attribuée.');
        }
        $cid = (int) $c['id'];
        $tracks = Database::all('SELECT * FROM tracks WHERE course_id = ? ORDER BY position, id', [$cid]);
        $units = Database::all('SELECT u.*, t.title AS track,
                (SELECT GROUP_CONCAT(m.number ORDER BY m.number SEPARATOR ", ") FROM course_modules cm JOIN modules m ON m.id = cm.module_id WHERE cm.course_id = u.course_id AND cm.unit_id = u.id) AS module_numbers,
                (SELECT COALESCE(SUM(m.duration_hours), 0) FROM course_modules cm JOIN modules m ON m.id = cm.module_id WHERE cm.course_id = u.course_id AND cm.unit_id = u.id) AS module_hours
            FROM teaching_units u LEFT JOIN tracks t ON t.id = u.track_id WHERE u.course_id = ? ORDER BY u.position, u.id', [$cid]);
        $modules = Database::all('SELECT m.*, cm.is_mandatory, cm.position AS course_position, cm.unit_id AS course_unit_id, tu.code AS unit_code, CONCAT(u.first_name, " ", u.last_name) AS trainer,
                (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id) AS lessons
            FROM course_modules cm JOIN modules m ON m.id = cm.module_id LEFT JOIN teaching_units tu ON tu.id = cm.unit_id AND tu.course_id = cm.course_id
            LEFT JOIN trainers t ON t.id = m.trainer_id LEFT JOIN users u ON u.id = t.user_id WHERE cm.course_id = ? ORDER BY cm.position', [$cid]);
        $available = Database::all('SELECT id, number, title, is_demo FROM modules WHERE status <> "archived" AND id NOT IN (SELECT module_id FROM course_modules WHERE course_id = ?) ORDER BY number', [$cid]);
        $assigned = array_map('intval', array_column(Database::all('SELECT trainer_id FROM course_trainers WHERE course_id = ?', [$cid]), 'trainer_id'));
        $this->view('admin/programme', [
            'c' => $c, 'tracks' => $tracks, 'units' => $units, 'modules' => $modules, 'available' => $available,
            'trainers' => self::trainers(), 'assigned' => $assigned, 'staff' => self::leads(), 'deps' => self::DEPARTMENTS,
            'completeness' => Completeness::course($c),
            'actions' => Workflow::available('course', $c), 'history' => Workflow::history('course', $cid),
            'resources' => ResourceController::listFor('course', $cid),
            'canEdit' => Auth::can('programmes.manage') && !Workflow::isLocked($c),
            'pageTitle' => $c['title'],
        ], 'dashboard');
    }

    public function update(string $id): void
    {
        $c = $this->editable($id);
        $d = $this->validated();
        Database::transaction(function () use ($c, $d) {
            Database::update('courses', $d + ['updated_at' => now()], 'id = :id', ['id' => $c['id']]);
            Workflow::recordEdit('course', (int) $c['id'], $c, $d);
        });
        Audit::log('course.updated', 'course', (int) $c['id']);
        $this->redirect('/admin/formations/' . $c['id'], 'Fiche de la formation enregistrée.');
    }

    public function syncTrainers(string $id): void
    {
        $c = $this->editable($id);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['trainers'] ?? [])))));
        $valid = $ids ? array_map('intval', array_column(Database::all('SELECT id FROM trainers WHERE id IN (' . implode(',', $ids) . ')'), 'id')) : [];
        Database::transaction(function () use ($c, $valid) {
            Database::query('DELETE FROM course_trainers WHERE course_id = ?', [$c['id']]);
            foreach ($valid as $tid) {
                Database::insert('course_trainers', ['course_id' => $c['id'], 'trainer_id' => $tid]);
            }
            Workflow::log('course', (int) $c['id'], 'trainers', $c['status'], $c['status'], count($valid) . ' formateur(s) associé(s)');
        });
        Audit::log('course.trainers', 'course', (int) $c['id'], ['trainers' => $valid]);
        $this->redirect('/admin/formations/' . $c['id'] . '#formateurs', 'Formateurs associés mis à jour.');
    }

    public function attachModule(string $id): void
    {
        $c = $this->editable($id);
        $mid = (int) input('module_id', 0);
        $this->notFoundUnless(Database::value('SELECT 1 FROM modules WHERE id = ?', [$mid]));
        Database::query('INSERT IGNORE INTO course_modules (course_id, module_id, position, is_mandatory) VALUES (?, ?, ?, ?)', [
            $c['id'], $mid, (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM course_modules WHERE course_id = ?', [$c['id']]), input('is_mandatory') ? 1 : 0,
        ]);
        Workflow::log('course', (int) $c['id'], 'module.attached', $c['status'], $c['status'], 'Module n° ' . $mid);
        Audit::log('course.module_attached', 'course', (int) $c['id'], ['module' => $mid]);
        $this->redirect('/admin/formations/' . $c['id'] . '#modules', 'Module rattaché à la formation.');
    }

    public function detachModule(string $id, string $module): void
    {
        $c = $this->editable($id);
        $mid = $this->int($module);
        Database::query('DELETE FROM course_modules WHERE course_id = ? AND module_id = ?', [$c['id'], $mid]);
        Workflow::log('course', (int) $c['id'], 'module.detached', $c['status'], $c['status'], 'Module n° ' . $mid);
        Audit::log('course.module_detached', 'course', (int) $c['id'], ['module' => $mid]);
        $this->redirect('/admin/formations/' . $c['id'] . '#modules', 'Module retiré de la formation. Son contenu est conservé.');
    }

    /** Places a module of this formation in one of the formation's teaching units, or in none. */
    public function setUnit(string $id, string $module): void
    {
        $c = $this->editable($id);
        $mid = $this->int($module);
        $this->notFoundUnless(Database::value('SELECT 1 FROM course_modules WHERE course_id = ? AND module_id = ?', [$c['id'], $mid]));
        $uid = (int) input('unit_id', 0);
        $unit = $uid ? Database::one('SELECT id, code, title FROM teaching_units WHERE id = ? AND course_id = ?', [$uid, $c['id']]) : null;
        if ($uid && !$unit) {
            $this->redirect('/admin/formations/' . $c['id'] . '#modules', 'Cette unité n\'appartient pas à la formation.', 'error');
        }
        Database::query('UPDATE course_modules SET unit_id = ? WHERE course_id = ? AND module_id = ?', [$unit['id'] ?? null, $c['id'], $mid]);
        Workflow::log('course', (int) $c['id'], 'module.unit', $c['status'], $c['status'], 'Module n° ' . $mid . ' : ' . ($unit ? $unit['code'] . ' ' . $unit['title'] : 'aucune unité'));
        Audit::log('course.module_unit', 'course', (int) $c['id'], ['module' => $mid, 'unit' => $unit['id'] ?? null]);
        $this->redirect('/admin/formations/' . $c['id'] . '#modules', $unit ? 'Module rattaché à l\'unité ' . $unit['code'] . '.' : 'Module retiré de son unité.');
    }

    public function moveModule(string $id, string $module): void
    {
        $c = $this->editable($id);
        $rows = Database::all('SELECT module_id FROM course_modules WHERE course_id = ? ORDER BY position, module_id', [$c['id']]);
        $order = self::move(array_map('intval', array_column($rows, 'module_id')), $this->int($module), (string) input('dir'));
        Database::transaction(function () use ($order, $c) {
            foreach ($order as $i => $mid) {
                Database::query('UPDATE course_modules SET position = ? WHERE course_id = ? AND module_id = ?', [$i + 1, $c['id'], $mid]);
            }
        });
        $this->redirect('/admin/formations/' . $c['id'] . '#modules', 'Ordre des modules mis à jour.');
    }

    public function toggleMandatory(string $id, string $module): void
    {
        $c = $this->editable($id);
        Database::query('UPDATE course_modules SET is_mandatory = 1 - is_mandatory WHERE course_id = ? AND module_id = ?', [$c['id'], $this->int($module)]);
        $this->redirect('/admin/formations/' . $c['id'] . '#modules', 'Caractère obligatoire du module modifié.');
    }

    /* Parcours */

    public function storeTrack(string $id): void
    {
        $c = $this->editable($id);
        $d = $this->simple(['title' => 'required|max:190', 'description' => 'max:2000'], ['title' => 'Intitulé du parcours']);
        Database::insert('tracks', ['course_id' => $c['id'], 'title' => $d['title'], 'description' => $d['description'] ?: null,
            'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM tracks WHERE course_id = ?', [$c['id']]), 'created_at' => now()]);
        Workflow::log('course', (int) $c['id'], 'track.created', $c['status'], $c['status'], $d['title']);
        $this->redirect('/admin/formations/' . $c['id'] . '#structure', 'Parcours ajouté.');
    }

    public function updateTrack(string $id): void
    {
        $t = Database::one('SELECT * FROM tracks WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        $c = $this->editable((string) $t['course_id']);
        $d = $this->simple(['title' => 'required|max:190', 'description' => 'max:2000'], ['title' => 'Intitulé du parcours']);
        Database::update('tracks', ['title' => $d['title'], 'description' => $d['description'] ?: null, 'updated_at' => now()], 'id = :id', ['id' => $t['id']]);
        $this->redirect('/admin/formations/' . $c['id'] . '#structure', 'Parcours modifié.');
    }

    public function deleteTrack(string $id): void
    {
        $t = Database::one('SELECT * FROM tracks WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        $c = $this->editable((string) $t['course_id']);
        Database::query('DELETE FROM tracks WHERE id = ?', [$t['id']]);
        Workflow::log('course', (int) $c['id'], 'track.deleted', $c['status'], $c['status'], $t['title']);
        $this->redirect('/admin/formations/' . $c['id'] . '#structure', 'Parcours supprimé. Les unités qui en dépendaient sont conservées.');
    }

    /* Unités d'enseignement */

    public function storeUnit(string $id): void
    {
        $c = $this->editable($id);
        $d = $this->unit((int) $c['id']);
        Database::insert('teaching_units', $d + ['course_id' => $c['id'], 'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM teaching_units WHERE course_id = ?', [$c['id']]), 'created_at' => now()]);
        Workflow::log('course', (int) $c['id'], 'unit.created', $c['status'], $c['status'], $d['code'] . ' ' . $d['title']);
        $this->redirect('/admin/formations/' . $c['id'] . '#structure', 'Unité d\'enseignement ajoutée.');
    }

    public function updateUnit(string $id): void
    {
        $u = Database::one('SELECT * FROM teaching_units WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($u);
        $c = $this->editable((string) $u['course_id']);
        Database::update('teaching_units', $this->unit((int) $c['id']) + ['updated_at' => now()], 'id = :id', ['id' => $u['id']]);
        $this->redirect('/admin/formations/' . $c['id'] . '#structure', 'Unité d\'enseignement modifiée.');
    }

    public function deleteUnit(string $id): void
    {
        $u = Database::one('SELECT * FROM teaching_units WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($u);
        $c = $this->editable((string) $u['course_id']);
        Database::query('DELETE FROM teaching_units WHERE id = ?', [$u['id']]);
        Workflow::log('course', (int) $c['id'], 'unit.deleted', $c['status'], $c['status'], $u['title']);
        $this->redirect('/admin/formations/' . $c['id'] . '#structure', 'Unité supprimée. Les modules qui y étaient rattachés sont conservés.');
    }

    /* Helpers */

    private function editable(string $id): array
    {
        $c = Database::one('SELECT * FROM courses WHERE id = ?', [$this->int($id)]);
        $this->notFoundUnless($c);
        if (Workflow::isLocked($c)) {
            $this->redirect('/admin/formations/' . $c['id'], 'Cette formation est en validation ou publiée : seule la direction académique peut la rouvrir pour modification.', 'error');
        }
        return $c;
    }

    private function simple(array $rules, array $labels): array
    {
        $v = Validator::make($_POST, $rules, $labels);
        if ($v->fails()) {
            $this->back($v->errors(), 'Formulaire incomplet.');
        }
        return array_map(fn ($x) => $x ?? '', $v->validated());
    }

    private function unit(int $courseId): array
    {
        $d = $this->simple(['code' => 'required|max:20', 'title' => 'required|max:190', 'description' => 'max:2000', 'hours' => 'integer'], ['code' => 'Code', 'title' => 'Intitulé', 'hours' => 'Volume horaire']);
        $track = (int) input('track_id', 0);
        if ($track && !Database::value('SELECT 1 FROM tracks WHERE id = ? AND course_id = ?', [$track, $courseId])) {
            $track = 0;
        }
        return ['code' => strtoupper($d['code']), 'title' => $d['title'], 'description' => $d['description'] ?: null, 'hours' => $d['hours'] !== '' ? max(0, (int) $d['hours']) : null, 'track_id' => $track ?: null];
    }

    private function validated(): array
    {
        $v = Validator::make($_POST, [
            'title' => 'required|max:190', 'department' => 'required|in:' . implode(',', array_keys(self::DEPARTMENTS)),
            'summary' => 'required|max:2000', 'description' => 'max:20000', 'objectives' => 'max:5000', 'target_audience' => 'max:2000',
            'admission_requirements' => 'max:5000', 'prerequisites' => 'max:5000', 'skills' => 'max:5000', 'programme' => 'max:30000',
            'duration_months' => 'required|integer', 'total_hours' => 'integer', 'starts_on' => 'date', 'ends_on' => 'date',
        ], [
            'title' => 'Intitulé', 'department' => 'Département', 'summary' => 'Présentation courte', 'description' => 'Description complète',
            'objectives' => 'Objectifs', 'target_audience' => 'Public cible', 'admission_requirements' => 'Conditions d\'admission',
            'prerequisites' => 'Prérequis', 'skills' => 'Compétences visées', 'programme' => 'Programme détaillé',
            'duration_months' => 'Durée totale', 'total_hours' => 'Volume horaire', 'starts_on' => 'Date de début', 'ends_on' => 'Date de fin',
        ]);
        $errors = $v->errors();
        $d = array_map(fn ($x) => is_string($x) ? $x : '', $v->validated());
        if (!$errors && ((int) $d['duration_months'] < 1 || (int) $d['duration_months'] > 60)) {
            $errors['duration_months'] = 'La durée doit être comprise entre 1 et 60 mois.';
        }
        if (!$errors && $d['starts_on'] !== '' && $d['ends_on'] !== '' && $d['ends_on'] < $d['starts_on']) {
            $errors['ends_on'] = 'La date de fin doit suivre la date de début.';
        }
        $lead = (int) input('lead_user_id', 0);
        if ($lead && !Database::value('SELECT 1 FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? AND r.slug <> "student"', [$lead])) {
            $errors['lead_user_id'] = 'Responsable pédagogique invalide.';
        }
        if ($errors) {
            $this->back($errors, 'Fiche de la formation incomplète.');
        }
        $clean = fn (string $k) => ($t = trim(str_replace("\r", '', (string) $d[$k]))) === '' ? null : $t;
        return [
            'title' => $d['title'], 'department' => $d['department'], 'summary' => trim($d['summary']),
            'description' => $clean('description'), 'objectives' => $clean('objectives'), 'target_audience' => $clean('target_audience'),
            'admission_requirements' => $clean('admission_requirements'), 'prerequisites' => $clean('prerequisites'), 'skills' => $clean('skills'),
            'programme' => $clean('programme'), 'duration_months' => (int) $d['duration_months'],
            'total_hours' => $d['total_hours'] !== '' ? max(0, (int) $d['total_hours']) : null,
            'starts_on' => $d['starts_on'] ?: null, 'ends_on' => $d['ends_on'] ?: null, 'lead_user_id' => $lead ?: null,
        ];
    }

    private function code(array $d): string
    {
        $raw = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) input('code', '')));
        if ($raw === '') {
            $raw = 'PSDA-' . strtoupper(substr(preg_replace('/[^a-z]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', $d['title']) ?: 'F'), 0, 4));
        }
        $code = substr($raw, 0, 16);
        $i = 2;
        while (Database::value('SELECT 1 FROM courses WHERE code = ?', [$code])) {
            $code = substr($raw, 0, 13) . '-' . $i++;
        }
        return $code;
    }

    public static function uniqueSlug(string $table, string $title): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $title) ?: 'element'), '-')) ?: 'element';
        $base = substr($base, 0, 100);
        $slug = $base;
        $i = 2;
        while (Database::value('SELECT 1 FROM ' . $table . ' WHERE slug = ?', [$slug])) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    /** Moves one id up or down in an ordered list. */
    public static function move(array $order, int $id, string $dir): array
    {
        $i = array_search($id, $order, true);
        if ($i === false) {
            return $order;
        }
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($j < 0 || $j >= count($order)) {
            return $order;
        }
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        return $order;
    }

    public static function trainers(): array
    {
        return Database::all('SELECT t.id, t.is_demo, CONCAT(u.first_name, " ", u.last_name) AS name, t.specialty FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.status = "active" ORDER BY u.last_name');
    }

    private static function leads(): array
    {
        return Database::all('SELECT u.id, CONCAT(u.first_name, " ", u.last_name) AS name, r.name AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug NOT IN ("student") AND u.status = "active" AND u.deleted_at IS NULL ORDER BY u.last_name');
    }
}
