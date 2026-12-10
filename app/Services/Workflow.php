<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;

/**
 * Validation workflow shared by formations, modules, chapters, lessons and assessments.
 *
 *   Brouillon -> En préparation -> En attente de validation -> Validé -> Publié -> Archivé
 *
 * Authors prepare and submit. Reviewers (content.review) request changes, refuse or validate.
 * Publishers (content.publish) publish, unpublish and archive. Students only ever see "published".
 * Every transition is written to content_history and to the audit log, and notifies the people concerned.
 */
final class Workflow
{
    public const ENTITIES = [
        'course' => ['table' => 'courses', 'label' => 'la formation', 'edit' => 'programmes.manage'],
        'module' => ['table' => 'modules', 'label' => 'le module', 'edit' => 'courses.manage'],
        'chapter' => ['table' => 'chapters', 'label' => 'le chapitre', 'edit' => 'courses.manage'],
        'lesson' => ['table' => 'lessons', 'label' => 'la leçon', 'edit' => 'courses.manage'],
        'assessment' => ['table' => 'assessments', 'label' => 'l\'évaluation', 'edit' => 'assessments.manage'],
    ];

    /** action => [allowed from, to, permission kind, needs comment, label, history verb] */
    public const ACTIONS = [
        'prepare' => [['draft'], 'preparing', 'edit', false, 'Passer en préparation'],
        'draft' => [['preparing'], 'draft', 'edit', false, 'Repasser en brouillon'],
        'submit' => [['draft', 'preparing'], 'pending', 'edit', false, 'Soumettre à validation'],
        'changes' => [['pending'], 'preparing', 'review', true, 'Demander des corrections'],
        'reject' => [['pending'], 'draft', 'review', true, 'Refuser'],
        'validate' => [['pending'], 'validated', 'review', false, 'Valider'],
        'reopen' => [['validated', 'published'], 'preparing', 'review', false, 'Rouvrir pour modification'],
        'publish' => [['validated'], 'published', 'publish', false, 'Publier'],
        'unpublish' => [['published'], 'validated', 'publish', false, 'Dépublier'],
        'archive' => [['draft', 'preparing', 'pending', 'validated', 'published'], 'archived', 'publish', false, 'Archiver'],
        'restore' => [['archived'], 'draft', 'publish', false, 'Restaurer en brouillon'],
    ];

    public static function row(string $entity, int $id): array
    {
        $cfg = self::ENTITIES[$entity] ?? throw new HttpException(404);
        $row = Database::one('SELECT * FROM ' . $cfg['table'] . ' WHERE id = ?', [$id]);
        if (!$row) {
            throw new HttpException(404);
        }
        return $row;
    }

    /** Module id that defines the perimeter of a content item (null for a formation). */
    public static function moduleOf(string $entity, array $row): ?int
    {
        return match ($entity) {
            'module' => (int) $row['id'],
            'chapter', 'lesson', 'assessment' => (int) $row['module_id'],
            default => null,
        };
    }

    public static function canEdit(string $entity, array $row): bool
    {
        if (!Auth::can(self::ENTITIES[$entity]['edit'])) {
            return false;
        }
        $mid = self::moduleOf($entity, $row);
        return $mid === null || Scope::canModule($mid);
    }

    /**
     * Content that is validated or published is locked for authors: only someone allowed to review
     * may reopen it. This keeps what students read identical to what was validated.
     */
    public static function isLocked(array $row): bool
    {
        return in_array($row['status'], ['pending', 'validated', 'published', 'archived'], true) && !Auth::can('content.review');
    }

    /** Actions available to the current user for this item. */
    public static function available(string $entity, array $row): array
    {
        $out = [];
        foreach (self::ACTIONS as $action => [$from, , $kind]) {
            if (!in_array($row['status'], $from, true)) {
                continue;
            }
            $ok = match ($kind) {
                'edit' => self::canEdit($entity, $row),
                'review' => Auth::can('content.review'),
                'publish' => Auth::can('content.publish'),
            };
            if ($ok) {
                $out[$action] = self::ACTIONS[$action][4];
            }
        }
        return $out;
    }

    public static function apply(string $entity, int $id, string $action, string $comment = ''): array
    {
        $row = self::row($entity, $id);
        if (!isset(self::ACTIONS[$action]) || !isset(self::available($entity, $row)[$action])) {
            throw new HttpException(403, 'Action non autorisée pour ce contenu ou dans son état actuel.');
        }
        [, $to, , $needsComment] = self::ACTIONS[$action];
        $comment = trim($comment);
        if ($needsComment && $comment === '') {
            throw new \InvalidArgumentException('Indiquez le motif : il sera transmis à l\'auteur.');
        }
        if ($action === 'submit' || $action === 'publish') {
            $missing = self::missing($entity, $row);
            if ($missing) {
                throw new \InvalidArgumentException('Contenu incomplet : ' . implode(' ; ', $missing) . '.');
            }
        }
        $table = self::ENTITIES[$entity]['table'];
        Database::transaction(function () use ($table, $id, $to, $entity, $action, $row, $comment) {
            $data = ['status' => $to];
            if (in_array($entity, ['course', 'module', 'chapter', 'lesson', 'assessment'], true) && array_key_exists('updated_at', $row)) {
                $data['updated_at'] = now();
            }
            Database::update($table, $data, 'id = :id', ['id' => $id]);
            self::log($entity, $id, $action, $row['status'], $to, $comment);
        });
        Audit::log($entity . '.' . $action, $entity, $id, ['from' => $row['status'], 'to' => $to]);
        self::notifyTransition($entity, $row, $action, $comment);
        return ['from' => $row['status'], 'to' => $to];
    }

    /** What still prevents a submission or a publication. */
    public static function missing(string $entity, array $row): array
    {
        $m = [];
        switch ($entity) {
            case 'lesson':
                if (trim(strip_tags((string) $row['body'])) === '' && !$row['file_path'] && !$row['video_url']) {
                    $m[] = 'la leçon n\'a ni texte, ni document, ni vidéo';
                }
                break;
            case 'chapter':
                if (!Database::value('SELECT COUNT(*) FROM lessons WHERE chapter_id = ? AND status <> "archived"', [$row['id']])) {
                    $m[] = 'le chapitre ne contient aucune leçon';
                }
                break;
            case 'module':
                if (!Database::value('SELECT COUNT(*) FROM lessons WHERE module_id = ? AND status <> "archived"', [$row['id']])) {
                    $m[] = 'le module ne contient aucune leçon';
                }
                break;
            case 'assessment':
                if (!Database::value('SELECT COUNT(*) FROM questions WHERE assessment_id = ?', [$row['id']])) {
                    $m[] = 'l\'évaluation ne contient aucune question';
                }
                break;
            case 'course':
                foreach (['summary' => 'présentation', 'objectives' => 'objectifs pédagogiques', 'target_audience' => 'public cible', 'admission_requirements' => 'conditions d\'admission'] as $k => $label) {
                    if (trim((string) ($row[$k] ?? '')) === '') {
                        $m[] = $label . ' à renseigner';
                    }
                }
                if (!Database::value('SELECT COUNT(*) FROM course_modules WHERE course_id = ?', [$row['id']])) {
                    $m[] = 'aucun module rattaché';
                }
                break;
        }
        return $m;
    }

    public static function log(string $entity, int $id, string $action, ?string $from = null, ?string $to = null, string $comment = '', ?array $snapshot = null): void
    {
        Database::insert('content_history', [
            'entity_type' => $entity, 'entity_id' => $id, 'action' => $action,
            'from_status' => $from, 'to_status' => $to, 'comment' => $comment !== '' ? mb_substr($comment, 0, 2000) : null,
            'snapshot' => $snapshot ? json_encode($snapshot, JSON_UNESCAPED_UNICODE) : null,
            'user_id' => Auth::id(), 'created_at' => now(),
        ]);
    }

    /** Records an edit with a copy of the previous version, so earlier content can always be consulted. */
    public static function recordEdit(string $entity, int $id, array $before, array $after): void
    {
        $changed = [];
        foreach ($after as $k => $v) {
            if (array_key_exists($k, $before) && (string) $before[$k] !== (string) $v) {
                $changed[] = $k;
            }
        }
        if (!$changed) {
            return;
        }
        $snap = array_intersect_key($before, array_flip($changed));
        self::log($entity, $id, 'updated', $before['status'] ?? null, $before['status'] ?? null, '', ['fields' => $changed, 'before' => $snap]);
    }

    public static function history(string $entity, int $id, int $limit = 30): array
    {
        return Database::all('SELECT h.*, CONCAT(u.first_name, " ", u.last_name) AS who FROM content_history h LEFT JOIN users u ON u.id = h.user_id
            WHERE h.entity_type = ? AND h.entity_id = ? ORDER BY h.id DESC LIMIT ' . max(1, $limit), [$entity, $id]);
    }

    public static function link(string $entity, array $row): string
    {
        return match ($entity) {
            'course' => '/admin/formations/' . $row['id'],
            'module' => '/admin/modules/' . $row['id'],
            'chapter' => '/admin/modules/' . $row['module_id'] . '#chapitre-' . $row['id'],
            'lesson' => '/admin/lecons/' . $row['id'],
            'assessment' => '/admin/evaluations/' . $row['id'],
        };
    }

    private static function authors(string $entity, array $row): array
    {
        $ids = [];
        if (!empty($row['created_by'])) {
            $ids[] = (int) $row['created_by'];
        }
        $mid = self::moduleOf($entity, $row);
        if ($mid) {
            foreach (Database::all('SELECT t.user_id FROM modules m JOIN trainers t ON t.id = m.trainer_id WHERE m.id = ? UNION SELECT t.user_id FROM module_trainers mt JOIN trainers t ON t.id = mt.trainer_id WHERE mt.module_id = ?', [$mid, $mid]) as $r) {
                $ids[] = (int) $r['user_id'];
            }
        }
        return $ids;
    }

    private static function notifyTransition(string $entity, array $row, string $action, string $comment): void
    {
        $what = self::ENTITIES[$entity]['label'] . ' « ' . ($row['title'] ?? '') . ' »';
        $link = self::link($entity, $row);
        $note = $comment !== '' ? "\nMotif : " . $comment : '';
        switch ($action) {
            case 'submit':
                NotificationService::many(NotificationService::staffWith('content.review'), 'content.submitted', 'Contenu soumis à validation', ucfirst($what) . ' attend votre examen.', $link);
                break;
            case 'changes':
                NotificationService::many(self::authors($entity, $row), 'content.changes', 'Corrections demandées', 'Des corrections sont demandées sur ' . $what . '.' . $note, $link);
                break;
            case 'reject':
                NotificationService::many(self::authors($entity, $row), 'content.rejected', 'Contenu refusé', ucfirst($what) . ' n\'a pas été validé.' . $note, $link);
                break;
            case 'validate':
                NotificationService::many(array_merge(self::authors($entity, $row), NotificationService::staffWith('content.publish')), 'content.validated', 'Contenu validé', ucfirst($what) . ' a été validé et peut être publié.', $link);
                break;
            case 'publish':
                NotificationService::many(self::authors($entity, $row), 'content.published', 'Contenu publié', ucfirst($what) . ' est désormais visible des étudiants concernés.', $link, false);
                if (in_array($entity, ['chapter', 'lesson'], true)) {
                    $module = Database::one('SELECT id, title, slug, status FROM modules WHERE id = ?', [$row['module_id']]);
                    if ($module && $module['status'] === 'published') {
                        NotificationService::many(NotificationService::studentsOfModule((int) $module['id']), 'content.new', $entity === 'chapter' ? 'Nouveau chapitre disponible' : 'Nouvelle leçon disponible', '« ' . $row['title'] . ' » est disponible dans le module « ' . $module['title'] . ' ».', '/espace/modules/' . $module['slug']);
                    }
                }
                if ($entity === 'assessment') {
                    NotificationService::many(NotificationService::studentsOfModule((int) $row['module_id']), 'assessment.published', 'Nouvelle évaluation', 'L\'évaluation « ' . $row['title'] . ' » est disponible.', '/espace/evaluations');
                }
                break;
        }
    }
}
