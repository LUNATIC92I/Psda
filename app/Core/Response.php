<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    /** Thrown instead of exit() so tests can intercept redirects. */
    public static bool $testing = false;

    public static function redirect(string $path, int $status = 302): never
    {
        $url = str_starts_with($path, 'http') ? $path : url($path);
        if (self::$testing) {
            throw new RedirectSignal($url);
        }
        header('Location: ' . $url, true, $status);
        exit;
    }

    public static function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url((string) Env::get('APP_URL', ''), PHP_URL_HOST);
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === ($host ?: ($_SERVER['HTTP_HOST'] ?? ''))) {
            self::redirect($ref);
        }
        self::redirect($fallback);
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (self::$testing) {
            throw new RedirectSignal('json');
        }
        exit;
    }

    public static function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }
}

final class RedirectSignal extends \RuntimeException
{
    public function __construct(public readonly string $target)
    {
        parent::__construct($target);
    }
}
