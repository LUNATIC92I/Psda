<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Validator;
use App\Services\Numbers;

final class TrainerController extends Controller
{
    public function index(): void
    {
        $rows = Database::all('SELECT t.*, u.first_name, u.last_name, u.email, u.status AS user_status, (SELECT COUNT(*) FROM modules m WHERE m.trainer_id = t.id) AS modules FROM trainers t JOIN users u ON u.id = t.user_id ORDER BY u.last_name');
        $this->view('admin/trainers', ['rows' => $rows, 'pageTitle' => 'Formateurs'], 'dashboard');
    }

    public function store(): void
    {
        $v = Validator::make($_POST, ['first_name' => 'required|name', 'last_name' => 'required|name', 'email' => 'required|email', 'title' => 'required|max:120', 'specialty' => 'required|max:160'], ['first_name' => 'Prénom', 'last_name' => 'Nom', 'title' => 'Fonction', 'specialty' => 'Spécialité']);
        $errors = $v->errors();
        $d = $v->validated();
        if (!$errors && Database::value('SELECT 1 FROM users WHERE email = ?', [mb_strtolower($d['email'])])) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }
        if ($errors) {
            $this->back($errors, 'Formulaire incomplet.');
        }
        $tmp = 'Psda' . bin2hex(random_bytes(5)) . 'A1';
        Database::transaction(function () use ($d, $tmp) {
            $uid = Database::insert('users', ['role_id' => (int) Database::value('SELECT id FROM roles WHERE slug = "trainer"'), 'email' => mb_strtolower($d['email']), 'password_hash' => Auth::hash($tmp), 'first_name' => $d['first_name'], 'last_name' => mb_strtoupper($d['last_name']), 'status' => 'active', 'created_at' => now()]);
            $tid = Database::insert('trainers', ['user_id' => $uid, 'trainer_number' => 'FOR-' . Numbers::random(6), 'title' => $d['title'], 'specialty' => $d['specialty'], 'bio' => mb_substr((string) input('bio', ''), 0, 2000) ?: null, 'can_certify' => input('can_certify') ? 1 : 0, 'signature_name' => $d['first_name'] . ' ' . mb_strtoupper($d['last_name']), 'status' => 'active', 'created_at' => now()]);
            Audit::log('trainer.created', 'trainer', $tid);
        });
        Mailer::send(mb_strtolower($d['email']), 'PSDA : votre compte formateur', '<p>Un compte formateur a été créé pour vous.</p><p>Identifiant : ' . e($d['email']) . '<br>Mot de passe provisoire : <strong>' . e($tmp) . '</strong></p><p>Merci de le modifier dès votre première connexion via « Mot de passe oublié ».</p>');
        $this->redirect('/admin/formateurs', 'Formateur créé. Ses identifiants lui ont été envoyés par e-mail.');
    }

    public function update(string $id): void
    {
        $tid = $this->int($id);
        $t = Database::one('SELECT * FROM trainers WHERE id = ?', [$tid]);
        $this->notFoundUnless($t);
        Database::update('trainers', [
            'title' => mb_substr((string) input('title', $t['title']), 0, 120),
            'specialty' => mb_substr((string) input('specialty', $t['specialty']), 0, 160),
            'can_certify' => input('can_certify') ? 1 : 0,
            'status' => input('status') === 'inactive' ? 'inactive' : 'active',
        ], 'id = :id', ['id' => $tid]);
        Database::update('users', ['status' => input('status') === 'inactive' ? 'inactive' : 'active'], 'id = :id', ['id' => $t['user_id']]);
        Audit::log('trainer.updated', 'trainer', $tid, ['can_certify' => (bool) input('can_certify')]);
        $this->redirect('/admin/formateurs', 'Formateur mis à jour.');
    }

    public function card(string $id): void
    {
        $t = Database::one('SELECT t.*, u.first_name, u.last_name FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$this->int($id)]);
        $this->notFoundUnless($t);
        $this->view('documents/trainer-card', ['t' => $t, 'pageTitle' => 'Carte formateur'], 'document');
    }
}
