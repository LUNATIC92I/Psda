<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Mailer;
use App\Core\Upload;
use App\Core\Validator;
use App\Services\Numbers;
use App\Services\NotificationService;

/**
 * Trainers: complete professional profile entered by the academy (never invented), account status,
 * assignments and an opt-in public profile. Demonstration profiles can never be published.
 */
final class TrainerController extends Controller
{
    private const TEXT = ['bio' => 4000, 'diplomas' => 4000, 'certifications' => 4000, 'experience' => 6000, 'availability' => 2000];

    public function index(): void
    {
        $status = array_key_exists((string) ($_GET['statut'] ?? ''), PERSON_STATUSES) ? (string) $_GET['statut'] : '';
        $rows = Database::all('SELECT t.*, u.first_name, u.last_name, u.email, u.status AS user_status,
                (SELECT COUNT(*) FROM modules m WHERE m.trainer_id = t.id) + (SELECT COUNT(*) FROM module_trainers mt WHERE mt.trainer_id = t.id) AS modules,
                (SELECT COUNT(*) FROM course_trainers ct WHERE ct.trainer_id = t.id) AS courses
            FROM trainers t JOIN users u ON u.id = t.user_id' . ($status ? ' WHERE t.status = "' . $status . '"' : '') . ' ORDER BY FIELD(t.status, "active", "pending", "suspended", "former"), u.last_name');
        $counts = array_column(Database::all('SELECT status, COUNT(*) AS n FROM trainers GROUP BY status'), 'n', 'status');
        $this->view('admin/trainers', ['rows' => $rows, 'status' => $status, 'counts' => $counts, 'pageTitle' => 'Formateurs'], 'dashboard');
    }

    public function create(): void
    {
        $this->view('admin/trainer', ['t' => [], 'courses' => [], 'modules' => [], 'assignCourses' => [], 'assignModules' => [], 'pageTitle' => 'Nouveau formateur'], 'dashboard');
    }

    public function store(): void
    {
        $v = Validator::make($_POST, ['first_name' => 'required|name', 'last_name' => 'required|name', 'email' => 'required|email'], ['first_name' => 'Prénom', 'last_name' => 'Nom', 'email' => 'E-mail de connexion']);
        $errors = $v->errors();
        $d = $v->validated();
        if (!$errors && Database::value('SELECT 1 FROM users WHERE email = ?', [mb_strtolower($d['email'])])) {
            $errors['email'] = 'Cette adresse est déjà utilisée par un compte.';
        }
        $profile = $this->profile($errors);
        if ($errors) {
            $this->back($errors, 'Fiche formateur incomplète : ' . reset($errors));
        }
        $files = $this->files($errors);
        if ($errors) {
            $this->back($errors, reset($errors));
        }
        $tmp = 'Psda' . bin2hex(random_bytes(5)) . 'A1';
        $name = $d['first_name'] . ' ' . mb_strtoupper($d['last_name']);
        $tid = Database::transaction(function () use ($d, $tmp, $profile, $files, $name) {
            $uid = Database::insert('users', [
                'role_id' => (int) Database::value('SELECT id FROM roles WHERE slug = "trainer"'), 'email' => mb_strtolower($d['email']),
                'password_hash' => Auth::hash($tmp), 'first_name' => $d['first_name'], 'last_name' => mb_strtoupper($d['last_name']),
                'status' => self::userStatus($profile['status']), 'created_at' => now(),
            ]);
            return Database::insert('trainers', $profile + $files + [
                'user_id' => $uid, 'trainer_number' => 'FOR-' . Numbers::random(6), 'slug' => ProgrammeController::uniqueSlug('trainers', $name),
                'signature_name' => $name, 'created_at' => now(),
            ]);
        });
        Audit::log('trainer.created', 'trainer', $tid);
        Mailer::send(mb_strtolower($d['email']), 'PSDA : votre compte formateur', '<p>Un compte formateur a été créé pour vous sur la plateforme de l\'académie.</p><p>Identifiant : ' . e($d['email']) . '<br>Mot de passe provisoire : <strong>' . e($tmp) . '</strong></p><p>Merci de le modifier dès votre première connexion via « Mot de passe oublié ».</p>');
        NotificationService::many(NotificationService::staffWith('academic.view'), 'trainer.created', 'Nouveau formateur', $name . ' (' . $profile['specialty'] . ') a été ajouté au corps enseignant.', '/admin/formateurs/' . $tid, false);
        $this->redirect('/admin/formateurs/' . $tid, 'Formateur enregistré. Ses identifiants lui ont été envoyés par e-mail.');
    }

    public function show(string $id): void
    {
        $t = $this->find($id);
        $assignCourses = array_map('intval', array_column(Database::all('SELECT course_id FROM course_trainers WHERE trainer_id = ?', [$t['id']]), 'course_id'));
        $assignModules = array_map('intval', array_column(Database::all('SELECT module_id FROM module_trainers WHERE trainer_id = ?', [$t['id']]), 'module_id'));
        $this->view('admin/trainer', [
            't' => $t, 'assignCourses' => $assignCourses, 'assignModules' => $assignModules,
            'courses' => Database::all('SELECT id, title, code, is_demo FROM courses WHERE status <> "archived" ORDER BY position'),
            'modules' => Database::all('SELECT id, number, title, trainer_id, is_demo FROM modules WHERE status <> "archived" ORDER BY number'),
            'sessions' => Database::all('SELECT id, title, starts_at, status FROM course_sessions WHERE trainer_id = ? AND ends_at >= ? ORDER BY starts_at LIMIT 10', [$t['id'], now()]),
            'pageTitle' => $t['first_name'] . ' ' . $t['last_name'],
        ], 'dashboard');
    }

    public function update(string $id): void
    {
        $t = $this->find($id);
        $errors = [];
        $v = Validator::make($_POST, ['first_name' => 'required|name', 'last_name' => 'required|name'], ['first_name' => 'Prénom', 'last_name' => 'Nom']);
        $errors = $v->errors();
        $profile = $this->profile($errors, $t);
        $files = $errors ? [] : $this->files($errors);
        if ($errors) {
            $this->back($errors, 'Fiche non enregistrée : ' . reset($errors));
        }
        $d = $v->validated();
        Database::transaction(function () use ($t, $d, $profile, $files) {
            Database::update('trainers', $profile + $files + ['updated_at' => now()], 'id = :id', ['id' => $t['id']]);
            Database::update('users', ['first_name' => $d['first_name'], 'last_name' => mb_strtoupper($d['last_name']), 'status' => self::userStatus($profile['status']), 'updated_at' => now()], 'id = :id', ['id' => $t['user_id']]);
            if (Auth::can('programmes.manage')) {
                $courses = array_filter(array_map('intval', (array) ($_POST['courses'] ?? [])));
                $modules = array_filter(array_map('intval', (array) ($_POST['modules'] ?? [])));
                Database::query('DELETE FROM course_trainers WHERE trainer_id = ?', [$t['id']]);
                foreach (array_unique($courses) as $c) {
                    Database::query('INSERT IGNORE INTO course_trainers (course_id, trainer_id) SELECT id, ? FROM courses WHERE id = ?', [$t['id'], $c]);
                }
                Database::query('DELETE FROM module_trainers WHERE trainer_id = ?', [$t['id']]);
                foreach (array_unique($modules) as $m) {
                    Database::query('INSERT IGNORE INTO module_trainers (module_id, trainer_id) SELECT id, ? FROM modules WHERE id = ? AND (trainer_id IS NULL OR trainer_id <> ?)', [$t['id'], $m, $t['id']]);
                }
            }
        });
        foreach (['photo_path', 'cv_path'] as $k) {
            if (!empty($files[$k]) && $t[$k] && ($abs = Upload::absolute($t[$k]))) {
                @unlink($abs);
            }
        }
        $changes = array_keys(array_filter($profile, fn ($v, $k) => (string) ($t[$k] ?? '') !== (string) $v, ARRAY_FILTER_USE_BOTH));
        Audit::log('trainer.updated', 'trainer', (int) $t['id'], ['fields' => $changes, 'status' => $profile['status'], 'public' => $profile['is_public']]);
        $this->redirect('/admin/formateurs/' . $t['id'], 'Fiche formateur enregistrée.');
    }

    public function photo(string $id): void
    {
        $t = $this->find($id);
        $this->notFoundUnless($t['photo_path']);
        Upload::stream($t['photo_path'], 'photo', $this->mime($t['photo_path']));
    }

    public function cv(string $id): void
    {
        $t = $this->find($id);
        $this->notFoundUnless($t['cv_path']);
        Upload::stream($t['cv_path'], 'CV-' . preg_replace('/[^A-Za-z0-9]+/', '-', $t['last_name']) . '.pdf', 'application/pdf');
    }

    public function card(string $id): void
    {
        $t = Database::one('SELECT t.*, u.first_name, u.last_name FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        $this->view('documents/trainer-card', ['t' => $t, 'pageTitle' => 'Carte formateur'], 'document');
    }

    private function find(string $id): array
    {
        $t = Database::one('SELECT t.*, u.first_name, u.last_name, u.email, u.last_login_at FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        return $t;
    }

    private static function userStatus(string $trainerStatus): string
    {
        return match ($trainerStatus) {
            'active' => 'active', 'suspended' => 'suspended', default => 'inactive',
        };
    }

    private function profile(array &$errors, array $current = []): array
    {
        $v = Validator::make($_POST, [
            'title' => 'required|max:120', 'specialty' => 'required|max:160', 'country' => 'max:80', 'languages' => 'max:190',
            'pro_email' => 'email|max:190', 'pro_phone' => 'phone', 'status' => 'required|in:' . implode(',', array_keys(PERSON_STATUSES)),
        ], ['title' => 'Fonction', 'specialty' => 'Spécialité', 'country' => 'Pays', 'languages' => 'Langues', 'pro_email' => 'E-mail professionnel', 'pro_phone' => 'Téléphone professionnel', 'status' => 'Statut']);
        $errors += $v->errors();
        $d = array_map(fn ($x) => is_string($x) ? trim($x) : '', $v->validated());
        $out = [
            'title' => $d['title'], 'specialty' => $d['specialty'], 'country' => $d['country'] ?: null, 'languages' => $d['languages'] ?: null,
            'pro_email' => $d['pro_email'] !== '' ? mb_strtolower($d['pro_email']) : null, 'pro_phone' => $d['pro_phone'] ?: null, 'status' => $d['status'] ?: 'pending',
            'can_certify' => input('can_certify') ? 1 : 0,
        ];
        foreach (self::TEXT as $k => $max) {
            $val = trim(str_replace("\r", '', (string) input($k, '')));
            if (mb_strlen($val) > $max) {
                $errors[$k] = 'Texte trop long (' . $max . ' caractères maximum).';
            }
            $out[$k] = $val !== '' ? $val : null;
        }
        $wantsPublic = (bool) input('is_public');
        if ($wantsPublic) {
            if (!empty($current['is_demo'])) {
                $errors['is_public'] = 'Un profil de démonstration ne peut pas être publié : il ne correspond à aucune personne réelle.';
            } elseif ($out['status'] !== 'active') {
                $errors['is_public'] = 'Seul un formateur actif peut avoir un profil public.';
            } elseif (!$out['bio']) {
                $errors['is_public'] = 'Rédigez la présentation avant de publier le profil.';
            } elseif (!input('public_consent')) {
                $errors['public_consent'] = 'Confirmez que le formateur a autorisé la publication de son profil.';
            }
        }
        $out['is_public'] = $wantsPublic && !isset($errors['is_public']) && !isset($errors['public_consent']) ? 1 : 0;
        if ($out['can_certify'] && $out['status'] !== 'active') {
            $out['can_certify'] = 0;
        }
        return $out;
    }

    private function files(array &$errors): array
    {
        $out = [];
        foreach (['photo' => ['photo_path', Upload::IMAGE_TYPES, 3], 'cv' => ['cv_path', ['application/pdf' => 'pdf'], 8]] as $field => [$col, $types, $mb]) {
            $f = $_FILES[$field] ?? null;
            if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $out[$col] = Upload::store($f, 'people/trainers', $types, $mb * 1024 * 1024)['path'];
            } catch (\RuntimeException $e) {
                $errors[$field] = $e->getMessage();
            }
        }
        return $out;
    }

    private function mime(string $path): string
    {
        return ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? throw new HttpException(404);
    }
}
