<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;

/**
 * Adoption of the sample programme as the academy's official programme, from the administration
 * (Données de démonstration) or from the command line (bin/seed.php --programme --adopt).
 * A JSON backup is written first; the change runs in one transaction. Fictitious trainers and
 * pedagogical leads are detached, demonstration sessions stay flagged DEMO.
 */
final class ProgrammeAdoption
{
    /** @return array{courses:int,modules:int,backup:string}|null null when there is nothing to adopt */
    public static function adopt(): ?array
    {
        $ids = fn (string $sql, array $p = []) => array_map('intval', array_column(Database::all($sql, $p), 'id'));
        $courses = $ids('SELECT id FROM courses WHERE is_demo = 1 AND status <> "archived"');
        if (!$courses) {
            return null;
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
        return ['courses' => count($courses), 'modules' => count($modules), 'backup' => basename($backup)];
    }

    public static function snapshot(string $scope, array $queries): string
    {
        $data = ['created_at' => now(), 'by_user' => Auth::id(), 'scope' => $scope, 'tables' => []];
        foreach ($queries as $table => $sql) {
            $data['tables'][$table] = Database::all($sql);
        }
        $dir = APP_ROOT . '/storage/backups';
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
}
