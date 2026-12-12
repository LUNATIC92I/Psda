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
    'PAYMENT_PROVIDER' => 'sandbox', 'SANDBOX_WEBHOOK_SECRET' => 'test-secret', 'MAIL_DRIVER' => 'log', 'DEMO_PASSWORD' => 'Demo2026Psda', 'ADMIN_PASSWORD' => 'Superadmin2026Test',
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

echo "\nAdministration académique et rôles\n";
require $root . '/app/bootstrap.php';
$db = fn (string $sql, array $p = []) => App\Core\Database::value($sql, $p);
$dj = tempnam(sys_get_temp_dir(), 'dj');
$login('direction@demo.psda.local', $dj);
foreach (['/admin/academique', '/admin/formations', '/admin/formations/nouvelle', '/admin/validation', '/admin/corrections', '/admin/resultats', '/admin/calendrier', '/admin/formateurs', '/admin/formateurs/nouveau', '/admin/formateurs/1', '/admin/evaluations'] as $p) {
    $r = req('GET', $p, [], $dj);
    t("Direction pédagogique GET $p", $r['status'] === 200 && clean($r['body']), (string) $r['status']);
}
t('Direction pédagogique : personnel administratif non autorisé', req('GET', '/admin/personnel', [], $dj)['status'] === 403);
$tj = tempnam(sys_get_temp_dir(), 'tj');
$login('formateur@demo.psda.local', $tj);
t('Formateur : ses modules accessibles', req('GET', '/admin/formations', [], $tj)['status'] === 200);
foreach (['/admin/formations/nouvelle', '/admin/demo', '/admin/personnel', '/admin/formateurs', '/admin/academique'] as $p) {
    t("Formateur : $p interdit", req('GET', $p, [], $tj)['status'] === 403);
}
foreach (['/admin/academique', '/admin/corrections', '/admin/resultats', '/admin/formations'] as $p) {
    t("Comptable : $p interdit", req('GET', $p, [], $cj)['status'] === 403);
}
foreach (['/admin/personnel', '/admin/personnel/nouveau', '/admin/academique'] as $p) {
    $r = req('GET', $p, [], $aj);
    t("Admin GET $p", $r['status'] === 200 && clean($r['body']), (string) $r['status']);
}
t('Admin : données de démonstration réservées à la direction', req('GET', '/admin/demo', [], $aj)['status'] === 403);
$staffForm = req('GET', '/admin/personnel/nouveau', [], $aj);
$r = req('POST', '/admin/personnel', ['_csrf' => token($staffForm['body']), 'first_name' => 'Awa', 'last_name' => 'Sarr', 'position' => 'Chargée des admissions', 'department' => 'admissions', 'status' => 'active'], $aj);
$staffId = (int) $db('SELECT id FROM staff_members WHERE last_name = "SARR"');
t('Fiche du personnel créée', $r['status'] === 302 && $staffId > 0);
$pubAll = req('GET', '/formateurs')['body'] . req('GET', '/academie')['body'];
t('Personnel et formateurs fictifs absents du site public', !str_contains($pubAll, 'SARR') && !preg_match('/KOUASSI|DIALLO/', $pubAll));
$demoSlug = (string) $db('SELECT slug FROM trainers WHERE is_demo = 1 AND slug IS NOT NULL LIMIT 1');
t('Profil de formateur fictif introuvable publiquement', $demoSlug === '' || req('GET', '/formateurs/' . $demoSlug)['status'] === 404);

echo "\nRecueils et contenus enrichis\n";
$mslug = (string) $db('SELECT m.slug FROM modules m JOIN course_modules cm ON cm.module_id = m.id JOIN enrollments e ON e.course_id = cm.course_id JOIN users u ON u.id = e.user_id WHERE u.email = "etudiant@demo.psda.local" AND m.status = "published" ORDER BY m.number LIMIT 1');
$book = req('GET', "/espace/modules/$mslug/recueil", [], $sj);
t('Recueil imprimable du module (participant inscrit)', $book['status'] === 200 && clean($book['body']) && str_contains($book['body'], 'Exemplaire personnel') && str_contains($book['body'], 'Objectifs de la leçon'), (string) $book['status']);
t('Recueil refusé hors espace participant', req('GET', "/espace/modules/$mslug/recueil", [], $aj)['status'] !== 200 && req('GET', "/espace/modules/$mslug/recueil")['status'] === 302);
$mod = req('GET', "/espace/modules/$mslug", [], $sj)['body'];
t('Module : chapitres, exercices et textes officiels', str_contains($mod, 'Recueil imprimable') && str_contains($mod, 'chap') && (str_contains($mod, 'legal.un.org') || $mslug !== 'protection-rapprochee'));
$pub = req('GET', '/formations/' . (string) $db('SELECT slug FROM modules WHERE is_demo = 1 ORDER BY number LIMIT 1'));
t('Page publique : aucun formateur fictif nommé, chapitres affichés', $pub['status'] === 200 && !preg_match('/KOUASSI|DIALLO|MENSAH/', $pub['body']) && str_contains($pub['body'], 'programme__chap'));
t('Page publique : répartition en ligne et présentiel', str_contains($pub['body'], 'de cours en ligne') && str_contains($pub['body'], 'en présentiel encadré'));
$lessonId = (int) $db('SELECT l.id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.slug = ? AND l.body LIKE "%<h3>Approfondissement</h3>%" LIMIT 1', [$mslug]);
$lp = req('GET', "/espace/lecons/$lessonId", [], $sj);
t('Leçon approfondie affichée au participant', $lp['status'] === 200 && clean($lp['body']) && str_contains($lp['body'], 'Approfondissement') && str_contains($lp['body'], 'Erreurs fréquentes'), (string) $lp['status']);

echo "\nDocuments et images pédagogiques\n";
$mid = (int) $db('SELECT id FROM modules WHERE slug = ?', [$mslug]);
$upload = function (string $path, array $fields) use ($aj, $base) {
    $tok = token(req('GET', '/admin/formations', [], $aj)['body']);
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $aj, CURLOPT_COOKIEFILE => $aj, CURLOPT_POST => true, CURLOPT_POSTFIELDS => ['_csrf' => $tok] + $fields]);
    $body = (string) curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    unset($ch);
    return ['status' => $status, 'body' => $body];
};
$r = $upload('/admin/ressources', ['owner_type' => 'module', 'owner_id' => (string) $mid, 'title' => 'Fiche de test', 'kind' => 'document', 'back' => '/admin/formations', 'file' => new CURLFile($pdf, 'application/pdf', 'fiche.pdf')]);
$resId = (int) $db('SELECT id FROM resources WHERE owner_type = "module" AND owner_id = ? AND title = "Fiche de test" ORDER BY id DESC LIMIT 1', [$mid]);
t('Document joint à un module', $r['status'] === 302 && $resId > 0, (string) $r['status']);
$d = req('GET', "/admin/ressources/$resId", [], $aj);
t('Téléchargement par l\'équipe pédagogique', $d['status'] === 200 && str_starts_with($d['body'], '%PDF'), (string) $d['status']);
$d = req('GET', "/espace/ressources/$resId", [], $sj);
t('Téléchargement par le participant inscrit', $d['status'] === 200 && str_starts_with($d['body'], '%PDF'), (string) $d['status']);
t('Document refusé hors périmètre (comptable)', req('GET', "/admin/ressources/$resId", [], $cj)['status'] === 403);
t('Document inconnu : 404', req('GET', '/espace/ressources/999999', [], $sj)['status'] === 404 && req('GET', '/admin/ressources/0', [], $aj)['status'] === 404);
$png = tempnam(sys_get_temp_dir(), 'png');
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$r = $upload('/admin/medias', ['owner_type' => 'module', 'owner_id' => (string) $mid, 'image' => new CURLFile($png, 'image/png', 'schema.png')]);
$json = json_decode($r['body'], true) ?: [];
$mediaPath = (string) parse_url((string) ($json['url'] ?? ''), PHP_URL_PATH);
t('Image téléversée depuis l\'éditeur', $r['status'] === 200 && ($json['ok'] ?? false) && str_starts_with($mediaPath, '/medias/'), $r['status'] . ' ' . $r['body']);
$i = req('GET', $mediaPath, [], $sj);
t('Image servie au participant inscrit', $i['status'] === 200 && str_starts_with($i['body'], "\x89PNG"), (string) $i['status']);
t('Image inconnue : 404', req('GET', '/medias/999999', [], $sj)['status'] === 404 && req('GET', '/medias/abc', [], $aj)['status'] === 404);
t('Image non servie sans connexion', req('GET', $mediaPath)['status'] === 302);
$tok = token(req('GET', '/admin/formations', [], $aj)['body']);
req('POST', "/admin/ressources/$resId/supprimer", ['_csrf' => $tok, 'back' => '/admin/formations'], $aj);
t('Document retiré', (int) $db('SELECT COUNT(*) FROM resources WHERE id = ?', [$resId]) === 0);
@unlink($png);

echo "\nAttestations de fondateur\n";
$tok = token(req('GET', '/admin/attestations', [], $aj)['body']);
$before = (int) $db('SELECT COUNT(*) FROM founder_attestations');
req('POST', '/admin/attestations', ['_csrf' => $tok, 'holder_name' => 'Titulaire Test', 'quality' => 'Président', 'signatory_name' => 'Signataire Test', 'signatory_role' => 'Directeur général'], $aj);
req('POST', '/admin/attestations', ['_csrf' => $tok, 'holder_name' => 'Titulaire Test', 'quality' => 'Fondateur', 'founded_on' => '2999-01-01', 'signatory_name' => 'Signataire Test', 'signatory_role' => 'Directeur général'], $aj);
t('Qualité hors liste ou date future refusées', (int) $db('SELECT COUNT(*) FROM founder_attestations') === $before);
$r = req('POST', '/admin/attestations', ['_csrf' => $tok, 'holder_name' => 'Titulaire Test', 'quality' => 'Fondateur', 'founded_on' => '2025-03-01', 'signatory_name' => 'Signataire Test', 'signatory_role' => 'Directeur général'], $aj);
$fa = App\Core\Database::one('SELECT * FROM founder_attestations ORDER BY id DESC LIMIT 1');
$doc = req('GET', '/admin/attestations/' . $fa['id'], [], $aj);
t('Attestation délivrée, document sans mention de formation suivie', $r['status'] === 302 && $fa['holder_name'] === 'Titulaire Test' && $doc['status'] === 200 && clean($doc['body'])
    && str_contains($doc['body'], 'Attestation de qualité de fondateur') && str_contains($doc['body'], "n'atteste d'aucune formation suivie") && !str_contains($doc['body'], 'a suivi avec assiduité'));
$v = req('GET', '/verification/' . $fa['verification_code']);
t('Attestation vérifiable publiquement', $v['status'] === 200 && str_contains($v['body'], 'Attestation authentique') && str_contains($v['body'], 'Titulaire Test'));
t('Attestations réservées à la direction', req('GET', '/admin/attestations', [], $dj)['status'] === 403 && req('GET', '/admin/attestations/' . $fa['id'], [], $sj)['status'] !== 200);
req('POST', '/admin/attestations/' . $fa['id'] . '/revoquer', ['_csrf' => $tok, 'reason' => 'Erreur de saisie'], $aj);
t('Attestation révoquée affichée comme telle', str_contains(req('GET', '/verification/' . $fa['number'])['body'], 'Attestation révoquée'));

echo "\nTronc commun\n";
$r = req('GET', '/formations/cadre-juridique-deontologie-communication');
t('Module VII public, présenté comme tronc commun', $r['status'] === 200 && clean($r['body']) && str_contains($r['body'], 'Module VII') && str_contains($r['body'], 'Tronc commun des deux départements'));
$r = req('GET', '/formations');
t('Catalogue : module VII étiqueté tronc commun', $r['status'] === 200 && clean($r['body']) && str_contains($r['body'], 'dept-tag--general'));

echo "\nMise en service\n";
$r = req('GET', '/admin/mise-en-service', [], $aj);
t('Liste de mise en service établie à partir des données réelles', $r['status'] === 200 && clean($r['body'])
    && str_contains($r['body'], 'Environnement de production') && str_contains($r['body'], 'Paiements CinetPay')
    && str_contains($r['body'], 'Identité légale') && str_contains($r['body'], 'Volumes horaires des unités'));
t('Aucune valeur secrète affichée', !str_contains($r['body'], 'test-secret') && !str_contains($r['body'], 'Superadmin2026Test') && !str_contains($r['body'], 'Demo2026Psda'));
t('Mise en service réservée à la direction générale', req('GET', '/admin/mise-en-service', [], $dj)['status'] === 403);

echo "\nUnités d'enseignement\n";
$cidUnits = (int) $db('SELECT id FROM courses WHERE slug = "cycle-integre"');
$modUnit = (int) $db('SELECT module_id FROM course_modules WHERE course_id = ? ORDER BY position LIMIT 1', [$cidUnits]);
t('Modules placés dans les unités de chaque formation', (int) $db('SELECT COUNT(*) FROM course_modules WHERE unit_id IS NULL') === 0 && (int) $db('SELECT COUNT(*) FROM course_modules cm JOIN teaching_units u ON u.id = cm.unit_id WHERE u.course_id <> cm.course_id') === 0);
$ownUnit = (int) $db('SELECT id FROM teaching_units WHERE course_id = ? AND code = "CI-UE1"', [$cidUnits]);
$foreignUnit = (int) $db('SELECT id FROM teaching_units WHERE course_id <> ? LIMIT 1', [$cidUnits]);
$before = (int) $db('SELECT unit_id FROM course_modules WHERE course_id = ? AND module_id = ?', [$cidUnits, $modUnit]);
$tok = token(req('GET', "/admin/formations/$cidUnits", [], $aj)['body']);
req('POST', "/admin/formations/$cidUnits/modules/$modUnit/unite", ['_csrf' => $tok, 'unit_id' => (string) $foreignUnit], $aj);
t('Unité d\'une autre formation refusée', (int) $db('SELECT unit_id FROM course_modules WHERE course_id = ? AND module_id = ?', [$cidUnits, $modUnit]) === $before);
req('POST', "/admin/formations/$cidUnits/modules/$modUnit/unite", ['_csrf' => $tok, 'unit_id' => (string) $ownUnit], $aj);
$page = req('GET', "/admin/formations/$cidUnits", [], $aj);
t('Unité choisie depuis la formation et historisée', (int) $db('SELECT unit_id FROM course_modules WHERE course_id = ? AND module_id = ?', [$cidUnits, $modUnit]) === $ownUnit
    && (int) $db('SELECT COUNT(*) FROM content_history WHERE entity_type = "course" AND entity_id = ? AND action = "module.unit"', [$cidUnits]) === 1 && $page['status'] === 200 && clean($page['body']));
req('POST', "/admin/formations/$cidUnits/modules/$modUnit/unite", ['_csrf' => $tok, 'unit_id' => (string) $before], $aj);

echo "\nParamètres de mois\n";
foreach (['/admin/calendrier?mois=2026-99' => $aj, '/admin?mois=0000-00' => $aj, '/espace/calendrier?mois=2026-13' => $sj, '/espace/calendrier?mois=abc' => $sj] as $p => $j) {
    t("Mois invalide toléré : $p", req('GET', $p, [], $j)['status'] === 200);
}

echo "\nIdentité de l'établissement\n";
t('Identité : réservée à la direction (comptable refusé)', req('GET', '/admin/etablissement', [], $cj)['status'] === 403);
$ip = req('GET', '/admin/etablissement', [], $aj);
t('Identité : formulaire et champs manquants signalés', $ip['status'] === 200 && clean($ip['body']) && str_contains($ip['body'], 'à compléter'), (string) $ip['status']);
$legalForm = ['legal_name' => 'Presidential Security & Diplomatic Academy', 'legal_form' => 'SARL', 'legal_capital' => '1 000 000 FCFA', 'legal_rccm' => 'TEST-RCCM-0001', 'legal_nif' => 'TEST-NIF-0001', 'legal_approval' => '',
    'legal_address' => '12 avenue de test', 'legal_city' => 'Ville test', 'legal_country' => 'Pays test', 'legal_phone' => '+000 00 00 00 00', 'legal_email' => 'pas-un-email',
    'legal_director' => 'Direction test', 'legal_host_name' => 'Hébergeur test', 'legal_host_address' => ''];
req('POST', '/admin/etablissement', ['_csrf' => token($ip['body'])] + $legalForm, $aj);
t('Identité : adresse électronique invalide refusée', (string) $db('SELECT value FROM settings WHERE `key` = "legal_rccm"') === '');
req('POST', '/admin/etablissement', ['_csrf' => token($ip['body']), 'legal_email' => 'contact@test.local'] + $legalForm, $aj);
t('Identité : enregistrée et journalisée', $db('SELECT value FROM settings WHERE `key` = "legal_rccm"') === 'TEST-RCCM-0001' && (int) $db('SELECT COUNT(*) FROM audit_logs WHERE action = "institution.updated"') === 1);
$ml = req('GET', '/informations/mentions-legales')['body'];
t('Mentions légales publiques à jour', str_contains($ml, 'TEST-RCCM-0001') && str_contains($ml, 'TEST-NIF-0001') && str_contains($ml, 'Hébergeur test') && !str_contains($ml, 'en cours de publication'));
t('Pied de page : siège et contact', str_contains(req('GET', '/')['body'], 'contact@test.local'));
$invNo = (string) $db('SELECT i.number FROM invoices i JOIN users u ON u.id = i.user_id WHERE u.email = "etudiant@demo.psda.local" LIMIT 1');
if ($invNo !== '') {
    $inv = req('GET', '/espace/factures/' . $invNo, [], $sj);
    t('Facture : identifiants légaux de l\'émetteur', $inv['status'] === 200 && str_contains($inv['body'], 'RCCM TEST-RCCM-0001') && str_contains($inv['body'], 'NIF TEST-NIF-0001'), (string) $inv['status']);
}

echo "\nDonnées de démonstration\n";
$xj = tempnam(sys_get_temp_dir(), 'xj');
$tok = token(req('GET', '/connexion', [], $xj)['body']);
req('POST', '/connexion', ['_csrf' => $tok, 'email' => 'admin@psda.local', 'password' => 'Superadmin2026Test'], $xj);
$page = req('GET', '/admin/demo', [], $xj);
t('Inventaire des données de démonstration', $page['status'] === 200 && clean($page['body']) && str_contains($page['body'], 'Éléments protégés'), (string) $page['status']);
$demoTitle = (string) $db('SELECT title FROM courses WHERE is_demo = 1 ORDER BY id LIMIT 1');
req('POST', '/admin/demo/visibilite', ['_csrf' => token($page['body']), 'public' => '0'], $xj);
$cat = req('GET', '/formations')['body'] . req('GET', '/inscription')['body'];
t('Démonstration masquée du site et de la candidature', !str_contains($cat, e($demoTitle)) && !str_contains($cat, 'demo-public'));
req('POST', '/admin/demo/visibilite', ['_csrf' => token($page['body']), 'public' => '1'], $xj);
t('Démonstration réaffichée avec la mention', str_contains(req('GET', '/formations')['body'], 'demo-public'));
$before = ['users' => $db('SELECT COUNT(*) FROM users'), 'tx' => $db('SELECT COUNT(*) FROM transactions'), 'inv' => $db('SELECT COUNT(*) FROM invoices'), 'enr' => $db('SELECT COUNT(*) FROM enrollments'), 'app' => $db('SELECT COUNT(*) FROM applications')];
$courses0 = (int) $db('SELECT COUNT(*) FROM courses');
$realModules = (int) $db('SELECT COUNT(*) FROM course_modules cm JOIN enrollments e ON e.course_id = cm.course_id JOIN users u ON u.id = e.user_id WHERE u.is_demo = 0');
req('POST', '/admin/demo/supprimer', ['_csrf' => token($page['body']), 'confirmed' => '1', 'scope' => 'pedagogy', 'confirm_word' => 'non'], $xj);
t('Suppression refusée sans le mot de confirmation', (int) $db('SELECT COUNT(*) FROM courses') === $courses0);
$backupList0 = glob($root . '/storage/backups/demo-*.json') ?: [];
$backups0 = count($backupList0);
req('POST', '/admin/demo/supprimer', ['_csrf' => token($page['body']), 'confirmed' => '1', 'scope' => 'profiles', 'confirm_word' => 'SUPPRIMER'], $xj);
t('Profils fictifs du personnel supprimés, fiche réelle conservée', (int) $db('SELECT COUNT(*) FROM staff_members WHERE is_demo = 1') === 0 && (int) $db('SELECT COUNT(*) FROM staff_members WHERE id = ?', [$staffId]) === 1);
t('Formateurs fictifs encore actifs protégés', (int) $db('SELECT COUNT(*) FROM trainers WHERE is_demo = 1') > 0);
req('POST', '/admin/demo/supprimer', ['_csrf' => token($page['body']), 'confirmed' => '1', 'scope' => 'pedagogy', 'confirm_word' => 'SUPPRIMER'], $xj);
$newBackups = array_values(array_diff(glob($root . '/storage/backups/demo-*.json') ?: [], $backupList0));
t('Sauvegarde JSON écrite avant chaque suppression', count($newBackups) === 2 && str_contains((string) file_get_contents($newBackups[0]), '"tables"'));
t('Module suivi par un participant réel conservé', (int) $db('SELECT COUNT(*) FROM course_modules cm JOIN enrollments e ON e.course_id = cm.course_id JOIN users u ON u.id = e.user_id WHERE u.is_demo = 0') === (int) ($realModules ?? 0));
t('Formation de démonstration avec inscriptions conservée', (int) $db('SELECT COUNT(*) FROM courses c WHERE c.is_demo = 1 AND EXISTS (SELECT 1 FROM enrollments e WHERE e.course_id = c.id)') >= 1);
$after = ['users' => $db('SELECT COUNT(*) FROM users'), 'tx' => $db('SELECT COUNT(*) FROM transactions'), 'inv' => $db('SELECT COUNT(*) FROM invoices'), 'enr' => $db('SELECT COUNT(*) FROM enrollments'), 'app' => $db('SELECT COUNT(*) FROM applications')];
t('Utilisateurs, transactions, factures, inscriptions et candidatures intacts', $before == $after, json_encode([$before, $after]));
req('POST', '/admin/demo/comptes', ['_csrf' => token($page['body']), 'confirmed' => '1', 'mode' => 'disable'], $xj);
$r = $login('etudiant@demo.psda.local', tempnam(sys_get_temp_dir(), 'ej'));
t('Comptes de démonstration désactivés', !str_ends_with($r['headers']['location'] ?? '', '/espace') && $db('SELECT status FROM users WHERE email = "admin@psda.local"') === 'active');
t('Opérations tracées dans le journal', (int) $db('SELECT COUNT(*) FROM audit_logs WHERE action LIKE "demo.%"') >= 4);
array_map('unlink', $newBackups); // test backups only

echo "\nAdoption du programme\n";
$page = req('GET', '/admin/demo', [], $xj);
$adoptIds = array_map('intval', array_column(App\Core\Database::all('SELECT id FROM courses WHERE is_demo = 1 AND status <> "archived"'), 'id'));
t('Programme encore adoptable', $adoptIds !== [] && str_contains($page['body'], 'Adopter le programme'));
req('POST', '/admin/demo/adopter', ['_csrf' => token($page['body']), 'confirmed' => '1', 'confirm_word' => 'oui'], $xj);
t('Adoption refusée sans le mot de confirmation', (int) $db('SELECT COUNT(*) FROM courses WHERE is_demo = 1 AND status <> "archived"') === count($adoptIds));
$sessions0 = (int) $db('SELECT COUNT(*) FROM course_sessions WHERE is_demo = 1');
req('POST', '/admin/demo/adopter', ['_csrf' => token($page['body']), 'confirmed' => '1', 'confirm_word' => 'ADOPTER'], $xj);
$in = implode(',', $adoptIds ?: [0]);
t('Formations adoptées : indicateur DÉMO retiré', (int) $db('SELECT COUNT(*) FROM courses WHERE id IN (' . $in . ') AND is_demo = 0') === count($adoptIds));
t('Modules, leçons et évaluations adoptés', (int) $db('SELECT COUNT(*) FROM modules m JOIN course_modules cm ON cm.module_id = m.id WHERE cm.course_id IN (' . $in . ') AND m.is_demo = 1 AND m.status <> "archived"') === 0
    && (int) $db('SELECT COUNT(*) FROM lessons l JOIN course_modules cm ON cm.module_id = l.module_id WHERE cm.course_id IN (' . $in . ') AND l.is_demo = 1 AND l.status <> "archived"') === 0);
t('Formateurs fictifs détachés, profils conservés en DÉMO', (int) $db('SELECT COUNT(*) FROM modules m JOIN trainers t ON t.id = m.trainer_id WHERE t.is_demo = 1 AND m.is_demo = 0') === 0
    && (int) $db('SELECT COUNT(*) FROM courses c JOIN users u ON u.id = c.lead_user_id WHERE u.is_demo = 1 AND c.is_demo = 0') === 0 && (int) $db('SELECT COUNT(*) FROM trainers WHERE is_demo = 1') > 0);
t('Séances de démonstration inchangées', (int) $db('SELECT COUNT(*) FROM course_sessions WHERE is_demo = 1') === $sessions0);
t('Adoption historisée et sauvegardée', (int) $db('SELECT COUNT(*) FROM content_history WHERE action = "adopt"') >= count($adoptIds) && (int) $db('SELECT COUNT(*) FROM audit_logs WHERE action = "demo.adopted"') === 1 && glob($root . '/storage/backups/demo-adopt-*.json'));
$adoptedTitle = (string) $db('SELECT title FROM courses WHERE id = ?', [$adoptIds[0] ?? 0]);
$cat = req('GET', '/formations')['body'];
t('Programme adopté publié sans mention de démonstration', str_contains($cat, e($adoptedTitle)) && !str_contains($cat, 'demo-public'));
// A real participant enrolled in the adopted programme must never see a demonstration session.
$rid = App\Core\Database::insert('users', ['role_id' => (int) $db('SELECT id FROM roles WHERE slug = "student"'), 'email' => 'reel@test.local', 'password_hash' => App\Core\Auth::hash('Demo2026Psda'), 'first_name' => 'Awa', 'last_name' => 'Test', 'status' => 'active', 'is_demo' => 0, 'created_at' => date('Y-m-d H:i:s')]);
App\Core\Database::insert('enrollments', ['user_id' => $rid, 'course_id' => $adoptIds[0] ?? 0, 'status' => 'active', 'started_at' => date('Y-m-d H:i:s'), 'created_at' => date('Y-m-d H:i:s')]);
$when = (new DateTimeImmutable('+5 days'))->format('Y-m-d 09:00:00');
foreach ([['Séance fictive de contrôle', 1], ['Séance réelle de contrôle', 0]] as [$title, $demo]) {
    App\Core\Database::insert('course_sessions', ['course_id' => $adoptIds[0] ?? 0, 'title' => $title, 'kind' => 'in_person', 'starts_at' => $when, 'ends_at' => substr($when, 0, 11) . '12:00:00', 'status' => 'scheduled', 'is_demo' => $demo, 'created_at' => date('Y-m-d H:i:s')]);
}
$rj = tempnam(sys_get_temp_dir(), 'rj');
$login('reel@test.local', $rj);
$view = req('GET', '/espace/calendrier?mois=' . substr($when, 0, 7), [], $rj)['body'] . req('GET', '/espace', [], $rj)['body'];
t('Participant réel : séances réelles affichées, séances de démonstration masquées', str_contains($view, 'Séance réelle de contrôle') && !str_contains($view, 'Séance fictive de contrôle'));
array_map('unlink', glob($root . '/storage/backups/demo-adopt-*.json') ?: []);

echo "\n" . ($failed ? "\033[31m" . count($failed) . " échec(s)\033[0m, " : '') . "$passed réussi(s)\n";
exit($failed ? 1 : 0);
