<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function write(string $level, string $message, array $context = []): void
    {
        $line = sprintf("[%s] %s: %s %s\n", gmdate('c'), strtoupper($level), $message, $context ? json_encode($context, JSON_UNESCAPED_UNICODE) : '');
        @file_put_contents(APP_ROOT . '/storage/logs/app-' . gmdate('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    public static function info(string $m, array $c = []): void
    {
        self::write('info', $m, $c);
    }

    public static function error(string $m, array $c = []): void
    {
        self::write('error', $m, $c);
    }
}
