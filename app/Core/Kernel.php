<?php
declare(strict_types=1);

namespace App\Core;

final class Kernel
{
    public static function handle(): void
    {
        self::securityHeaders();
        Session::start();
        if (Env::get('APP_ENV') === 'production' && Env::get('FORCE_HTTPS', true) && !self::isHttps()) {
            header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
            exit;
        }
        $GLOBALS['_old'] = Session::pullOld();
        $GLOBALS['_errors'] = Session::pullErrors();
        View::share('flash', Session::pullFlash());

        $router = new Router();
        require APP_ROOT . '/app/routes.php';
        try {
            Database::connect();
            $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
        } catch (HttpException $e) {
            self::error($e->status, $e->getMessage());
        } catch (\Throwable $e) {
            Logger::error($e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            if (Env::get('APP_DEBUG') && Env::get('APP_ENV') !== 'production') {
                http_response_code(500);
                echo '<pre>' . e((string) $e) . '</pre>';
                return;
            }
            self::error(500);
        }
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (Env::get('TRUST_PROXY') && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    private static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' data: blob:; connect-src 'self'; frame-src https://www.youtube-nocookie.com https://player.vimeo.com; form-action 'self' https://checkout.cinetpay.com; base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
        if (Env::get('APP_ENV') === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    private static function error(int $status, string $message = ''): void
    {
        http_response_code($status);
        if (Response::isAjax()) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $message ?: 'Erreur ' . $status]);
            return;
        }
        $titles = [403 => 'Accès réservé', 404 => 'Page introuvable', 405 => 'Méthode non autorisée', 419 => 'Session expirée', 500 => 'Incident technique'];
        try {
            View::show('errors/error', ['status' => $status, 'title' => $titles[$status] ?? 'Erreur', 'message' => $message, 'pageTitle' => $titles[$status] ?? 'Erreur']);
        } catch (\Throwable) {
            echo 'Erreur ' . $status;
        }
    }
}
