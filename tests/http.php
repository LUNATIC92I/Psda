<?php
declare(strict_types=1);

/**
 * HTTP smoke test: starts PHP's built-in server on the test database, then checks every public page,
 * security headers, access control, CSRF and the complete demo payment path through real HTTP requests.
 *
 *   php tests/run.php && php tests/http.php
 *
 * Run tests/run.php first (it rebuilds the test database); this script adds the demonstration accounts.
 */

$testDb = getenv('DB_TEST_DATABASE') ?: 'psda_test';
$port = (int) (getenv('PSDA_TEST_PORT') ?: 8099);
$root = dirname(__DIR__);
$env = [
    'APP_ENV' => 'testing', 'APP_URL' => "http://127.0.0.1:$port", 'APP_BASE_PATH' => '', 'DB_DATABASE' => $testDb,
    'PAYMENT_PROVIDER' => 'sandbox', 'SANDBOX_WEBHOOK_SECRET' => 'test-secret', 'MAIL_DRIVER' => 'log', 'DEMO_PASSWORD' => 'Demo2026Psda',
];
foreach ($env as $k => $v) {
    putenv("$k=$v");
}
exec(escapeshellarg(PHP_BINARY) . " $root/bin/migrate.php --fresh 2>&1 && " . escapeshellarg(PHP_BINARY) . " $root/bin/seed.php --demo 2>&1", $out, $code);
if ($code !== 0) {
    fwrite(STDERR, implode("\n", $out) . "\n");
    exit(1);
}
$server = proc_open([PHP_BINARY, '-d', 'upload_max_filesize=6M', '-d', 'post_max_size=26M', '-S', "127.0.0.1:$port", '-t', "$root/public", "$root/server.php"], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, $root, $env + getenv());
register_shutdown_function(fn () => proc_terminate($server));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}

$base = "http://127.0.0.1:$port";
$jar = tempnam(sys_get_temp_dir(), 'jar');
function req(string $method, string $path, array $data = [], ?string $jarFile = null): array
{
    global $base, $jar;
    $ch = curl_init($base . $path);
    $headers = [];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_COOKIEJAR => $jarFile ?? $jar, CURLOPT_COOKIEFILE => $jarFile ?? $jar,
        CURLOPT_HEADERFUNCTION => function ($ch, $h) use (&$headers) {
            if (str_contains($h, ':')) {
                [$k, $v] = explode(':', $h, 2);
                $headers[strtolower(trim($k))] = trim($v);
            }
            return strlen($h);
        },
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $body = (string) curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    unset($ch);
    return ['status' => $status, 'body' => $body, 'headers' => $headers];
}
function token(string $html): string
{
    return preg_match('/name="_csrf" value="([^"]+)"/', $html, $m) ? $m[1] : '';
}

$passed = 0;
$failed = [];
function t(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "  \033[32mok\033[0m  $name\n";
    } else {
        $failed[] = $name;
        echo "  \033[31mKO\033[0m  $name $detail\n";
    }
}
function clean(string $body): bool
{
    return !preg_match('/(Warning|Notice|Deprecated|Fatal error|Uncaught)\b.*on line/i', $body);
}

echo "\nPages publiques\n";
foreach (['/', '/formations', '/formations/' . 'protection-rapprochee-des-hautes-personnalites', '/departements/presidential-security', '/departements/diplomatic-protocol', '/academie', '/informations/conditions-generales', '/informations/confidentialite', '/informations/paiements', '/informations/mentions-legales', '/verification', '/inscription', '/connexion', '/mot-de-passe'] as $p) {
    $r = req('GET', $p);
    if ($p === '/formations/protection-rapprochee-des-hautes-personnalites' && $r['status'] === 404) {
        continue; // slug depends on the catalogue; covered by /formations
    }
    t("GET $p", $r['status'] === 200 && clean($r['body']), (string) $r['status']);
}
$home = req('GET', '/');
t('En-têtes de sécurité (CSP, nosniff, frame, referrer)', isset($home['headers']['content-security-policy'], $home['headers']['x-content-type-options'], $home['headers']['x-frame-options'], $home['headers']['referrer-policy']));
t('CSP sans script externe', !preg_match("#script-src[^;]*https?://#", $home['headers']['content-security-policy'] ?? ''));
$fresh = req('GET', '/connexion', [], tempnam(sys_get_temp_dir(), 'fj'));
t('Cookie de session HttpOnly et SameSite', (bool) preg_match('/httponly/i', $fresh['headers']['set-cookie'] ?? '') && (bool) preg_match('/samesite=lax/i', $fresh['headers']['set-cookie'] ?? ''), $fresh['headers']['set-cookie'] ?? 'none');
t('Page inconnue : 404', req('GET', '/nexiste-pas')['status'] === 404);
t('Fichiers sensibles non servis', req('GET', '/../.env')['status'] !== 200 && !str_contains(req('GET', '/.env')['body'], 'DB_PASSWORD'));
t('Vérification d\'un code inconnu', str_contains(req('GET', '/verification/ABCDEFGHJKLM')['body'], 'introuvable') || req('GET', '/verification/ABCDEFGHJKLM')['status'] === 404);

echo "\nContrôle d'accès\n";
t('Espace étudiant protégé', req('GET', '/espace')['status'] === 302);
t('Administration protégée', req('GET', '/admin')['status'] === 302);
$r = req('POST', '/connexion', ['email' => 'etudiant@demo.psda.local', 'password' => 'Demo2026Psda']);
t('POST sans jeton CSRF refusé (419)', $r['status'] === 419);
$login = function (string $email, string $file) {
    $tok = token(req('GET', '/connexion', [], $file)['body']);
    return req('POST', '/connexion', ['_csrf' => $tok, 'email' => $email, 'password' => 'Demo2026Psda'], $file);
};
$sj = tempnam(sys_get_temp_dir(), 'sj');
$r = $login('etudiant@demo.psda.local', $sj);
t('Connexion étudiant', $r['status'] === 302 && str_ends_with($r['headers']['location'] ?? '', '/espace'));
foreach (['/espace', '/espace/formations', '/espace/evaluations', '/espace/resultats', '/espace/calendrier', '/espace/abonnement', '/espace/paiements', '/espace/certificats', '/espace/notifications', '/espace/profil', '/espace/carte'] as $p) {
    $r = req('GET', $p, [], $sj);
    t("Étudiant GET $p", $r['status'] === 200 && clean($r['body']), (string) $r['status']);
}
t('Étudiant : administration interdite', req('GET', '/admin', [], $sj)['status'] === 403);
$cj = tempnam(sys_get_temp_dir(), 'cj');
$login('comptable@demo.psda.local', $cj);
t('Comptable : transactions autorisées', req('GET', '/admin/transactions', [], $cj)['status'] === 200);
t('Comptable : candidatures interdites', req('GET', '/admin/candidatures', [], $cj)['status'] === 403);
t('Comptable : matrice des rôles interdite', req('GET', '/admin/utilisateurs', [], $cj)['status'] === 403);
$aj = tempnam(sys_get_temp_dir(), 'aj');
$login('admin@demo.psda.local', $aj);
foreach (['/admin', '/admin/rapports', '/admin/candidatures', '/admin/etudiants', '/admin/formateurs', '/admin/formations', '/admin/calendrier', '/admin/evaluations', '/admin/certifications', '/admin/abonnements', '/admin/echeances', '/admin/transactions', '/admin/remboursements', '/admin/webhooks', '/admin/notifications', '/admin/utilisateurs', '/admin/journal', '/admin/rapports?imprimer=1'] as $p) {
    $r = req('GET', $p, [], $aj);
    t("Admin GET $p", $r['status'] === 200 && clean($r['body']), (string) $r['status']);
}
$x = req('GET', '/admin/export/transactions?format=xlsx', [], $aj);
t('Export Excel', $x['status'] === 200 && str_starts_with($x['body'], 'PK'));
$c = req('GET', '/admin/export/transactions?format=csv', [], $aj);
t('Export CSV avec BOM UTF-8', $c['status'] === 200 && str_starts_with($c['body'], "\xEF\xBB\xBF"));

echo "\nParcours de candidature et paiement (simulateur)\n";
$nj = tempnam(sys_get_temp_dir(), 'nj');
$form = req('GET', '/inscription', [], $nj);
$courseId = preg_match('/name="course_id" value="(\d+)"/', $form['body'], $m) ? $m[1] : (preg_match('/<option value="(\d+)"/', $form['body'], $m) ? $m[1] : '1');
$pdf = tempnam(sys_get_temp_dir(), 'pdf');
file_put_contents($pdf, "%PDF-1.4\n%%EOF\n");
$ch = curl_init("$base/inscription");
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $nj, CURLOPT_COOKIEFILE => $nj, CURLOPT_POST => true, CURLOPT_POSTFIELDS => [
    '_csrf' => token($form['body']), 'last_name' => 'Ndiaye', 'first_name' => 'Fatou', 'birth_date' => '1988-02-03', 'nationality' => 'Sénégalaise',
    'country_of_residence' => 'Sénégal', 'email' => 'fatou@test.local', 'phone' => '+221 77 111 22 33', 'profession' => 'Attachée',
    'education_level' => 'Master', 'experience_years' => '4', 'course_id' => $courseId, 'password' => 'Motdepasse2026', 'password_confirmation' => 'Motdepasse2026',
    'accept_terms' => '1', 'accept_privacy' => '1', 'auto_renew' => '1',
    'doc_identity' => new CURLFile($pdf, 'application/pdf', 'id.pdf'), 'doc_cv' => new CURLFile($pdf, 'application/pdf', 'cv.pdf'), 'doc_diploma' => new CURLFile($pdf, 'application/pdf', 'diplome.pdf'),
]]);
curl_exec($ch);
$loc = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
unset($ch); // flushes the cookie jar (curl_close is a no-op since PHP 8)
t('Candidature envoyée : redirection vers le paiement', (bool) preg_match('#/inscription/paiement/(CAND-[\w-]+)$#', $loc, $m), $loc);
$number = $m[1] ?? '';
$pay = req('GET', "/inscription/paiement/$number", [], $nj);
t('Récapitulatif financier affiché (360 000 FCFA)', $pay['status'] === 200 && str_contains(preg_replace('/\s|\x{202F}|\x{00A0}|&nbsp;|&#8239;/u', '', $pay['body']), '360000FCFA'), $pay['status'] . ' ' . ($pay['headers']['location'] ?? ''));
$action = preg_match('#<form[^>]+action="([^"]*/inscription/paiement/[^"]+)"#', $pay['body'], $mm) ? parse_url(html_entity_decode($mm[1]), PHP_URL_PATH) : "/inscription/paiement/$number";
$r = req('POST', $action, ['_csrf' => token($pay['body']), 'channel' => 'card', 'confirm_amount' => '1'], $nj);
t('Paiement initié chez le prestataire (simulateur)', $r['status'] === 302 && str_contains($r['headers']['location'] ?? '', '/paiement/test/'), ($r['headers']['location'] ?? '') . ' ' . $r['status']);
$sbxPath = parse_url($r['headers']['location'] ?? '', PHP_URL_PATH);
$sbx = req('GET', (string) $sbxPath, [], $nj);
t('Page du simulateur clairement marquée TEST', $sbx['status'] === 200 && stripos($sbx['body'], 'test') !== false);
$dec = preg_match('#<form[^>]+action="([^"]+)"#', $sbx['body'], $mm) ? parse_url(html_entity_decode($mm[1]), PHP_URL_PATH) : '';
$r = req('POST', (string) $dec, ['_csrf' => token($sbx['body']), 'decision' => 'approve'], $nj);
$ret = req('GET', (string) parse_url($r['headers']['location'] ?? '', PHP_URL_PATH), [], $nj);
t('Retour : paiement confirmé côté serveur', $ret['status'] === 200 && (stripos($ret['body'], 'confirmé') !== false || stripos($ret['body'], 'réussi') !== false));
$wh = req('POST', '/webhooks/sandbox', ['reference' => 'TX0']);
t('Webhook non signé refusé', in_array($wh['status'], [400, 401], true), (string) $wh['status']);

echo "\n" . ($failed ? "\033[31m" . count($failed) . " échec(s)\033[0m, " : '') . "$passed réussi(s)\n";
exit($failed ? 1 : 0);
