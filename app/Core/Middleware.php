<?php
declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function run(string $name): void
    {
        [$key, $arg] = array_pad(explode(':', $name, 2), 2, null);
        switch ($key) {
            case 'csrf':
                if (!Csrf::verify(Csrf::fromRequest())) {
                    throw new HttpException(419, 'Jeton de sécurité expiré. Rechargez la page.');
                }
                break;
            case 'auth':
                if (!Auth::check()) {
                    Session::put('_intended', $_SERVER['REQUEST_URI'] ?? '/');
                    Response::redirect('/connexion');
                }
                break;
            case 'guest':
                if (Auth::check()) {
                    Response::redirect(Auth::homePath());
                }
                break;
            case 'staff':
                if (!Auth::check()) {
                    Response::redirect('/connexion');
                }
                if (Auth::user()['role_slug'] === 'student') {
                    throw new HttpException(403);
                }
                break;
            case 'student':
                if (!Auth::check()) {
                    Session::put('_intended', $_SERVER['REQUEST_URI'] ?? '/');
                    Response::redirect('/connexion');
                }
                if (Auth::user()['role_slug'] !== 'student') {
                    Response::redirect('/admin');
                }
                break;
            case 'perm':
                if (!Auth::can((string) $arg)) {
                    throw new HttpException(403);
                }
                break;
        }
    }
}
