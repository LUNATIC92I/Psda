<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Services\NotificationService;

/**
 * Sessions calendar: scheduling, changes, postponement and cancellation.
 * Every change that affects participants notifies the students enrolled in the formation and the trainer.
 */
final class SessionController extends Controller
{
    private const SELECT = 'SELECT s.*, c.title AS course, c.code AS course_code, m.title AS module, m.number AS module_number, CONCAT(u.first_name, " ", u.last_name) AS trainer, t.user_id AS trainer_user
        FROM course_sessions s JOIN courses c ON c.id = s.course_id LEFT JOIN modules m ON m.id = s.module_id LEFT JOIN trainers t ON t.id = s.trainer_id LEFT JOIN users u ON u.id = t.user_id';

    public function index(): void
    {
        $month = month_param();
        $start = new \DateTimeImmutable($month . '-01');
        $course = ctype_digit((string) ($_GET['formation'] ?? '')) ? (int) $_GET['formation'] : 0;
        $where = $course ? ' AND s.course_id = ' . $course : '';
        $monthRows = Database::all(self::SELECT . ' WHERE s.starts_at BETWEEN ? AND ?' . $where . ' ORDER BY s.starts_at', [$start->format('Y-m-d 00:00:00'), $start->modify('last day of this month')->format('Y-m-d 23:59:59')]);
        $upcoming = Database::all(self::SELECT . ' WHERE s.ends_at >= ?' . $where . ' ORDER BY s.starts_at LIMIT 100', [now()]);
        $this->view('admin/sessions', [
            'start' => $start, 'monthRows' => $monthRows, 'rows' => $upcoming, 'course' => $course,
            'courses' => Database::all('SELECT id, title, code, is_demo FROM courses WHERE status <> "archived" ORDER BY position'),
            'modules' => Database::all('SELECT id, number, title FROM modules WHERE status <> "archived" ORDER BY number'),
            'trainers' => ProgrammeController::trainers(), 'pageTitle' => 'Calendrier',
        ], 'dashboard');
    }

    public function show(string $id): void
    {
        $s = Database::one(self::SELECT . ' WHERE s.id = ?', [$this->int($id)]);
        $this->notFoundUnless($s);
        $this->view('admin/session', [
            's' => $s, 'courses' => Database::all('SELECT id, title, code, is_demo FROM courses WHERE status <> "archived" OR id = ? ORDER BY position', [$s['course_id']]),
            'modules' => Database::all('SELECT id, number, title FROM modules WHERE status <> "archived" OR id = ? ORDER BY number', [(int) $s['module_id']]),
            'trainers' => ProgrammeController::trainers(), 'resources' => ResourceController::listFor('session', (int) $s['id']),
            'students' => count(self::audience($s)),
            'pageTitle' => $s['title'],
        ], 'dashboard');
    }

    public function store(): void
    {
        $d = $this->validated();
        $course = Database::one('SELECT id, is_demo FROM courses WHERE id = ?', [$d['course_id']]);
        $id = Database::insert('course_sessions', $d + ['status' => 'scheduled', 'is_demo' => (int) $course['is_demo'], 'created_by' => Auth::id(), 'created_at' => now()]);
        Audit::log('session.created', 'course_session', $id);
        $s = Database::one(self::SELECT . ' WHERE s.id = ?', [$id]);
        $this->notify($s, 'session.scheduled', 'Nouvelle séance programmée', '« ' . $s['title'] . ' » : ' . $this->when($s) . '.');
        $this->redirect('/admin/calendrier/' . $id, 'Séance programmée. Les étudiants inscrits et le formateur ont été notifiés.');
    }

    public function update(string $id): void
    {
        $s = $this->find($id);
        $d = $this->validated((int) $s['id']);
        Database::update('course_sessions', $d + ['updated_at' => now()], 'id = :id', ['id' => $s['id']]);
        $changed = [];
        foreach (['starts_at' => 'horaire', 'ends_at' => 'horaire', 'location' => 'lieu', 'video_url' => 'lien de connexion', 'trainer_id' => 'formateur', 'instructions' => 'consignes'] as $k => $label) {
            if ((string) $s[$k] !== (string) ($d[$k] ?? '')) {
                $changed[$label] = true;
            }
        }
        Audit::log('session.updated', 'course_session', (int) $s['id'], ['changed' => array_keys($changed)]);
        if ($changed && $s['status'] !== 'cancelled') {
            $n = Database::one(self::SELECT . ' WHERE s.id = ?', [$s['id']]);
            $this->notify($n, 'session.updated', 'Séance modifiée', '« ' . $n['title'] . ' » : ' . implode(', ', array_keys($changed)) . ' modifié(s). Nouvelle programmation : ' . $this->when($n) . '.');
        }
        $this->redirect('/admin/calendrier/' . $s['id'], $changed ? 'Séance mise à jour. Les participants ont été informés des changements.' : 'Séance mise à jour.');
    }

    public function postpone(string $id): void
    {
        $s = $this->find($id);
        $reason = trim((string) input('status_note', ''));
        $errors = [];
        if ($reason === '' || mb_strlen($reason) > 500) {
            $errors['status_note'] = 'Indiquez le motif du report (500 caractères maximum).';
        }
        $times = null;
        if (trim((string) input('date', '')) !== '') {
            $times = $this->times((string) input('date'), (string) input('start'), (string) input('end'), $errors);
        }
        if ($errors) {
            $this->back($errors, reset($errors));
        }
        $data = ['status' => 'postponed', 'status_note' => $reason, 'updated_at' => now()];
        if ($times) {
            [$data['starts_at'], $data['ends_at']] = $times;
        }
        Database::update('course_sessions', $data, 'id = :id', ['id' => $s['id']]);
        Audit::log('session.postponed', 'course_session', (int) $s['id'], ['reason' => $reason, 'new' => $times]);
        $n = Database::one(self::SELECT . ' WHERE s.id = ?', [$s['id']]);
        $this->notify($n, 'session.postponed', 'Séance reportée', '« ' . $n['title'] . ' » est reportée' . ($times ? ' au ' . $this->when($n) : ' à une date qui vous sera communiquée') . '. Motif : ' . $reason);
        $this->redirect('/admin/calendrier/' . $s['id'], 'Séance reportée. Les participants ont été informés.');
    }

    public function cancel(string $id): void
    {
        $s = $this->find($id);
        $reason = trim((string) input('status_note', ''));
        if ($reason === '' || mb_strlen($reason) > 500) {
            $this->back(['status_note' => 'Indiquez le motif de l\'annulation.'], 'Indiquez le motif de l\'annulation.');
        }
        Database::update('course_sessions', ['status' => 'cancelled', 'status_note' => $reason, 'updated_at' => now()], 'id = :id', ['id' => $s['id']]);
        Audit::log('session.cancelled', 'course_session', (int) $s['id'], ['reason' => $reason]);
        $this->notify($s, 'session.cancelled', 'Séance annulée', '« ' . $s['title'] . ' » prévue ' . $this->when($s) . ' est annulée. Motif : ' . $reason);
        $this->redirect('/admin/calendrier/' . $s['id'], 'Séance annulée. Les participants ont été informés.');
    }

    public function restore(string $id): void
    {
        $s = $this->find($id);
        Database::update('course_sessions', ['status' => 'scheduled', 'status_note' => null, 'updated_at' => now()], 'id = :id', ['id' => $s['id']]);
        Audit::log('session.restored', 'course_session', (int) $s['id']);
        $this->notify($s, 'session.scheduled', 'Séance maintenue', '« ' . $s['title'] . ' » est confirmée : ' . $this->when($s) . '.');
        $this->redirect('/admin/calendrier/' . $s['id'], 'Séance de nouveau programmée. Les participants ont été informés.');
    }

    public function delete(string $id): void
    {
        $s = $this->find($id);
        Database::transaction(function () use ($s) {
            Database::query('DELETE FROM resources WHERE owner_type = "session" AND owner_id = ?', [$s['id']]);
            Database::query('DELETE FROM course_sessions WHERE id = ?', [$s['id']]);
        });
        Audit::log('session.deleted', 'course_session', (int) $s['id'], ['title' => $s['title'], 'starts_at' => $s['starts_at']]);
        if ($s['status'] !== 'cancelled' && $s['ends_at'] >= now()) {
            $this->notify($s, 'session.cancelled', 'Séance retirée du calendrier', '« ' . $s['title'] . ' » prévue ' . $this->when($s) . ' a été retirée du calendrier.');
        }
        $this->redirect('/admin/calendrier', 'Séance supprimée du calendrier.');
    }

    private function find(string $id): array
    {
        $s = Database::one(self::SELECT . ' WHERE s.id = ?', [$this->int($id)]);
        $this->notFoundUnless($s);
        return $s;
    }

    private function when(array $s): string
    {
        return 'le ' . fr_date($s['starts_at']) . ' de ' . substr($s['starts_at'], 11, 5) . ' à ' . substr($s['ends_at'], 11, 5) . ($s['location'] ? ', ' . $s['location'] : ($s['video_url'] ? ', en ligne' : ''));
    }

    /** Participants concerned: a demonstration session only ever reaches demonstration accounts. */
    private static function audience(array $s): array
    {
        $ids = NotificationService::studentsOfCourse((int) $s['course_id']);
        if (!(int) ($s['is_demo'] ?? 0) || !$ids) {
            return $ids;
        }
        return array_map('intval', array_column(Database::all('SELECT id FROM users WHERE is_demo = 1 AND id IN (' . implode(',', array_map('intval', $ids)) . ')'), 'id'));
    }

    private function notify(array $s, string $type, string $title, string $body): void
    {
        NotificationService::many(self::audience($s), $type, $title, $body, '/espace/calendrier?mois=' . substr($s['starts_at'], 0, 7));
        if (!empty($s['trainer_user'])) {
            NotificationService::many([(int) $s['trainer_user']], $type, $title, $body, null);
        }
    }

    private function times(string $date, string $start, string $end, array &$errors): ?array
    {
        $s = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $start);
        $e = \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $end);
        if (!$s || !$e || $s->format('Y-m-d H:i') !== $date . ' ' . $start) {
            $errors['date'] = 'Date ou heure invalide.';
            return null;
        }
        if ($e <= $s) {
            $errors['end'] = 'L\'heure de fin doit suivre l\'heure de début.';
            return null;
        }
        return [$s->format('Y-m-d H:i:s'), $e->format('Y-m-d H:i:s')];
    }

    private function validated(int $ignoreId = 0): array
    {
        $v = Validator::make($_POST, [
            'course_id' => 'required|integer', 'title' => 'required|max:190', 'kind' => 'required|in:' . implode(',', array_keys(SESSION_KINDS)),
            'date' => 'required|date', 'start' => 'required', 'end' => 'required', 'location' => 'max:190', 'video_url' => 'max:500', 'instructions' => 'max:5000',
        ], ['course_id' => 'Formation', 'title' => 'Intitulé', 'kind' => 'Type de séance', 'date' => 'Date', 'start' => 'Début', 'end' => 'Fin', 'location' => 'Lieu', 'video_url' => 'Lien visioconférence', 'instructions' => 'Consignes']);
        $errors = $v->errors();
        $d = array_map(fn ($x) => is_string($x) ? $x : '', $v->validated());
        $times = $errors ? null : $this->times($d['date'], $d['start'], $d['end'], $errors);
        if (!$errors && !Database::value('SELECT 1 FROM courses WHERE id = ?', [(int) $d['course_id']])) {
            $errors['course_id'] = 'Formation inconnue.';
        }
        if ($d['video_url'] !== '' && !preg_match('#^https://[^\s<>"]+$#', $d['video_url'])) {
            $errors['video_url'] = 'Le lien doit commencer par https://';
        }
        if (!$errors && $d['kind'] === 'online' && $d['video_url'] === '') {
            $errors['video_url'] = 'Un cours en ligne nécessite un lien de connexion.';
        }
        if (!$errors && $d['kind'] !== 'online' && $d['location'] === '') {
            $errors['location'] = 'Indiquez le lieu de la séance.';
        }
        $module = (int) input('module_id', 0);
        $trainer = (int) input('trainer_id', 0);
        if ($module && !Database::value('SELECT 1 FROM modules WHERE id = ?', [$module])) {
            $module = 0;
        }
        if ($trainer && !Database::value('SELECT 1 FROM trainers WHERE id = ?', [$trainer])) {
            $trainer = 0;
        }
        if (!$errors && $trainer && $times) {
            $clash = Database::one('SELECT title, starts_at FROM course_sessions WHERE trainer_id = ? AND id <> ? AND status <> "cancelled" AND starts_at < ? AND ends_at > ? LIMIT 1', [$trainer, $ignoreId, $times[1], $times[0]]);
            if ($clash) {
                $errors['start'] = 'Le formateur est déjà programmé sur ce créneau (« ' . $clash['title'] . ' », ' . substr($clash['starts_at'], 11, 5) . ').';
            }
        }
        if ($errors) {
            $this->back($errors, 'Séance non enregistrée : ' . reset($errors));
        }
        return [
            'course_id' => (int) $d['course_id'], 'module_id' => $module ?: null, 'trainer_id' => $trainer ?: null,
            'title' => $d['title'], 'kind' => $d['kind'], 'starts_at' => $times[0], 'ends_at' => $times[1],
            'location' => $d['location'] !== '' ? $d['location'] : null, 'video_url' => $d['video_url'] !== '' ? $d['video_url'] : null,
            'instructions' => $d['instructions'] !== '' ? $d['instructions'] : null,
        ];
    }
}
