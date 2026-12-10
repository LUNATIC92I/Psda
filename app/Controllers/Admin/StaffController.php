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

/**
 * Administrative staff records. Internal only: these records are never shown on the public site.
 * Every entry is typed by the academy from real information; nothing is generated.
 */
final class StaffController extends Controller
{
    public function index(): void
    {
        $dept = array_key_exists((string) ($_GET['service'] ?? ''), STAFF_DEPARTMENTS) ? (string) $_GET['service'] : '';
        $status = array_key_exists((string) ($_GET['statut'] ?? ''), PERSON_STATUSES) ? (string) $_GET['statut'] : '';
        $where = ['1=1'];
        $params = [];
        if ($dept) {
            $where[] = 's.department = ?';
            $params[] = $dept;
        }
        if ($status) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }
        $rows = Database::all('SELECT s.*, u.email AS account_email, r.name AS role_name FROM staff_members s
            LEFT JOIN users u ON u.id = s.user_id LEFT JOIN roles r ON r.id = u.role_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY FIELD(s.status, "active", "pending", "suspended", "former"), s.department, s.last_name', $params);
        $counts = array_column(Database::all('SELECT department, COUNT(*) AS n FROM staff_members GROUP BY department'), 'n', 'department');
        $this->view('admin/staff', ['rows' => $rows, 'dept' => $dept, 'status' => $status, 'counts' => $counts, 'pageTitle' => 'Personnel administratif'], 'dashboard');
    }

    public function create(): void
    {
        $this->guard();
        $this->view('admin/staff-member', ['s' => [], 'accounts' => $this->accounts(null), 'pageTitle' => 'Nouvelle fiche du personnel'], 'dashboard');
    }

    public function store(): void
    {
        $this->guard();
        $errors = [];
        $data = $this->data($errors, null);
        $files = $errors ? [] : $this->photo($errors);
        if ($errors) {
            $this->back($errors, 'Fiche non enregistrée : ' . reset($errors));
        }
        $id = Database::transaction(fn () => Database::insert('staff_members', $data + $files + ['created_by' => Auth::id(), 'created_at' => now()]));
        Audit::log('staff.created', 'staff_member', $id, ['department' => $data['department']]);
        $this->redirect('/admin/personnel/' . $id, 'Fiche du personnel enregistrée.');
    }

    public function show(string $id): void
    {
        $s = $this->find($id);
        $this->view('admin/staff-member', ['s' => $s, 'accounts' => $this->accounts((int) $s['id']), 'pageTitle' => $s['first_name'] . ' ' . $s['last_name']], 'dashboard');
    }

    public function update(string $id): void
    {
        $this->guard();
        $s = $this->find($id);
        $errors = [];
        $data = $this->data($errors, $s);
        $files = $errors ? [] : $this->photo($errors);
        if ($errors) {
            $this->back($errors, 'Fiche non enregistrée : ' . reset($errors));
        }
        if (input('remove_photo') && !$files) {
            $files['photo_path'] = null;
        }
        Database::transaction(fn () => Database::update('staff_members', $data + $files + ['updated_at' => now()], 'id = :id', ['id' => $s['id']]));
        if (array_key_exists('photo_path', $files) && $s['photo_path'] && ($abs = Upload::absolute($s['photo_path']))) {
            @unlink($abs);
        }
        $changes = array_keys(array_filter($data, fn ($v, $k) => (string) ($s[$k] ?? '') !== (string) $v, ARRAY_FILTER_USE_BOTH));
        Audit::log('staff.updated', 'staff_member', (int) $s['id'], ['fields' => $changes, 'status' => $data['status']]);
        $this->redirect('/admin/personnel/' . $s['id'], 'Fiche du personnel enregistrée.');
    }

    public function photoFile(string $id): void
    {
        $s = $this->find($id);
        $this->notFoundUnless($s['photo_path']);
        $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo($s['photo_path'], PATHINFO_EXTENSION))] ?? throw new HttpException(404);
        Upload::stream($s['photo_path'], 'photo', $mime);
    }

    private function guard(): void
    {
        if (!Auth::can('staff.manage')) {
            throw new HttpException(403);
        }
    }

    private function find(string $id): array
    {
        $s = Database::one('SELECT s.*, u.email AS account_email, u.status AS account_status, r.name AS role_name FROM staff_members s
            LEFT JOIN users u ON u.id = s.user_id LEFT JOIN roles r ON r.id = u.role_id WHERE s.id = ?', [$this->int($id)]);
        $this->notFoundUnless($s);
        return $s;
    }

    /** Staff accounts (no students, no trainers) not yet linked to another record. */
    private function accounts(?int $self): array
    {
        return Database::all('SELECT u.id, u.first_name, u.last_name, u.email, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id
            LEFT JOIN staff_members s ON s.user_id = u.id
            WHERE r.slug NOT IN ("student", "trainer") AND (s.id IS NULL OR s.id = ?) ORDER BY u.last_name', [$self ?? 0]);
    }

    private function data(array &$errors, ?array $current): array
    {
        $v = Validator::make($_POST, [
            'first_name' => 'required|name', 'last_name' => 'required|name', 'position' => 'required|max:160',
            'department' => 'required|in:' . implode(',', array_keys(STAFF_DEPARTMENTS)),
            'status' => 'required|in:' . implode(',', array_keys(PERSON_STATUSES)),
            'pro_email' => 'email|max:190', 'pro_phone' => 'phone', 'started_on' => 'date', 'user_id' => 'integer',
        ], ['first_name' => 'Prénom', 'last_name' => 'Nom', 'position' => 'Poste', 'department' => 'Service', 'status' => 'Statut',
            'pro_email' => 'E-mail professionnel', 'pro_phone' => 'Téléphone professionnel', 'started_on' => 'Date de prise de fonction', 'user_id' => 'Compte']);
        $errors += $v->errors();
        $d = array_map(fn ($x) => is_string($x) ? trim($x) : '', $v->validated());
        $resp = trim(str_replace("\r", '', (string) input('responsibilities', '')));
        if (mb_strlen($resp) > 4000) {
            $errors['responsibilities'] = 'Texte trop long (4000 caractères maximum).';
        }
        $uid = (int) ($d['user_id'] ?: 0);
        if ($uid && !in_array($uid, array_map('intval', array_column($this->accounts($current ? (int) $current['id'] : null), 'id')), true)) {
            $errors['user_id'] = 'Ce compte ne peut pas être rattaché (compte étudiant, formateur ou déjà lié à une autre fiche).';
        }
        return [
            'first_name' => $d['first_name'], 'last_name' => mb_strtoupper($d['last_name']), 'position' => $d['position'],
            'department' => $d['department'], 'status' => $d['status'] ?: 'pending', 'responsibilities' => $resp !== '' ? $resp : null,
            'pro_email' => $d['pro_email'] !== '' ? mb_strtolower($d['pro_email']) : null, 'pro_phone' => $d['pro_phone'] ?: null,
            'started_on' => $d['started_on'] ?: null, 'user_id' => $uid ?: null,
        ];
    }

    private function photo(array &$errors): array
    {
        $f = $_FILES['photo'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        try {
            return ['photo_path' => Upload::store($f, 'people/staff', Upload::IMAGE_TYPES, 3 * 1024 * 1024)['path']];
        } catch (\RuntimeException $e) {
            $errors['photo'] = $e->getMessage();
            return [];
        }
    }
}
