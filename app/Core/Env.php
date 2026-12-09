<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal .env loader. Values are exposed through Env::get() and never echoed.
 */
final class Env
{
    private static array $vars = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (!str_starts_with($value, '"') && !str_starts_with($value, "'")) {
                $value = trim((string) preg_replace('/(^|\s+)#.*$/', '', $value));
            }
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = substr($value, 1, -1);
            }
            // Real environment variables take precedence over the file.
            $real = getenv($key);
            self::$vars[$key] = $real !== false ? $real : $value;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$vars)) {
            $v = self::$vars[$key];
        } else {
            $v = getenv($key);
            if ($v === false) {
                return $default;
            }
        }
        return match (strtolower((string) $v)) {
            'true' => true,
            'false' => false,
            'null', '' => $default,
            default => $v,
        };
    }

    public static function set(string $key, string $value): void
    {
        self::$vars[$key] = $value;
    }
}
