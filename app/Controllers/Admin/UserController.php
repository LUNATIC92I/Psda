<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Validator;

final class UserController extends Controller
{
    public function index(): void
    {
        $staff = Database::all('SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.last_login_at, r.name AS role, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug <> "student" ORDER BY r.id, u.last_name');
        $roles = Database::all('SELECT * FROM roles ORDER BY id');
        $perms = Database::all('SELECT * FROM permissions ORDER BY grp, id');
        $matrix = [];
        foreach (Database::all('SELECT role_id, permission_id FROM role_permissions') as $rp) {
            $matrix[$rp['role_id']][$rp['permission_id']] = true;
        }
        $this->view('admin/users', compact('staff', 'roles', 'perms', 'matrix') + ['pageTitle' => 'Personnel et rôles'], 'dashboard');
    }

    public function store(): void
    {
        $assignable = Database::all('SELECT id, slug FROM roles WHERE slug NOT IN ("student","trainer")' . (Auth::user()['role_slug'] === 'super_admin' ? '' : ' AND slug <> "super_admin"'));
        $ids = array_column($assignable, 'id');
        $v = Validator::make($_POST, ['first_name' => 'required|name', 'last_name' => 'required|name', 'email' => 'required|email', 'role_id' => 'required|integer'], ['first_name' => 'Prénom', 'last_name' => 'Nom', 'role_id' => 'Rôle']);
        $errors = $v->errors();
        $d = $v->validated();
        if (!$errors && !in_array((int) $d['role_id'], array_map('intval', $ids), true)) $errors['role_id'] = 'Rôle non attribuable.';
        if (!$errors && Database::value('SELECT 1 FROM users WHERE email = ?', [mb_strtolower($d['email'])])) $errors['email'] = 'Cette adresse est déjà utilisée.';
        if ($errors) {
            $this->back($errors, 'Compte non créé.');
        }
        $tmp = 'Psda' . bin2hex(random_bytes(5)) . 'A1';
        $uid = Database::insert('users', ['role_id' => (int) $d['role_id'], 'email' => mb_strtolower($d['email']), 'password_hash' => Auth::hash($tmp), 'first_name' => $d['first_name'], 'last_name' => mb_strtoupper($d['last_name']), 'status' => 'active', 'created_at' => now()]);
        Audit::log('user.created', 'user', $uid, ['role_id' => (int) $d['role_id']]);
        Mailer::send(mb_strtolower($d['email']), 'PSDA : votre accès à l\'administration', '<p>Un compte d\'administration a été créé pour vous.</p><p>Identifiant : ' . e($d['email']) . '<br>Mot de passe provisoire : <strong>' . e($tmp) . '</strong></p><p>Modifiez-le dès votre première connexion via « Mot de passe oublié ».</p>');
        $this->redirect('/admin/utilisateurs', 'Compte créé. Les identifiants ont été envoyés par e-mail.');
    }

    /** Updates the role/permission matrix. Super Admin is implicit (all rights) and never edited here. */
    public function permissions(): void
    {
        $posted = (array) ($_POST['perm'] ?? []);
        $roles = Database::all('SELECT id, slug FROM roles WHERE slug <> "super_admin"');
        $permIds = array_map('intval', array_column(Database::all('SELECT id FROM permissions'), 'id'));
        Database::transaction(function () use ($roles, $posted, $permIds) {
            foreach ($roles as $role) {
                $wanted = array_values(array_intersect($permIds, array_map('intval', array_keys((array) ($posted[$role['id']] ?? [])))));
                if ($role['slug'] === 'student') {
                    $wanted = []; // students never receive back-office permissions
                }
                Database::query('DELETE FROM role_permissions WHERE role_id = ?', [$role['id']]);
                foreach ($wanted as $pid) {
                    Database::insert('role_permissions', ['role_id' => $role['id'], 'permission_id' => $pid]);
                }
            }
        });
        Audit::log('roles.permissions_updated', 'role', null);
        $this->redirect('/admin/utilisateurs', 'Matrice des droits enregistrée.');
    }

    public function audit(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = 50;
        $params = [];
        $where = '1=1';
        if ($q !== '') {
            $where = '(l.action LIKE ? OR l.entity_type LIKE ? OR u.email LIKE ?)';
            $params = ["%$q%", "%$q%", "%$q%"];
        }
        $total = (int) Database::value("SELECT COUNT(*) FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $where", $params);
        $rows = Database::all("SELECT l.*, u.email, CONCAT(u.first_name, ' ', u.last_name) AS who FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id WHERE $where ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        $this->view('admin/audit', compact('rows', 'q', 'page', 'total', 'per') + ['pageTitle' => 'Journal d\'audit'], 'dashboard');
    }
}
