#!/usr/bin/env php
<?php
declare(strict_types=1);

/*
 * Usage: php bin/check.php
 * Prints the go-live checklist (the same as Administration › Mise en service). Secret values are never
 * printed, only whether they are set. Exit code 1 while a blocking point remains.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Readiness;

try {
    Database::connect();
} catch (\Throwable) {
    echo "[À RÉGLER]  Base de données inaccessible : vérifiez DB_HOST, DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env, puis que le serveur MySQL ou MariaDB est démarré.\n";
    exit(1);
}
$groups = Readiness::groups();
$marks = ['blocker' => '[À RÉGLER] ', 'warning' => '[À VÉRIFIER]', 'ok' => '[PRÊT]     '];
foreach ($groups as $title => $items) {
    echo "\n" . $title . "\n";
    foreach ($items as $i) {
        echo '  ' . $marks[$i['level']] . ' ' . $i['title'] . "\n";
        if ($i['level'] !== 'ok') {
            echo '               ' . $i['detail'] . ($i['link'] ? ' (' . $i['link'] . ')' : '') . "\n";
        }
    }
}
$c = Readiness::counts($groups);
echo "\n{$c['blocker']} point(s) à régler, {$c['warning']} à vérifier, {$c['ok']} prêt(s).\n";
exit($c['blocker'] > 0 ? 1 : 0);
