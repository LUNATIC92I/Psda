<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require APP_ROOT . '/app/helpers.php';

App\Core\Env::load(getenv('PSDA_ENV_FILE') ?: APP_ROOT . '/.env');
date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');

if (App\Core\Env::get('APP_DEBUG') && App\Core\Env::get('APP_ENV') !== 'production') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
