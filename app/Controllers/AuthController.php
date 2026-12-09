<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Mailer;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->view('auth/login', ['pageTitle' => 'Connexion']);
    }

    public function login(): void
    {
        $email = (string) input('email', '');
        $res = Auth::attempt($email, (string) ($_POST['password'] ?? ''), client_ip());
        if (!$res['ok']) {
            Audit::log('auth.failed', null, null, ['email' => mb_substr($email, 0, 190)]);
            Session::setOld(['email' => $email]);
            $this->redirect('/connexion', $res['error'], 'error');
        }
        $intended = Session::get('_intended');
        Session::forget('_intended');
        $home = Auth::homePath();
        // Only follow an intended URL that belongs to the same area as the role.
        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')
            && (str_starts_with($intended, $home) || str_starts_with($intended, '/inscription') || str_starts_with($intended, '/paiement'))) {
            Response::redirect($intended);
        }
        $this->redirect($home, 'Bienvenue, ' . Auth::user()['first_name'] . '.');
    }

    public function logout(): void
    {
        Auth::logout();
        Session::start();
        $this->redirect('/', 'Vous êtes déconnecté.');
    }

    public function forgotForm(): void
    {
        $this->view('auth/forgot', ['pageTitle' => 'Mot de passe oublié']);
    }

    public function forgot(): void
    {
        $email = mb_strtolower((string) input('email', ''));
        // Same answer whether or not the account exists (no user enumeration).
        $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? Database::one('SELECT id, first_name FROM users WHERE email = ? AND status = "active"', [$email]) : null;
        $recent = $user ? (int) Database::value('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > ?', [$user['id'], gmdate('Y-m-d H:i:s', time() - 3600)]) : 0;
        if ($user && $recent < 3) {
            $token = bin2hex(random_bytes(32));
            Database::insert('password_resets', ['user_id' => $user['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600), 'created_at' => now()]);
            Mailer::send($email, 'PSDA : réinitialisation de votre mot de passe',
                '<p>Une demande de réinitialisation de mot de passe a été effectuée pour votre compte.</p><p><a href="' . e(absolute_url('/mot-de-passe/' . $token)) . '">Choisir un nouveau mot de passe</a></p><p>Ce lien est valable une heure. Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message.</p>');
            Audit::log('auth.reset_requested', 'user', $user['id']);
        }
        $this->redirect('/connexion', 'Si un compte correspond à cette adresse, un lien de réinitialisation vient d\'être envoyé.', 'info');
    }

    private function findReset(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::one('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), now()]);
    }

    public function resetForm(string $token): void
    {
        if (!$this->findReset($token)) {
            $this->redirect('/mot-de-passe', 'Ce lien n\'est plus valide. Formulez une nouvelle demande.', 'error');
        }
        $this->view('auth/reset', ['token' => $token, 'pageTitle' => 'Nouveau mot de passe']);
    }

    public function reset(string $token): void
    {
        $reset = $this->findReset($token);
        if (!$reset) {
            $this->redirect('/mot-de-passe', 'Ce lien n\'est plus valide.', 'error');
        }
        $v = Validator::make($_POST, ['password' => 'required|password|confirmed'], ['password' => 'Mot de passe']);
        if ($v->fails()) {
            $this->back($v->errors(), 'Le mot de passe ne respecte pas les règles.');
        }
        Database::update('users', ['password_hash' => Auth::hash((string) $_POST['password']), 'updated_at' => now()], 'id = :id', ['id' => $reset['user_id']]);
        Database::update('password_resets', ['used_at' => now()], 'user_id = :u AND used_at IS NULL', ['u' => $reset['user_id']]);
        Audit::log('auth.password_reset', 'user', $reset['user_id']);
        $this->redirect('/connexion', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
    }
}
