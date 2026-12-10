<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\Workflow;

/**
 * Demonstration data: inventory, public visibility, archiving, account deactivation and
 * deletion after confirmation. Every deletion is preceded by a JSON backup and runs in a transaction.
 * Real users, enrolments, payments, invoices, certificates and histories are never deleted:
 * any demo item they reference is listed as blocked and can only be archived.
 */
final class DemoController extends Controller
{
    private const CONFIRM = 'SUPPRIMER';
    private const ADOPT = 'ADOPTER';
    private const ARCHIVABLE = ['course' => 'courses', 'module' => 'modules', 'chapter' => 'chapters', 'lesson' => 'lessons', 'assessment' => 'assessments'];

    public function index(): void
    {
        $plan = self::plan();
        $this->view('admin/demo', [
            'plan' => $plan,
            'counts' => self::counts(),
            'accounts' => Database::all('SELECT u.id, u.email, u.first_name, u.last_name, u.status, r.name AS role_name,
                    (SELECT COUNT(*) FROM transactions t WHERE t.user_id = u.id) AS transactions
                FROM users u JOIN roles r ON r.id = u.role_id WHERE u.is_demo = 1 ORDER BY r.id, u.last_name'),
            'trainers' => Database::all('SELECT t.id, t.status, t.title, u.first_name, u.last_name, u.status AS user_status FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.is_demo = 1 ORDER BY u.last_name'),
            'staff' => Database::all('SELECT id, first_name, last_name, position, department, status FROM staff_members WHERE is_demo = 1 ORDER BY last_name'),
            'backups' => self::backups(),
            'demoPublic' => demo_public(),
            'confirmWord' => self::CONFIRM,
            'adoptWord' => self::ADOPT,
            'adoptable' => Database::all('SELECT id, title, status FROM courses WHERE is_demo = 1 AND status <> "archived" ORDER BY position, id'),
            'pageTitle' => 'Données de démonstration',
        ], 'dashboard');
    }

    public function visibility(): void
    {
        $on = input('public') === '1';
        Database::query('INSERT INTO settings (`key`, `value`, updated_at) VALUES ("demo_public", ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)', [$on ? '1' : '0', now()]);
        Audit::log('demo.visibility', 'settings', null, ['public' => $on]);
        $this->redirect('/admin/demo', $on
            ? 'Le programme de démonstration est visible sur le site, avec la mention « démonstration ».'
            : 'Le programme de démonstration est masqué du site public et du formulaire de candidature.');
    }

    public function archive(): void
    {
        $this->confirmed();
        $done = Database::transaction(function () {
            $n = 0;
            foreach (self::ARCHIVABLE as $entity => $table) {
                foreach (Database::all('SELECT id, status FROM ' . $table . ' WHERE is_demo = 1 AND status <> "archived"') as $r) {
                    Database::update($table, ['status' => 'archived'], 'id = :id', ['id' => $r['id']]);
                    Workflow::log($entity, (int) $r['id'], 'archive', $r['status'], 'archived', 'Archivage des données de démonstration');
                    $n++;
                }
            }
            return $n;
        });
        Audit::log('demo.archived', 'demo', null, ['items' => $done]);
        $this->redirect('/admin/demo', $done ? $done . ' élément(s) de démonstration archivé(s). Ils restent consultables dans l\'administration et peuvent être restaurés un par un.' : 'Aucun élément de démonstration à archiver.');
    }

    public function accounts(): void
    {
        $this->confirmed();
        $enable = input('mode') === 'enable';
        $ids = array_map('intval', array_column(Database::all('SELECT id FROM users WHERE is_demo = 1 AND id <> ?', [Auth::id()]), 'id'));
        if ($ids) {
            $in = implode(',', $ids);
            Database::transaction(function () use ($in, $enable) {
                Database::query('UPDATE users SET status = ?, updated_at = ? WHERE id IN (' . $in . ')', [$enable ? 'active' : 'inactive', now()]);
                Database::query('UPDATE trainers SET status = ?, is_public = 0, can_certify = IF(? = "active", can_certify, 0) WHERE user_id IN (' . $in . ')', [$enable ? 'active' : 'former', $enable ? 'active' : 'former']);
            });
        }
        Audit::log($enable ? 'demo.accounts_enabled' : 'demo.accounts_disabled', 'user', null, ['ids' => $ids]);
        $self = Database::value('SELECT is_demo FROM users WHERE id = ?', [Auth::id()]) ? ' Votre propre compte n\'a pas été modifié.' : '';
        $this->redirect('/admin/demo', ($enable ? count($ids) . ' compte(s) de démonstration réactivé(s).' : count($ids) . ' compte(s) de démonstration désactivé(s) : ils ne peuvent plus se connecter, leurs données sont conservées.') . $self);
    }

    public function delete(): void
    {
        $this->confirmed();
        if (trim((string) input('confirm_word')) !== self::CONFIRM) {
            $this->redirect('/admin/demo', 'Suppression annulée : saisissez « ' . self::CONFIRM . ' » pour confirmer.', 'error');
        }
        $scope = input('scope') === 'profiles' ? 'profiles' : 'pedagogy';
        $plan = self::plan();
        $targets = $scope === 'pedagogy' ? $plan['pedagogy'] : $plan['profiles'];
        if (!array_filter($targets, fn ($ids) => $ids !== [])) {
            $this->redirect('/admin/demo', 'Rien à supprimer dans cette catégorie.', 'error');
        }
        $backup = self::backup($scope, $targets);
        $deleted = Database::transaction(function () use ($targets) {
            $n = [];
            foreach ($targets as $table => $ids) {
                if ($ids) {
                    Database::query('DELETE FROM ' . $table . ' WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')');
                    $n[$table] = count($ids);
                }
            }
            return $n;
        });
        Audit::log('demo.deleted', 'demo', null, ['scope' => $scope, 'deleted' => $deleted, 'backup' => basename($backup)]);
        $this->redirect('/admin/demo', 'Suppression effectuée. Sauvegarde préalable : ' . basename($backup) . '.');
    }

    /**
     * The academy adopts the sample programme as its own: formations, modules, chapters, lessons,
     * evaluations and their documents lose the DEMO flag. Fictitious trainers and the demonstration
     * director are detached and stay DEMO; demonstration sessions and accounts are left untouched.
     * A JSON snapshot is written first and the change runs in one transaction.
     */
    public function adopt(): void
    {
        $this->confirmed();
        if (trim((string) input('confirm_word')) !== self::ADOPT) {
            $this->redirect('/admin/demo', 'Adoption annulée : saisissez « ' . self::ADOPT . ' » pour confirmer.', 'error');
        }
        $ids = fn (string $sql, array $p = []) => array_map('intval', array_column(Database::all($sql, $p), 'id'));
        $courses = $ids('SELECT id FROM courses WHERE is_demo = 1 AND status <> "archived"');
        if (!$courses) {
            $this->redirect('/admin/demo', 'Aucune formation de démonstration à adopter.', 'error');
        }
        $in = fn (array $list) => $list ? implode(',', $list) : '0';
        $c = $in($courses);
        $modules = $ids('SELECT DISTINCT m.id FROM modules m JOIN course_modules cm ON cm.module_id = m.id WHERE cm.course_id IN (' . $c . ') AND m.is_demo = 1 AND m.status <> "archived"');
        $m = $in($modules);
        $chapters = $ids('SELECT id FROM chapters WHERE module_id IN (' . $m . ') AND is_demo = 1 AND status <> "archived"');
        $lessons = $ids('SELECT id FROM lessons WHERE module_id IN (' . $m . ') AND is_demo = 1 AND status <> "archived"');
        $assessments = $ids('SELECT id FROM assessments WHERE module_id IN (' . $m . ') AND is_demo = 1 AND status <> "archived"');
        $owners = ['course' => $courses, 'module' => $modules, 'chapter' => $chapters, 'lesson' => $lessons, 'assessment' => $assessments];
        $resWhere = implode(' OR ', array_map(fn ($t) => '(owner_type = "' . $t . '" AND owner_id IN (' . $in($owners[$t]) . '))', array_keys($owners)));
        $resources = $ids('SELECT id FROM resources WHERE is_demo = 1 AND (' . $resWhere . ')');
        $demoTrainers = $in($ids('SELECT id FROM trainers WHERE is_demo = 1'));
        $demoUsers = $in($ids('SELECT id FROM users WHERE is_demo = 1'));

        $backup = self::snapshot('adopt', [
            'courses' => 'SELECT id, title, status, is_demo, lead_user_id FROM courses WHERE id IN (' . $c . ')',
            'modules' => 'SELECT id, title, status, is_demo, trainer_id FROM modules WHERE id IN (' . $m . ')',
            'chapters' => 'SELECT id, is_demo FROM chapters WHERE id IN (' . $in($chapters) . ')',
            'lessons' => 'SELECT id, is_demo FROM lessons WHERE id IN (' . $in($lessons) . ')',
            'assessments' => 'SELECT id, is_demo FROM assessments WHERE id IN (' . $in($assessments) . ')',
            'resources' => 'SELECT id, is_demo FROM resources WHERE id IN (' . $in($resources) . ')',
            'course_trainers' => 'SELECT * FROM course_trainers WHERE course_id IN (' . $c . ') AND trainer_id IN (' . $demoTrainers . ')',
            'module_trainers' => 'SELECT * FROM module_trainers WHERE module_id IN (' . $m . ') AND trainer_id IN (' . $demoTrainers . ')',
        ]);
        Database::transaction(function () use ($c, $m, $owners, $resources, $in, $demoTrainers, $demoUsers) {
            $label = 'Adoption comme programme officiel de l\'académie';
            foreach (['course' => 'courses', 'module' => 'modules', 'chapter' => 'chapters', 'lesson' => 'lessons', 'assessment' => 'assessments'] as $entity => $table) {
                if ($owners[$entity]) {
                    Database::query('UPDATE ' . $table . ' SET is_demo = 0 WHERE id IN (' . $in($owners[$entity]) . ')');
                }
            }
            foreach (['course' => 'courses', 'module' => 'modules'] as $entity => $table) {
                foreach (Database::all('SELECT id, status FROM ' . $table . ' WHERE id IN (' . $in($owners[$entity]) . ')') as $r) {
                    Workflow::log($entity, (int) $r['id'], 'adopt', $r['status'], $r['status'], $label);
                }
            }
            if ($resources) {
                Database::query('UPDATE resources SET is_demo = 0 WHERE id IN (' . $in($resources) . ')');
            }
            Database::query('UPDATE courses SET lead_user_id = NULL WHERE id IN (' . $c . ') AND lead_user_id IN (' . $demoUsers . ')');
            Database::query('UPDATE modules SET trainer_id = NULL WHERE id IN (' . $m . ') AND trainer_id IN (' . $demoTrainers . ')');
            Database::query('DELETE FROM course_trainers WHERE course_id IN (' . $c . ') AND trainer_id IN (' . $demoTrainers . ')');
            Database::query('DELETE FROM module_trainers WHERE module_id IN (' . $m . ') AND trainer_id IN (' . $demoTrainers . ')');
        });
        Audit::log('demo.adopted', 'demo', null, array_map('count', $owners) + ['resources' => count($resources), 'backup' => basename($backup)]);
        $this->redirect('/admin/demo', count($courses) . ' formation(s) et ' . count($modules) . ' module(s) adoptés comme programme officiel. Les formateurs fictifs ont été détachés : affectez vos formateurs réels depuis chaque module. Les séances de démonstration restent marquées DÉMO. Sauvegarde : ' . basename($backup) . '.');
    }

    public function download(string $file): void
    {
        $file = basename($file);
        $path = self::dir() . '/' . $file;
        $this->notFoundUnless(preg_match('/^demo-[a-z]+-\d{8}-\d{6}-[a-f0-9]{6}\.json$/', $file) && is_file($path));
        Audit::log('demo.backup_downloaded', 'demo', null, ['file' => $file]);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /** What can be deleted and what is blocked by real data, with the reason. */
    public static function plan(): array
    {
        $blocked = [];
        $courses = [];
        foreach (Database::all('SELECT c.id, c.title,
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enr,
                (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id) AS app,
                (SELECT COUNT(*) FROM certificates x WHERE x.course_id = c.id) AS cert
            FROM courses c WHERE c.is_demo = 1') as $c) {
            if ($c['enr'] + $c['app'] + $c['cert'] > 0) {
                $blocked[] = ['Formation', $c['title'], self::reason(['inscription(s)' => $c['enr'], 'candidature(s)' => $c['app'], 'certificat(s)' => $c['cert']])];
            } else {
                $courses[] = (int) $c['id'];
            }
        }
        $modules = [];
        foreach (Database::all('SELECT m.id, m.number, m.title,
                (SELECT COUNT(*) FROM course_modules cm JOIN courses c ON c.id = cm.course_id WHERE cm.module_id = m.id AND c.is_demo = 0) AS real_courses,
                (SELECT COUNT(*) FROM results r JOIN assessments a ON a.id = r.assessment_id JOIN users u ON u.id = r.user_id WHERE a.module_id = m.id AND u.is_demo = 0) AS real_results,
                (SELECT COUNT(*) FROM lesson_progress p JOIN lessons l ON l.id = p.lesson_id JOIN users u ON u.id = p.user_id WHERE l.module_id = m.id AND u.is_demo = 0) AS real_progress,
                (SELECT COUNT(DISTINCT e.user_id) FROM course_modules cm JOIN enrollments e ON e.course_id = cm.course_id JOIN users u ON u.id = e.user_id WHERE cm.module_id = m.id AND u.is_demo = 0) AS real_students
            FROM modules m WHERE m.is_demo = 1') as $m) {
            if ($m['real_courses'] + $m['real_results'] + $m['real_progress'] + $m['real_students'] > 0) {
                $blocked[] = ['Module', 'Module ' . $m['number'] . ' · ' . $m['title'], self::reason(['formation(s) réelle(s)' => $m['real_courses'], 'participant(s) réel(s) inscrit(s)' => $m['real_students'], 'résultat(s) de participants réels' => $m['real_results'], 'progression(s) de participants réels' => $m['real_progress']])];
            } else {
                $modules[] = (int) $m['id'];
            }
        }
        $notIn = fn (string $col, array $ids) => $ids ? ' AND ' . $col . ' NOT IN (' . implode(',', $ids) . ')' : '';
        $ids = fn (string $sql) => array_map('intval', array_column(Database::all($sql), 'id'));
        // Standalone demo items inside modules that are kept (real or blocked).
        $chapters = $ids('SELECT id FROM chapters WHERE is_demo = 1' . $notIn('module_id', $modules));
        $lessons = $ids('SELECT l.id FROM lessons l WHERE l.is_demo = 1' . $notIn('l.module_id', $modules) . ' AND NOT EXISTS (SELECT 1 FROM lesson_progress p JOIN users u ON u.id = p.user_id WHERE p.lesson_id = l.id AND u.is_demo = 0)');
        $assessments = $ids('SELECT a.id FROM assessments a WHERE a.is_demo = 1' . $notIn('a.module_id', $modules) . ' AND NOT EXISTS (SELECT 1 FROM results r JOIN users u ON u.id = r.user_id WHERE r.assessment_id = a.id AND u.is_demo = 0)');
        $sessions = $ids('SELECT id FROM course_sessions WHERE is_demo = 1' . $notIn('course_id', $courses));
        $resources = $ids('SELECT id FROM resources WHERE is_demo = 1');

        $staff = $ids('SELECT id FROM staff_members WHERE is_demo = 1');
        $trainers = [];
        foreach (Database::all('SELECT t.id, t.status, u.status AS user_status, u.first_name, u.last_name, (SELECT COUNT(*) FROM certificates x WHERE x.validated_by = t.id) AS certs FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.is_demo = 1') as $t) {
            if ($t['certs'] > 0) {
                $blocked[] = ['Formateur fictif', $t['first_name'] . ' ' . $t['last_name'], 'a validé ' . $t['certs'] . ' certificat(s) : à conserver pour la vérification publique'];
            } elseif ($t['user_status'] === 'active') {
                $blocked[] = ['Formateur fictif', $t['first_name'] . ' ' . $t['last_name'], 'compte encore actif : désactivez d\'abord les comptes de démonstration'];
            } else {
                $trainers[] = (int) $t['id'];
            }
        }
        // Children first, parents last, so the order of deletion is explicit.
        return [
            'pedagogy' => ['resources' => $resources, 'course_sessions' => $sessions, 'assessments' => $assessments, 'lessons' => $lessons, 'chapters' => $chapters, 'modules' => $modules, 'courses' => $courses],
            'profiles' => ['staff_members' => $staff, 'trainers' => $trainers],
            'blocked' => $blocked,
        ];
    }

    private static function counts(): array
    {
        $out = [];
        foreach (['courses' => 'Formations', 'modules' => 'Modules', 'chapters' => 'Chapitres', 'lessons' => 'Leçons', 'assessments' => 'Évaluations', 'course_sessions' => 'Séances', 'resources' => 'Ressources'] as $t => $label) {
            $out[$t] = ['label' => $label, 'total' => (int) Database::value('SELECT COUNT(*) FROM ' . $t . ' WHERE is_demo = 1'),
                'archived' => in_array($t, self::ARCHIVABLE, true) ? (int) Database::value('SELECT COUNT(*) FROM ' . $t . ' WHERE is_demo = 1 AND status = "archived"') : null];
        }
        return $out;
    }

    private static function reason(array $refs): string
    {
        $parts = [];
        foreach ($refs as $label => $n) {
            if ((int) $n > 0) {
                $parts[] = (int) $n . ' ' . $label;
            }
        }
        return 'référencé par ' . implode(', ', $parts) . ' : archivage uniquement';
    }

    /** Writes every row that will disappear (including rows removed by cascade) before anything is deleted. */
    private static function backup(string $scope, array $targets): string
    {
        $in = fn (array $ids) => $ids ? implode(',', array_map('intval', $ids)) : '0';
        $mods = $in($targets['modules'] ?? []);
        $courses = $in($targets['courses'] ?? []);
        $lessons = $in($targets['lessons'] ?? []);
        $assess = $in($targets['assessments'] ?? []);
        $queries = $scope === 'pedagogy' ? [
            'courses' => 'SELECT * FROM courses WHERE id IN (' . $courses . ')',
            'tracks' => 'SELECT * FROM tracks WHERE course_id IN (' . $courses . ')',
            'teaching_units' => 'SELECT * FROM teaching_units WHERE course_id IN (' . $courses . ')',
            'course_trainers' => 'SELECT * FROM course_trainers WHERE course_id IN (' . $courses . ')',
            'course_modules' => 'SELECT * FROM course_modules WHERE course_id IN (' . $courses . ') OR module_id IN (' . $mods . ')',
            'modules' => 'SELECT * FROM modules WHERE id IN (' . $mods . ')',
            'module_trainers' => 'SELECT * FROM module_trainers WHERE module_id IN (' . $mods . ')',
            'chapters' => 'SELECT * FROM chapters WHERE module_id IN (' . $mods . ') OR id IN (' . $in($targets['chapters'] ?? []) . ')',
            'lessons' => 'SELECT * FROM lessons WHERE module_id IN (' . $mods . ') OR id IN (' . $lessons . ')',
            'lesson_progress' => 'SELECT p.* FROM lesson_progress p JOIN lessons l ON l.id = p.lesson_id WHERE l.module_id IN (' . $mods . ') OR l.id IN (' . $lessons . ')',
            'assessments' => 'SELECT * FROM assessments WHERE module_id IN (' . $mods . ') OR id IN (' . $assess . ')',
            'questions' => 'SELECT q.* FROM questions q JOIN assessments a ON a.id = q.assessment_id WHERE a.module_id IN (' . $mods . ') OR a.id IN (' . $assess . ')',
            'answers' => 'SELECT x.* FROM answers x JOIN questions q ON q.id = x.question_id JOIN assessments a ON a.id = q.assessment_id WHERE a.module_id IN (' . $mods . ') OR a.id IN (' . $assess . ')',
            'results' => 'SELECT r.* FROM results r JOIN assessments a ON a.id = r.assessment_id WHERE a.module_id IN (' . $mods . ') OR a.id IN (' . $assess . ')',
            'course_sessions' => 'SELECT * FROM course_sessions WHERE course_id IN (' . $courses . ') OR id IN (' . $in($targets['course_sessions'] ?? []) . ')',
            'resources' => 'SELECT * FROM resources WHERE id IN (' . $in($targets['resources'] ?? []) . ')',
        ] : [
            'staff_members' => 'SELECT * FROM staff_members WHERE id IN (' . $in($targets['staff_members'] ?? []) . ')',
            'trainers' => 'SELECT * FROM trainers WHERE id IN (' . $in($targets['trainers'] ?? []) . ')',
            'module_trainers' => 'SELECT * FROM module_trainers WHERE trainer_id IN (' . $in($targets['trainers'] ?? []) . ')',
            'course_trainers' => 'SELECT * FROM course_trainers WHERE trainer_id IN (' . $in($targets['trainers'] ?? []) . ')',
        ];
        return self::snapshot($scope, $queries);
    }

    /** Writes the rows returned by each query to a JSON file before a change. */
    private static function snapshot(string $scope, array $queries): string
    {
        $data = ['created_at' => now(), 'by_user' => Auth::id(), 'scope' => $scope, 'tables' => []];
        foreach ($queries as $table => $sql) {
            $data['tables'][$table] = Database::all($sql);
        }
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            throw new HttpException(500, 'Sauvegarde impossible : dossier storage/backups non accessible. Rien n\'a été modifié.');
        }
        $path = $dir . '/demo-' . $scope . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || @file_put_contents($path, $json, LOCK_EX) === false) {
            throw new HttpException(500, 'Sauvegarde impossible. Rien n\'a été modifié.');
        }
        return $path;
    }

    private static function backups(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/demo-*.json') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($out, fn ($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    private static function dir(): string
    {
        return APP_ROOT . '/storage/backups';
    }

    private function confirmed(): void
    {
        if (input('confirmed') !== '1') {
            $this->redirect('/admin/demo', 'Action non confirmée.', 'error');
        }
    }
}
