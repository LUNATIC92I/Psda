#!/usr/bin/env php
<?php
declare(strict_types=1);

/*
 * Daily scheduler. Crontab example (every day at 06:15 UTC):
 *   15 6 * * * php /var/www/psda/bin/cron.php >> /var/www/psda/storage/logs/cron.log 2>&1
 */
require dirname(__DIR__) . '/app/bootstrap.php';

App\Core\Database::connect();
$lock = fopen(APP_ROOT . '/storage/cache/cron.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Another run is in progress.\n");
    exit(1);
}
$today = $argv[1] ?? null;
$report = App\Services\BillingScheduler::run($today);
$purge = App\Services\BillingScheduler::purge();
echo json_encode(['date' => $today ?? gmdate('Y-m-d'), 'billing' => $report, 'retention' => $purge]) . "\n";
