#!/usr/bin/env php
<?php
declare(strict_types=1);

/*
 * Usage:
 *   php bin/seed.php               reference data only: roles, permissions, super administrator
 *   php bin/seed.php --programme   adds the academy programme, flagged DEMO and hidden from the public until the
 *                                  management adopts it (Données de démonstration). Allowed in production.
 *   php bin/seed.php --catalogue   same as --programme, but shown on the public site with the « démonstration » mention
 *   php bin/seed.php --demo        sample programme plus demonstration accounts (staff, trainers, a test participant)
 *   php bin/seed.php --programme --adopt
 *                                  loads the programme and adopts it at once as the academy's official programme,
 *                                  as Données de démonstration › Adopter would (JSON backup first, one transaction).
 *                                  For an academy that has already reviewed and approved this programme.
 *
 * The real programme of the academy is entered by its team from the administration.
 *
 * The super administrator is created from ADMIN_EMAIL / ADMIN_PASSWORD. If ADMIN_PASSWORD is empty,
 * a random password is generated and printed once.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;

Database::connect();
$demo = in_array('--demo', $argv, true);
$programmeOnly = in_array('--programme', $argv, true);
$catalogue = $demo || $programmeOnly || in_array('--catalogue', $argv, true);
$production = Env::get('APP_ENV') === 'production';
$adopt = in_array('--adopt', $argv, true);
if ($adopt && ($demo || !$catalogue)) {
    fwrite(STDERR, "--adopt goes with --programme (or --catalogue), never with --demo.\n");
    exit(1);
}
if ($production && ($demo || ($catalogue && !$programmeOnly))) {
    fwrite(STDERR, "Demonstration accounts cannot be loaded in production. Use --programme to load the programme only.\n");
    exit(1);
}

$now = now();
$roles = [
    'super_admin' => ['Super administrateur', 'Accès complet, gestion des rôles, des permissions et des données de démonstration'],
    'director_general' => ['Directeur général', 'Supervision de l\'ensemble de l\'académie, validation des contenus'],
    'academic_director' => ['Directeur académique', 'Formations, programmes, formateurs, validation des contenus et résultats'],
    'admin' => ['Administrateur', 'Administration générale de la plateforme'],
    'director' => ['Administrateur pédagogique', 'Admissions, préparation des programmes, calendrier et certifications'],
    'hr_manager' => ['Responsable des ressources humaines', 'Formateurs et personnel de l\'académie'],
    'accountant' => ['Responsable financier', 'Abonnements, transactions, factures, remboursements et rapports financiers'],
    'trainer' => ['Formateur', 'Ses cours, ses étudiants et la correction des évaluations qui lui sont attribuées'],
    'secretary' => ['Secrétaire administratif', 'Admissions, dossiers des étudiants et planning des séances'],
    'student' => ['Étudiant', 'Participant inscrit à une formation'],
];
$newRoles = [];
foreach ($roles as $slug => [$name, $desc]) {
    if (!Database::value('SELECT 1 FROM roles WHERE slug = ?', [$slug])) {
        $newRoles[] = $slug;
    }
    Database::query('INSERT INTO roles (slug, name, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)', [$slug, $name, $desc]);
}
$permissions = [
    'applications.manage' => ['Examiner les candidatures', 'Admissions'],
    'students.view' => ['Consulter les étudiants', 'Étudiants'],
    'students.manage' => ['Suspendre ou réactiver un étudiant', 'Étudiants'],
    'trainers.manage' => ['Gérer les formateurs', 'Personnel'],
    'staff.view' => ['Consulter les fiches du personnel', 'Personnel'],
    'staff.manage' => ['Gérer les fiches du personnel', 'Personnel'],
    'programmes.manage' => ['Gérer les formations, parcours et unités d\'enseignement', 'Pédagogie'],
    'courses.manage' => ['Rédiger modules, chapitres, leçons et ressources', 'Pédagogie'],
    'content.all' => ['Intervenir sur tous les contenus (sinon : uniquement ses modules)', 'Pédagogie'],
    'sessions.manage' => ['Programmer, modifier, reporter et annuler les séances', 'Pédagogie'],
    'content.review' => ['Examiner, valider ou refuser les contenus soumis', 'Validation'],
    'content.publish' => ['Publier, dépublier et archiver les contenus', 'Validation'],
    'assessments.manage' => ['Créer et modifier les évaluations', 'Évaluations'],
    'grading.manage' => ['Corriger les évaluations', 'Évaluations'],
    'results.view' => ['Consulter les résultats des étudiants', 'Évaluations'],
    'academic.view' => ['Consulter le tableau de bord académique', 'Pilotage'],
    'certificates.view' => ['Consulter les certifications', 'Certification'],
    'certificates.issue' => ['Valider et délivrer un certificat', 'Certification'],
    'certificates.revoke' => ['Révoquer un certificat', 'Certification'],
    'billing.view' => ['Consulter abonnements et transactions', 'Finances'],
    'billing.manage' => ['Gérer échéances, relances et résiliations', 'Finances'],
    'billing.refund' => ['Traiter les remboursements', 'Finances'],
    'notifications.send' => ['Envoyer des notifications', 'Communication'],
    'reports.view' => ['Consulter statistiques et rapports', 'Pilotage'],
    'exports.run' => ['Exporter les données (Excel, PDF)', 'Pilotage'],
    'users.manage' => ['Gérer les comptes du personnel', 'Administration'],
    'roles.manage' => ['Gérer les rôles et permissions', 'Administration'],
    'audit.view' => ['Consulter le journal d\'audit', 'Administration'],
    'demo.manage' => ['Gérer les données de démonstration', 'Administration'],
    'institution.manage' => ['Modifier l\'identité légale de l\'établissement', 'Administration'],
];
$newPerms = [];
foreach ($permissions as $slug => [$name, $grp]) {
    if (!Database::value('SELECT 1 FROM permissions WHERE slug = ?', [$slug])) {
        $newPerms[] = $slug;
    }
    Database::query('INSERT INTO permissions (slug, name, grp) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), grp = VALUES(grp)', [$slug, $name, $grp]);
}
$academic = ['programmes.manage', 'courses.manage', 'content.all', 'sessions.manage', 'assessments.manage', 'grading.manage', 'results.view', 'academic.view'];
$matrix = [
    'admin' => array_values(array_diff(array_keys($permissions), ['roles.manage', 'demo.manage'])),
    'director_general' => array_merge($academic, ['applications.manage', 'students.view', 'trainers.manage', 'staff.view', 'staff.manage', 'content.review', 'content.publish', 'certificates.view', 'billing.view', 'notifications.send', 'reports.view', 'exports.run', 'users.manage', 'audit.view', 'demo.manage', 'institution.manage']),
    'academic_director' => array_merge($academic, ['applications.manage', 'students.view', 'trainers.manage', 'staff.view', 'content.review', 'content.publish', 'certificates.view', 'certificates.issue', 'certificates.revoke', 'notifications.send', 'reports.view', 'exports.run']),
    'director' => array_merge($academic, ['applications.manage', 'students.view', 'trainers.manage', 'certificates.view', 'certificates.issue', 'certificates.revoke', 'notifications.send', 'reports.view', 'exports.run']),
    'hr_manager' => ['trainers.manage', 'staff.view', 'staff.manage'],
    'trainer' => ['students.view', 'courses.manage', 'assessments.manage', 'grading.manage', 'results.view', 'certificates.view', 'certificates.issue'],
    'accountant' => ['students.view', 'billing.view', 'billing.manage', 'billing.refund', 'reports.view', 'exports.run'],
    'secretary' => ['applications.manage', 'students.view', 'sessions.manage', 'notifications.send', 'staff.view'],
];
$grant = function (string $role, string $perm): void {
    Database::query('INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT r.id, p.id FROM roles r, permissions p WHERE r.slug = ? AND p.slug = ?', [$role, $perm]);
};
if (!Database::value('SELECT COUNT(*) FROM role_permissions')) {
    foreach ($matrix as $role => $perms) {
        foreach ($perms as $p) {
            $grant($role, $p);
        }
    }
} else {
    // Existing installation: the matrix already edited by the academy is kept. Only roles and
    // permissions created by this version receive their default grants.
    foreach ($matrix as $role => $perms) {
        foreach ($perms as $p) {
            if (in_array($role, $newRoles, true) || in_array($p, $newPerms, true)) {
                $grant($role, $p);
            }
        }
    }
}
$roleId = fn (string $slug): int => (int) Database::value('SELECT id FROM roles WHERE slug = ?', [$slug]);

// Super administrator
$adminEmail = (string) Env::get('ADMIN_EMAIL', 'admin@psda.local');
if (!Database::value('SELECT id FROM users WHERE email = ?', [$adminEmail])) {
    $pwd = (string) Env::get('ADMIN_PASSWORD', '');
    $generated = false;
    if ($pwd === '' || !Auth::passwordIsStrong($pwd)) {
        $pwd = 'Psda' . bin2hex(random_bytes(6)) . 'A9';
        $generated = true;
    }
    Database::insert('users', ['role_id' => $roleId('super_admin'), 'email' => $adminEmail, 'password_hash' => Auth::hash($pwd), 'first_name' => 'Administrateur', 'last_name' => 'PSDA', 'status' => 'active', 'created_at' => $now]);
    echo "Super administrator: $adminEmail" . ($generated ? "  password: $pwd  (change it after first login)" : '') . "\n";
}

if (!$catalogue) {
    echo "Reference data ready. The academy's programme is entered from the administration.\n";
    exit(0);
}

// Sample programme, flagged DEMO: it illustrates the platform and is never presented as the official programme.
// Visible on the public site (always labelled) when first loaded; the super administrator can hide it later.
$firstLoad = !Database::value('SELECT COUNT(*) FROM courses WHERE is_demo = 1');
// With --programme the programme stays off the public site until the management adopts it.
$showPublic = $programmeOnly ? '0' : '1';
Database::query('INSERT INTO settings (`key`, `value`, updated_at) VALUES ("demo_public", ?, ?) ON DUPLICATE KEY UPDATE `value` = IF(?, VALUES(`value`), `value`)', [$showPublic, $now, $firstLoad ? 1 : 0]);
$cat = require APP_ROOT . '/database/seeds/catalogue.php';
$moduleIds = [];
foreach ($cat['modules'] as $num => $m) {
    $id = Database::value('SELECT id FROM modules WHERE slug = ?', [$m['slug']]);
    if (!$id) {
        $id = Database::insert('modules', [
            'slug' => $m['slug'], 'number' => $num, 'title' => $m['title'], 'department' => $m['department'],
            'summary' => $m['summary'], 'objectives' => $m['objectives'], 'skills' => $m['skills'],
            'prerequisites' => $m['prerequisites'], 'materials' => $m['materials'], 'evaluation' => $m['evaluation'],
            'duration_hours' => $m['hours'], 'duration_weeks' => $m['weeks'], 'restricted_note' => $m['restricted'],
            'status' => 'published', 'is_demo' => 1, 'created_at' => $now,
        ]);
        foreach ($m['lessons'] as $pos => [$title, $type, $minutes, $restricted, $body]) {
            Database::insert('lessons', ['module_id' => $id, 'title' => $title, 'type' => $type, 'body' => $body, 'duration_minutes' => $minutes, 'position' => $pos + 1, 'is_restricted' => $restricted ? 1 : 0, 'status' => 'published', 'is_demo' => 1, 'created_at' => $now]);
        }
        $aid = Database::insert('assessments', ['module_id' => $id, 'title' => 'Évaluation du module ' . $num, 'instructions' => 'Questionnaire à choix multiples. Pour les questions à réponses multiples, toutes les bonnes réponses doivent être cochées. Seuil de réussite : 70 %.', 'pass_mark' => 70, 'duration_minutes' => 20, 'max_attempts' => 3, 'status' => 'published', 'is_demo' => 1, 'created_at' => $now]);
        foreach ($m['quiz'] as $qpos => $q) {
            $qid = Database::insert('questions', ['assessment_id' => $aid, 'body' => $q[0], 'type' => $q[2] ?? 'single', 'points' => 1, 'position' => $qpos + 1]);
            foreach ($q[1] as $apos => [$abody, $ok]) {
                Database::insert('answers', ['question_id' => $qid, 'body' => $abody, 'is_correct' => $ok, 'position' => $apos + 1]);
            }
        }
    }
    $moduleIds[$num] = (int) $id;
}
foreach ($cat['courses'] as $c) {
    $cid = Database::value('SELECT id FROM courses WHERE slug = ?', [$c['slug']]);
    if (!$cid) {
        $cid = Database::insert('courses', ['slug' => $c['slug'], 'code' => $c['code'], 'title' => $c['title'], 'department' => $c['department'], 'summary' => $c['summary'], 'duration_months' => $c['duration_months'], 'price_per_quarter' => (int) Env::get('PRICE_PER_QUARTER', 360000), 'currency' => 'XOF', 'status' => 'published', 'position' => $c['position'], 'is_demo' => 1, 'created_at' => $now]);
        $pos = 1;
        foreach ($c['modules'] as $num => $mandatory) {
            Database::insert('course_modules', ['course_id' => $cid, 'module_id' => $moduleIds[$num], 'position' => $pos++, 'is_mandatory' => $mandatory]);
        }
    }
}
// Module 7 (common core, unit CI-UE1) was added after the first release: on an installation where the integrated
// cycle already exists it is linked at the head of the cycle, as long as the cycle is still the sample programme.
$common = require APP_ROOT . '/database/seeds/module-common.php';
$ci = Database::one('SELECT id, is_demo FROM courses WHERE slug = "cycle-integre"');
if ($ci && isset($moduleIds[7]) && !Database::value('SELECT COUNT(*) FROM course_modules WHERE course_id = ? AND module_id = ?', [$ci['id'], $moduleIds[7]])) {
    if ((int) $ci['is_demo'] === 1) {
        Database::transaction(function () use ($ci, $moduleIds): void {
            Database::query('UPDATE course_modules SET position = position + 1 WHERE course_id = ?', [$ci['id']]);
            Database::insert('course_modules', ['course_id' => $ci['id'], 'module_id' => $moduleIds[7], 'position' => 1, 'is_mandatory' => 1]);
        });
    } else {
        echo "Module 7 created as DEMO; the integrated cycle has been adopted, so link it from the administration after review.\n";
    }
}
// Seeded values corrected in later releases. Each is replaced only while it still holds the original value,
// so a value the academy has changed is never overwritten.
$corrections = [
    ['courses', 'slug = "cycle-integre"', 'total_hours', '368', '408'],
    ['courses', 'slug = "cycle-integre"', 'summary', 'Le parcours complet de l\'académie : les six modules des deux départements, de la protection rapprochée au protocole diplomatique, sur quatre trimestres.', $cat['courses'][0]['summary']],
    ['courses', 'slug = "cycle-integre"', 'programme', '<h3>Trimestre 1</h3><p>Module 1 : Protection rapprochée des hautes personnalités. Module 3 : Protocole présidentiel.</p><h3>Trimestre 2</h3><p>Module 2 : Sécurité présidentielle et institutionnelle. Module 4 : Protocole diplomatique.</p><h3>Trimestre 3</h3><p>Module 5 : Intelligence et analyse des menaces.</p><h3>Trimestre 4</h3><p>Module 6 : Gestion des opérations de sécurité, puis projet de synthèse et soutenance.</p>', null],
    ['teaching_units', 'code = "CI-UE2"', 'hours', '48', '60'],
    ['teaching_units', 'code = "CI-UE1"', 'description', 'Droit applicable, éthique professionnelle et communication institutionnelle.', 'Module 7 : droit applicable, éthique professionnelle et communication institutionnelle.'],
];
$enrCourses = (require APP_ROOT . '/database/seeds/enrichment.php')['courses'];
$corrections[2][4] = $enrCourses['cycle-integre']['programme'];
foreach ($corrections as [$table, $where, $column, $old, $new]) {
    Database::query("UPDATE $table SET $column = ? WHERE $where AND $column = ?", [$new, $old]);
}

// Enrichment of the sample programme. Idempotent, and it never overwrites the academy's work:
// only empty programme fields are filled, only lessons never edited since seeding are enriched,
// and chapters, units, lessons or assessments are added only when absent.
$enr = require APP_ROOT . '/database/seeds/enrichment.php';
$box = function (string $title, array $items, bool $ordered = false): string {
    $tag = $ordered ? 'ol' : 'ul';
    return '<aside><h4>' . $title . '</h4><' . $tag . '>' . implode('', array_map(fn ($i) => '<li>' . htmlspecialchars($i, ENT_QUOTES, 'UTF-8') . '</li>', $items)) . '</' . $tag . '></aside>';
};
$added = 0;
foreach ($enr['courses'] as $slug => $data) {
    $c = Database::one('SELECT * FROM courses WHERE slug = ? AND is_demo = 1', [$slug]);
    if (!$c) {
        continue;
    }
    $fill = [];
    foreach ($data as $k => $v) {
        if ($k !== 'tracks' && array_key_exists($k, $c) && ($c[$k] === null || trim((string) $c[$k]) === '' || (string) $c[$k] === '0')) {
            $fill[$k] = $v;
        }
    }
    if ($fill) {
        Database::update('courses', $fill, 'id = :id', ['id' => $c['id']]);
        $added += count($fill);
    }
    if (!Database::value('SELECT COUNT(*) FROM tracks WHERE course_id = ?', [$c['id']]) && !Database::value('SELECT COUNT(*) FROM teaching_units WHERE course_id = ?', [$c['id']])) {
        $unitPos = 1;
        foreach ($data['tracks'] as $tpos => [$title, $desc, $units]) {
            $tid = Database::insert('tracks', ['course_id' => $c['id'], 'title' => $title, 'description' => $desc, 'position' => $tpos + 1, 'created_at' => $now]);
            foreach ($units as [$code, $utitle, $hours, $udesc]) {
                Database::insert('teaching_units', ['course_id' => $c['id'], 'track_id' => $tid, 'code' => $code, 'title' => $utitle, 'description' => $udesc, 'hours' => $hours, 'position' => $unitPos++, 'created_at' => $now]);
                $added++;
            }
        }
    }
}
foreach ($enr['modules'] as $slug => $data) {
    $mid = (int) Database::value('SELECT id FROM modules WHERE slug = ? AND is_demo = 1', [$slug]);
    if (!$mid) {
        continue;
    }
    foreach ($data['resources'] ?? [] as $rpos => [$title, $desc, $url]) {
        if (!Database::value('SELECT id FROM resources WHERE owner_type = "module" AND owner_id = ? AND url = ?', [$mid, $url])) {
            Database::insert('resources', ['owner_type' => 'module', 'owner_id' => $mid, 'kind' => 'link', 'title' => mb_substr($title, 0, 190), 'description' => $desc, 'url' => $url, 'is_downloadable' => 0, 'position' => $rpos + 1, 'is_demo' => 1, 'created_at' => $now]);
            $added++;
        }
    }
    foreach ($data['new'] as [$title, $kind, $minutes, $restricted, $body]) {
        if (!Database::value('SELECT id FROM lessons WHERE module_id = ? AND title = ?', [$mid, $title])) {
            Database::insert('lessons', ['module_id' => $mid, 'title' => $title, 'kind' => $kind, 'type' => 'text', 'body' => $body, 'duration_minutes' => $minutes,
                'position' => (int) Database::value('SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?', [$mid]),
                'is_restricted' => $restricted ? 1 : 0, 'status' => 'published', 'is_demo' => 1, 'created_at' => $now]);
            $added++;
        }
    }
    foreach ($data['lessons'] as $title => $l) {
        $row = Database::one('SELECT id, body FROM lessons WHERE module_id = ? AND title = ? AND is_demo = 1 AND updated_at IS NULL', [$mid, $title]);
        if ($row && !str_contains((string) $row['body'], '<h4>Objectifs de la leçon</h4>')) {
            $body = $box('Objectifs de la leçon', $l['goals']) . $row['body'] . $l['more'] . $box('À retenir', $l['keep']) . $box('Pour vérifier vos acquis', $l['check'], true);
            Database::update('lessons', ['body' => $body], 'id = :id', ['id' => $row['id']]);
            $added++;
        }
    }
    if (!Database::value('SELECT COUNT(*) FROM chapters WHERE module_id = ?', [$mid])) {
        foreach ($data['chapters'] as $cpos => [$title, $summary, $lessonTitles]) {
            $chid = Database::insert('chapters', ['module_id' => $mid, 'title' => $title, 'summary' => $summary, 'position' => $cpos + 1, 'status' => 'published', 'is_demo' => 1, 'created_at' => $now]);
            foreach ($lessonTitles as $lpos => $lt) {
                Database::query('UPDATE lessons SET chapter_id = ?, position = ? WHERE module_id = ? AND title = ? AND chapter_id IS NULL', [$chid, $lpos + 1, $mid, $lt]);
            }
            $added++;
        }
    }
    [$atitle, $akind, $instructions, $minutes, $questions] = $data['assessment'];
    if (!Database::value('SELECT id FROM assessments WHERE module_id = ? AND title = ?', [$mid, $atitle])) {
        $aid = Database::insert('assessments', ['module_id' => $mid, 'title' => $atitle, 'kind' => $akind, 'instructions' => $instructions, 'pass_mark' => 50, 'grading_scale' => 20,
            'duration_minutes' => $minutes, 'max_attempts' => 1, 'status' => 'published', 'is_demo' => 1, 'created_at' => $now]);
        foreach ($questions as $qpos => [$body, $type, $points, $guidance]) {
            Database::insert('questions', ['assessment_id' => $aid, 'body' => $body, 'type' => $type, 'points' => $points, 'guidance' => $guidance, 'position' => $qpos + 1]);
        }
        $added++;
    }
}
// Teaching units: each module of the programme is placed in the unit that covers it, per formation.
// Only empty placements are filled.
$placements = [
    'cycle-integre' => ['CI-UE1' => [$common['slug']], 'CI-UE2' => ['intelligence-analyse-menaces'], 'CI-UE3' => ['protection-rapprochee'], 'CI-UE4' => ['securite-presidentielle-institutionnelle', 'gestion-operations-securite'], 'CI-UE5' => ['protocole-presidentiel', 'protocole-diplomatique']],
    'presidential-security' => ['PS-UE1' => ['protection-rapprochee'], 'PS-UE2' => ['securite-presidentielle-institutionnelle'], 'PS-UE3' => ['intelligence-analyse-menaces'], 'PS-UE4' => ['gestion-operations-securite']],
    'diplomatic-protocol' => ['DP-UE1' => ['protocole-presidentiel'], 'DP-UE2' => ['protocole-diplomatique']],
];
if (Database::value('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "course_modules" AND COLUMN_NAME = "unit_id"')) {
    foreach ($placements as $courseSlug => $units) {
        foreach ($units as $code => $moduleSlugs) {
            foreach ($moduleSlugs as $moduleSlug) {
                $added += Database::query('UPDATE course_modules cm JOIN courses c ON c.id = cm.course_id JOIN modules m ON m.id = cm.module_id
                    JOIN teaching_units u ON u.course_id = c.id AND u.code = ?
                    SET cm.unit_id = u.id WHERE c.slug = ? AND m.slug = ? AND cm.unit_id IS NULL', [$code, $courseSlug, $moduleSlug])->rowCount();
            }
        }
    }
}

// In-depth content: an « Approfondissement » section for each course lesson and a complete brief for each exercise.
// Applied by module slug, whether or not the programme has been adopted, but only to lessons never edited by the academy.
$depth = array_merge_recursive(
    require APP_ROOT . '/database/seeds/depth-security-a.php',
    require APP_ROOT . '/database/seeds/depth-security-b.php',
    require APP_ROOT . '/database/seeds/depth-protocol.php',
    [$common['slug'] => $common['depth']],
);
foreach ($depth as $slug => $parts) {
    $mid = (int) Database::value('SELECT id FROM modules WHERE slug = ?', [$slug]);
    if (!$mid) {
        continue;
    }
    foreach ($parts['depth'] ?? [] as $title => $html) {
        $row = Database::one('SELECT id, body FROM lessons WHERE module_id = ? AND title = ? AND updated_at IS NULL', [$mid, $title]);
        if (!$row || str_contains((string) $row['body'], '<h3>Approfondissement</h3>')) {
            continue;
        }
        $body = (string) $row['body'];
        $at = strpos($body, '<aside><h4>À retenir</h4>');
        $body = $at === false ? $body . $html : substr($body, 0, $at) . $html . substr($body, $at);
        Database::update('lessons', ['body' => $body], 'id = :id', ['id' => $row['id']]);
        $added++;
    }
    foreach ($parts['practice'] ?? [] as $title => $html) {
        $row = Database::one('SELECT id, body FROM lessons WHERE module_id = ? AND title = ? AND updated_at IS NULL', [$mid, $title]);
        if ($row && !str_contains((string) $row['body'], "<h3>Grille d'évaluation</h3>")) {
            Database::update('lessons', ['body' => $html], 'id = :id', ['id' => $row['id']]);
            $added++;
        }
    }
}
echo "Reference data and programme ready" . ($added ? ", $added enrichment(s) applied" : '') . ".\n";
if ($adopt) {
    $result = App\Services\ProgrammeAdoption::adopt();
    Database::query('UPDATE settings SET `value` = "0", updated_at = ? WHERE `key` = "demo_public"', [$now]);
    echo $result
        ? "Programme adopted as the academy's official programme: {$result['courses']} formation(s), {$result['modules']} module(s). Backup: storage/backups/{$result['backup']}.\n"
        : "Nothing left to adopt: the programme is already official.\n";
}

if (!$demo) {
    exit(0);
}

// ----- Demonstration environment (never in production) --------------------------
$demoPwd = (string) Env::get('DEMO_PASSWORD', 'Demo2026Psda');
$staff = [
    ['direction@demo.psda.local', 'director', 'Claire', 'MENSAH'],
    ['formateur@demo.psda.local', 'trainer', 'Samuel', 'KOUASSI'],
    ['protocole@demo.psda.local', 'trainer', 'Aïcha', 'DIALLO'],
    ['comptable@demo.psda.local', 'accountant', 'Jean', 'TRAORÉ'],
    ['admin@demo.psda.local', 'admin', 'Fatou', 'NDIAYE'],
];
foreach ($staff as [$email, $role, $first, $last]) {
    if (Database::value('SELECT id FROM users WHERE email = ?', [$email])) {
        continue;
    }
    $uid = Database::insert('users', ['role_id' => $roleId($role), 'email' => $email, 'password_hash' => Auth::hash($demoPwd), 'first_name' => $first, 'last_name' => $last, 'status' => 'active', 'is_demo' => 1, 'created_at' => $now]);
    if ($role === 'trainer' || $role === 'director') {
        $isProtocol = $email === 'protocole@demo.psda.local';
        Database::insert('trainers', [
            'user_id' => $uid, 'trainer_number' => 'FOR-' . strtoupper(substr(md5($email), 0, 6)),
            'title' => $role === 'director' ? 'Directrice des études' : ($isProtocol ? 'Formatrice en protocole' : 'Formateur en sécurité institutionnelle'),
            'specialty' => $isProtocol ? 'Protocole présidentiel et diplomatique' : ($role === 'director' ? 'Ingénierie pédagogique' : 'Protection des personnalités, gestion des risques'),
            'bio' => 'Profil de démonstration : ce formateur n\'existe pas.', 'can_certify' => 1, 'signature_name' => $first . ' ' . $last, 'status' => 'active', 'is_public' => 0, 'is_demo' => 1, 'created_at' => $now,
        ]);
    }
}
// Demonstration staff records: fictitious people, flagged DEMO, never shown publicly.
if (!Database::value('SELECT COUNT(*) FROM staff_members WHERE is_demo = 1')) {
    foreach ([
        ['Fatou', 'NDIAYE', 'Responsable administrative', 'administration', 'admin@demo.psda.local'],
        ['Claire', 'MENSAH', 'Directrice des études', 'pedagogical_direction', 'direction@demo.psda.local'],
        ['Jean', 'TRAORÉ', 'Responsable financier', 'finance', 'comptable@demo.psda.local'],
    ] as [$first, $last, $position, $dept, $email]) {
        Database::insert('staff_members', [
            'user_id' => Database::value('SELECT id FROM users WHERE email = ?', [$email]) ?: null,
            'first_name' => $first, 'last_name' => $last, 'position' => $position, 'department' => $dept,
            'responsibilities' => 'Fiche de démonstration : cette personne n\'existe pas.', 'status' => 'active', 'is_demo' => 1, 'created_at' => $now,
        ]);
    }
}
$trainerSec = (int) Database::value('SELECT t.id FROM trainers t JOIN users u ON u.id = t.user_id WHERE u.email = "formateur@demo.psda.local"');
$trainerPro = (int) Database::value('SELECT t.id FROM trainers t JOIN users u ON u.id = t.user_id WHERE u.email = "protocole@demo.psda.local"');
Database::query('UPDATE modules SET trainer_id = ? WHERE department = "security" AND trainer_id IS NULL AND is_demo = 1', [$trainerSec]);
Database::query('UPDATE modules SET trainer_id = ? WHERE department = "protocol" AND trainer_id IS NULL AND is_demo = 1', [$trainerPro]);
// The demonstration director is shown as pedagogical lead of the sample programme (both are DEMO).
Database::query('UPDATE courses SET lead_user_id = (SELECT id FROM users WHERE email = "direction@demo.psda.local") WHERE is_demo = 1 AND lead_user_id IS NULL');

// Calendar for the coming weeks
if (!Database::value('SELECT COUNT(*) FROM course_sessions')) {
    $courseId = (int) Database::value('SELECT id FROM courses WHERE slug = "cycle-integre"');
    $start = new DateTimeImmutable('next monday 09:00');
    $plan = [[1, 'Séminaire d\'ouverture du cycle', 'seminar'], [1, 'Fondamentaux de la protection', 'in_person'], [3, 'Atelier : conducteur de cérémonie', 'workshop'], [2, 'Gouvernance de la sécurité institutionnelle', 'in_person'], [5, 'Exercice de cellule de crise', 'practical'], [4, 'Simulation de sommet international', 'workshop'], [6, 'Planification d\'un événement officiel', 'practical'], [1, 'Évaluation intermédiaire', 'exam']];
    foreach ($plan as $i => [$num, $title, $kind]) {
        $s = $start->modify('+' . ($i * 3) . ' days');
        Database::insert('course_sessions', ['course_id' => $courseId, 'module_id' => $moduleIds[$num], 'trainer_id' => in_array($num, [3, 4], true) ? $trainerPro : $trainerSec, 'title' => $title, 'kind' => $kind, 'starts_at' => $s->format('Y-m-d H:i:s'), 'ends_at' => $s->modify('+3 hours')->format('Y-m-d H:i:s'), 'location' => $i % 2 ? 'Salle de conférence A' : 'Amphithéâtre principal', 'is_demo' => 1, 'created_at' => $now]);
    }
}

// A demonstration participant. Payments go through the sandbox gateway and are flagged TEST.
if (!Database::value('SELECT id FROM users WHERE email = "etudiant@demo.psda.local"')) {
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $course = Database::one('SELECT * FROM courses WHERE slug = "cycle-integre"');
    $tmp = tempnam(sys_get_temp_dir(), 'psda');
    file_put_contents($tmp, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    $file = ['name' => 'document-demo.pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];
    $res = App\Services\ApplicationService::submit([
        'last_name' => 'Koné', 'first_name' => 'Ibrahim', 'birth_date' => '1988-04-12', 'nationality' => 'Ivoirienne',
        'country_of_residence' => 'Côte d\'Ivoire', 'email' => 'etudiant@demo.psda.local', 'phone' => '+225 07 00 00 00 00',
        'profession' => 'Responsable sûreté', 'organization' => 'Organisation de démonstration', 'education_level' => 'Master',
        'experience_years' => '9', 'experience_summary' => 'Profil de démonstration.', 'course_id' => (string) $course['id'],
        'password' => $demoPwd, 'password_confirmation' => $demoPwd, 'accept_terms' => '1', 'accept_privacy' => '1', 'auto_renew' => '1',
    ], ['doc_identity' => $file, 'doc_cv' => $file, 'doc_diploma' => $file], '127.0.0.1');
    if (!$res['ok']) {
        print_r($res['errors']);
        exit(1);
    }
    $uid = (int) $res['application']['user_id'];
    $inst = Database::one('SELECT i.id FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id WHERE s.user_id = ? AND i.sequence = 1', [$uid]);
    App\Services\Payment\GatewayFactory::swap('sandbox', new App\Services\Payment\SandboxGateway());
    putenv('PAYMENT_PROVIDER=sandbox');
    App\Core\Env::set('PAYMENT_PROVIDER', 'sandbox');
    App\Services\PaymentService::startInstallmentPayment((int) $inst['id'], $uid, 'card');
    $ref = (string) Database::value('SELECT reference FROM transactions WHERE installment_id = ? ORDER BY id DESC LIMIT 1', [$inst['id']]);
    Database::update('transactions', ['provider_status' => 'SANDBOX_APPROVED'], 'reference = :r', ['r' => $ref]);
    App\Services\PaymentService::confirm($ref);
    $directorId = (int) Database::value('SELECT id FROM users WHERE email = "direction@demo.psda.local"');
    App\Services\ApplicationService::decide((int) $res['application']['id'], 'approved', 'Dossier complet.', $directorId);
    // Some learning progress on module 1
    foreach (Database::all('SELECT id FROM lessons WHERE module_id = ? ORDER BY position LIMIT 4', [$moduleIds[1]]) as $l) {
        App\Services\LearningService::completeLesson($uid, (int) $l['id']);
    }
    @unlink($tmp);
}
echo "Demonstration environment ready. Staff and participant accounts use the password defined in DEMO_PASSWORD.\n";
