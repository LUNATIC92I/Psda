<?php
declare(strict_types=1);

/**
 * PSDA integration test suite.
 *
 *   php tests/run.php            (uses DB_TEST_DATABASE, default "psda_test")
 *
 * The test database is rebuilt from the migrations on every run. It must be a dedicated, disposable database.
 */

$testDb = getenv('DB_TEST_DATABASE') ?: 'psda_test';
$overrides = [
    'APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'APP_BASE_PATH' => '', 'DB_DATABASE' => $testDb,
    'PAYMENT_PROVIDER' => 'sandbox', 'SANDBOX_WEBHOOK_SECRET' => 'test-secret', 'SANDBOX_RECURRING_OUTCOME' => 'approve',
    'MAIL_DRIVER' => 'log', 'ADMIN_EMAIL' => 'root@test.local', 'ADMIN_PASSWORD' => 'RootPassword2026',
    'BILLING_REMINDER_DAYS' => '7', 'BILLING_GRACE_DAYS' => '10',
];
foreach ($overrides as $k => $v) {
    putenv("$k=$v");
}

$root = dirname(__DIR__);
foreach (['bin/migrate.php --fresh', 'bin/seed.php --catalogue'] as $cmd) {
    exec(escapeshellarg(PHP_BINARY) . ' ' . $root . '/' . $cmd . ' 2>&1', $out, $code);
    if ($code !== 0) {
        fwrite(STDERR, "Setup failed: $cmd\n" . implode("\n", $out) . "\n");
        exit(1);
    }
}

require $root . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Response;
use App\Core\Validator;
use App\Services\ApplicationService;
use App\Services\BillingScheduler;
use App\Services\CertificateService;
use App\Services\LearningService;
use App\Services\Payment\CinetPayGateway;
use App\Services\Payment\GatewayFactory;
use App\Services\Payment\RecurringGateway;
use App\Services\Payment\SandboxGateway;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use App\Support\HtmlSanitizer;
use App\Support\XlsxWriter;

Database::connect();
if (Database::value('SELECT DATABASE()') !== $testDb) {
    fwrite(STDERR, "Refusing to run outside the test database.\n");
    exit(1);
}
Response::$testing = true;
$_SESSION = [];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$passed = 0;
$failed = [];
function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  \033[32mok\033[0m  $name\n";
    } catch (\Throwable $e) {
        $failed[] = $name;
        echo "  \033[31mKO\033[0m  $name\n      " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
}
function check(bool $cond, string $msg = 'assertion failed'): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}
function same(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new \RuntimeException(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}
function throws(callable $fn, string $msg): void
{
    try {
        $fn();
    } catch (\Throwable) {
        return;
    }
    throw new \RuntimeException($msg);
}
function pdf(): array
{
    $f = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($f, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    return ['name' => 'piece.pdf', 'type' => 'application/pdf', 'tmp_name' => $f, 'error' => UPLOAD_ERR_OK, 'size' => filesize($f)];
}
function applicant(string $email, bool $consent, int $courseId): array
{
    $input = [
        'last_name' => 'Traoré', 'first_name' => 'Aminata', 'birth_date' => '1990-04-12', 'nationality' => 'Malienne',
        'country_of_residence' => 'Sénégal', 'email' => $email, 'phone' => '+221 77 000 00 00', 'profession' => 'Chargée de protocole',
        'organization' => 'Organisation test', 'education_level' => 'Master', 'experience_years' => '6', 'experience_summary' => 'Parcours',
        'course_id' => (string) $courseId, 'password' => 'Motdepasse2026', 'password_confirmation' => 'Motdepasse2026',
        'accept_terms' => '1', 'accept_privacy' => '1',
    ];
    if ($consent) {
        $input['auto_renew'] = '1';
    }
    $res = ApplicationService::submit($input, ['doc_identity' => pdf(), 'doc_cv' => pdf(), 'doc_diploma' => pdf()], '127.0.0.1');
    check($res['ok'] ?? false, 'submit failed: ' . json_encode($res['errors'] ?? []));
    return $res['application'];
}
function firstInstallment(int $userId): array
{
    return Database::one('SELECT i.* FROM subscription_installments i JOIN subscriptions s ON s.id = i.subscription_id WHERE s.user_id = ? AND i.sequence = 1', [$userId]);
}
function paySandbox(int $installmentId, int $userId, string $channel, string $outcome = 'SANDBOX_APPROVED'): array
{
    PaymentService::startInstallmentPayment($installmentId, $userId, $channel);
    $txn = Database::one('SELECT * FROM transactions WHERE installment_id = ? ORDER BY id DESC LIMIT 1', [$installmentId]);
    Database::update('transactions', ['provider_status' => $outcome], 'id = :id', ['id' => $txn['id']]);
    $raw = json_encode(['reference' => $txn['reference'], 'event' => 'payment.updated']);
    $code = PaymentService::handleWebhook('sandbox', ['X-Sandbox-Signature' => hash_hmac('sha256', $raw, 'test-secret')], json_decode($raw, true), $raw);
    same(200, $code, 'webhook status');
    return Database::one('SELECT * FROM transactions WHERE id = ?', [$txn['id']]);
}

$cycle = Database::one('SELECT * FROM courses WHERE slug = "cycle-integre"');
$protocol = Database::one('SELECT * FROM courses WHERE slug = "diplomatic-protocol"');

echo "\nSécurité et socle\n";
test('Argon2id est utilisé pour les mots de passe', function () {
    $h = Auth::hash('Secret2026Psda');
    check(str_starts_with($h, '$argon2id$'), 'hash is not argon2id');
    check(password_verify('Secret2026Psda', $h) && !password_verify('secret2026psda', $h), 'verify mismatch');
});
test('Politique de mot de passe', function () {
    check(Auth::passwordIsStrong('Abcdefgh12'), 'strong rejected');
    check(!Auth::passwordIsStrong('abcdefgh12') && !Auth::passwordIsStrong('Abc12') && !Auth::passwordIsStrong('Abcdefghij'), 'weak accepted');
});
test('Jeton CSRF : comparaison stricte', function () {
    $t = Csrf::token();
    check(Csrf::verify($t), 'valid token refused');
    check(!Csrf::verify('x' . $t) && !Csrf::verify(null) && !Csrf::verify(''), 'invalid token accepted');
});
test('Validation côté serveur', function () {
    $v = Validator::make(['email' => 'pas-un-email', 'birth_date' => date('Y-m-d', strtotime('-10 years')), 'phone' => 'abc'], ['email' => 'required|email', 'birth_date' => 'required|date|adult', 'phone' => 'required|phone', 'name' => 'required']);
    $e = $v->errors();
    check(isset($e['email'], $e['birth_date'], $e['phone'], $e['name']), 'missing errors: ' . json_encode($e));
    check(!Validator::make(['email' => 'a@b.org'], ['email' => 'required|email'])->fails(), 'valid email refused');
});
test('Limitation des tentatives de connexion', function () {
    for ($i = 0; $i < 5; $i++) {
        same(false, Auth::attempt('root@test.local', 'mauvais', '10.0.0.9')['ok']);
    }
    check(Auth::tooManyAttempts('root@test.local', '10.0.0.9'), 'not locked after 5 failures');
    $r = Auth::attempt('root@test.local', 'RootPassword2026', '10.0.0.9');
    check(!$r['ok'] && str_contains($r['error'], 'Trop de tentatives'), 'locked account still logged in');
    Database::query('DELETE FROM login_attempts');
    check(Auth::attempt('root@test.local', 'RootPassword2026', '10.0.0.9')['ok'], 'valid login failed');
    Auth::actAs(null);
});
test('Nettoyage HTML des leçons (XSS)', function () {
    $out = HtmlSanitizer::clean('<p onclick="x()">A<script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">b</a><a href="https://a.org" style="x">c</a></p><iframe src="//e"></iframe>');
    check(!preg_match('/script|onerror|onclick|javascript:|iframe|style=|<img/i', $out), 'unsafe markup kept: ' . $out);
    check(str_contains($out, '<a href="https://a.org" rel="noopener noreferrer">c</a>'), 'safe link lost: ' . $out);
});
test('Export Excel valide (OOXML)', function () {
    $bin = XlsxWriter::build('Test', ['A', 'B'], [['=1+1', 3], ['é', '007']]);
    $f = tempnam(sys_get_temp_dir(), 'x');
    file_put_contents($f, $bin);
    $z = new ZipArchive();
    check($z->open($f) === true, 'not a zip');
    $sheet = (string) $z->getFromName('xl/worksheets/sheet1.xml');
    check(str_contains($sheet, '=1+1') && !str_contains($sheet, '<f>'), 'formula must stay inert text');
    check(str_contains($sheet, '<t xml:space="preserve">007</t>'), 'leading zero lost');
    $z->close();
});
test('Contrôle d\'accès par rôle (RBAC)', function () {
    $uid = fn (string $role) => (int) Database::value('SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = ? LIMIT 1', [$role]);
    $mk = function (string $role, string $email) {
        return Database::insert('users', ['role_id' => (int) Database::value('SELECT id FROM roles WHERE slug = ?', [$role]), 'email' => $email, 'password_hash' => Auth::hash('Xx1234567890'), 'first_name' => 'T', 'last_name' => 'T', 'status' => 'active', 'created_at' => now()]);
    };
    $acc = $mk('accountant', 'acc@test.local');
    Auth::actAs($acc);
    check(Auth::can('billing.refund') && !Auth::can('courses.manage') && !Auth::can('roles.manage'), 'accountant rights');
    $dir = $mk('director', 'dir@test.local');
    Auth::actAs($dir);
    check(Auth::can('applications.manage') && !Auth::can('billing.view'), 'director rights');
    Auth::actAs($uid('super_admin'));
    check(Auth::can('roles.manage') && Auth::can('anything.at.all'), 'super admin rights');
    Auth::actAs(null);
    check(!Auth::can('billing.view'), 'anonymous rights');
});

echo "\nCandidature et paiement initial\n";
$state = [];
test('Dépôt de candidature : numéro, compte, abonnement et échéancier', function () use (&$state, $cycle) {
    $res = applicant('aminata@test.local', true, (int) $cycle['id']);
    $app = Database::one('SELECT * FROM applications WHERE number = ?', [$res['number']]);
    check((bool) preg_match('/^CAND-\d{2}-[A-Z0-9]{6}$/', $app['number']), 'number format ' . $app['number']);
    same('payment_pending', $app['status']);
    same(3, (int) Database::value('SELECT COUNT(*) FROM application_documents WHERE application_id = ?', [$app['id']]));
    $sub = Database::one('SELECT * FROM subscriptions WHERE user_id = ?', [$app['user_id']]);
    same('pending', $sub['status']);
    same(360000, (int) $sub['amount']);
    check($sub['auto_renew_consent_at'] !== null && $sub['consent_text_version'] !== null, 'consent not recorded');
    $inst = Database::all('SELECT * FROM subscription_installments WHERE subscription_id = ? ORDER BY sequence', [$sub['id']]);
    same(1, count($inst), 'rolling schedule: only the first quarter is due at registration');
    same(360000, (int) $inst[0]['amount']);
    same(gmdate('Y-m-d'), $inst[0]['due_date'], 'first payment due at registration');
    same(4, SubscriptionService::installmentsFor((int) $cycle['duration_months']), '12 months = 4 quarters');
    $state = ['user' => (int) $app['user_id'], 'app' => (int) $app['id'], 'sub' => (int) $sub['id']];
    check(is_file(APP_ROOT . '/storage/mail/' . date('Y-m-d') . '.log') || glob(APP_ROOT . '/storage/mail/*'), 'no confirmation e-mail');
});
test('Doublon d\'adresse e-mail refusé', function () use ($cycle) {
    $res = ApplicationService::submit(['email' => 'aminata@test.local', 'course_id' => (string) $cycle['id']], [], '127.0.0.1');
    check(!$res['ok'] && isset($res['errors']['email']), 'duplicate accepted');
});
test('Moyen de paiement hors liste refusé', function () use (&$state) {
    $i = firstInstallment($state['user']);
    throws(fn () => PaymentService::startInstallmentPayment((int) $i['id'], $state['user'], 'bitcoin'), 'unknown channel accepted');
    throws(fn () => PaymentService::startInstallmentPayment((int) $i['id'], $state['user'] + 999, 'card'), 'foreign installment accepted');
});
test('Webhook à signature invalide rejeté, aucun changement d\'état', function () use (&$state) {
    $i = firstInstallment($state['user']);
    PaymentService::startInstallmentPayment((int) $i['id'], $state['user'], 'card');
    $txn = Database::one('SELECT * FROM transactions WHERE installment_id = ? ORDER BY id DESC LIMIT 1', [$i['id']]);
    Database::update('transactions', ['provider_status' => 'SANDBOX_APPROVED'], 'id = :id', ['id' => $txn['id']]);
    $raw = json_encode(['reference' => $txn['reference']]);
    same(401, PaymentService::handleWebhook('sandbox', ['x-sandbox-signature' => 'forged'], json_decode($raw, true), $raw));
    same('pending', Database::value('SELECT status FROM transactions WHERE id = ?', [$txn['id']]));
    same(0, (int) Database::value('SELECT signature_valid FROM payment_webhooks ORDER BY id DESC LIMIT 1'));
    $state['txn'] = $txn;
});
test('Webhook signé : paiement vérifié, facture, abonnement actif, mandat consenti', function () use (&$state) {
    $txn = $state['txn'];
    $raw = json_encode(['reference' => $txn['reference'], 'event' => 'payment.updated']);
    same(200, PaymentService::handleWebhook('sandbox', ['x-sandbox-signature' => hash_hmac('sha256', $raw, 'test-secret')], json_decode($raw, true), $raw));
    $t = Database::one('SELECT * FROM transactions WHERE id = ?', [$txn['id']]);
    same('succeeded', $t['status']);
    same(1, (int) $t['is_test'], 'sandbox transactions must be flagged as test');
    check($t['verified_at'] !== null, 'not verified');
    $inv = Database::one('SELECT * FROM invoices WHERE transaction_id = ?', [$txn['id']]);
    check($inv && preg_match('/^FAC-\d{4}-\d{6}$/', $inv['number']), 'invoice missing');
    $sub = SubscriptionService::find($state['sub']);
    same('active', $sub['status']);
    same('automatic', $sub['renewal_mode']);
    same('active', Database::value('SELECT status FROM payment_mandates WHERE subscription_id = ?', [$state['sub']]));
    same('under_review', Database::value('SELECT status FROM applications WHERE id = ?', [$state['app']]));
    same('paid', Database::value('SELECT status FROM subscription_installments WHERE id = ?', [$txn['installment_id']]));
    $next = Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND sequence = 2', [$state['sub']]);
    same($sub['next_due_date'], $next['due_date']);
    same((new DateTimeImmutable($sub['current_period_start']))->modify('+3 months')->format('Y-m-d'), $next['due_date'], 'next due date is +3 months');
    $state['next'] = $next;
});
test('Webhook rejoué : traitement idempotent', function () use (&$state) {
    $txn = $state['txn'];
    $raw = json_encode(['reference' => $txn['reference'], 'event' => 'payment.updated']);
    $before = (int) Database::value('SELECT COUNT(*) FROM invoices');
    same(200, PaymentService::handleWebhook('sandbox', ['x-sandbox-signature' => hash_hmac('sha256', $raw, 'test-secret')], json_decode($raw, true), $raw));
    same($before, (int) Database::value('SELECT COUNT(*) FROM invoices'), 'duplicate invoice');
    same(1, (int) Database::value('SELECT COUNT(*) FROM subscription_installments WHERE subscription_id = ? AND status = "paid"', [$state['sub']]));
});
test('Aucune donnée de carte ou de code PIN stockée', function () {
    foreach (Database::all('SELECT * FROM payment_methods') as $pm) {
        unset($pm['provider_token_ref']); // opaque reference issued by the provider, may be a hex string of digits
        check(!preg_match('/\d{12,19}/', implode(' ', array_map('strval', $pm))), 'full card number stored');
    }
    $cols = array_column(Database::all('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()'), 'COLUMN_NAME');
    check(!array_intersect(['pan', 'card_number', 'cvv', 'cvc', 'pin', 'pin_code'], array_map('strtolower', $cols)), 'sensitive column present');
});
test('Admission : accès aux cours ouvert', function () use (&$state) {
    $director = (int) Database::value('SELECT id FROM users WHERE email = "dir@test.local"');
    ApplicationService::decide($state['app'], 'approved', '', $director);
    same('active', Database::value('SELECT status FROM enrollments WHERE application_id = ?', [$state['app']]));
});

echo "\nRenouvellement trimestriel\n";
test('CinetPay n\'est pas déclaré comme prestataire de prélèvement', function () {
    check(!(new CinetPayGateway('k', 's', 'x')) instanceof RecurringGateway, 'CinetPay must not claim mandate support');
    check((new SandboxGateway()) instanceof RecurringGateway, 'sandbox emulates mandates');
});
test('CinetPay : vérification HMAC du x-token', function () {
    $gw = new CinetPayGateway('api', '445566', 'secret-key');
    $p = ['cpm_site_id' => '445566', 'cpm_trans_id' => 'TX1', 'cpm_trans_date' => '2026-12-01 10:00:00', 'cpm_amount' => '360000', 'cpm_currency' => 'XOF', 'payment_method' => 'OM'];
    $fields = ['cpm_site_id', 'cpm_trans_id', 'cpm_trans_date', 'cpm_amount', 'cpm_currency', 'signature', 'payment_method', 'cel_phone_num', 'cpm_phone_prefixe', 'cpm_language', 'cpm_version', 'cpm_payment_config', 'cpm_page_action', 'cpm_custom', 'cpm_designation', 'cpm_error_message'];
    $data = implode('', array_map(fn ($f) => (string) ($p[$f] ?? ''), $fields));
    $token = hash_hmac('sha256', $data, 'secret-key');
    same('TX1', $gw->verifyWebhook(['x-token' => $token], $p, ''));
    same(null, $gw->verifyWebhook(['x-token' => $token], ['cpm_amount' => '1'] + $p, ''), 'tampered amount');
    same(null, $gw->verifyWebhook([], $p, ''), 'missing token');
    $other = ['cpm_site_id' => '999'] + $p;
    $t2 = hash_hmac('sha256', implode('', array_map(fn ($f) => (string) ($other[$f] ?? ''), $fields)), 'secret-key');
    same(null, $gw->verifyWebhook(['x-token' => $t2], $other, ''), 'foreign site id');
});
test('Le simulateur est refusé en production', function () {
    Env::set('APP_ENV', 'production');
    try {
        throws(fn () => new SandboxGateway(), 'sandbox allowed in production');
    } finally {
        Env::set('APP_ENV', 'testing');
    }
});
test('Rappel envoyé avant l\'échéance, sans prélèvement anticipé', function () use (&$state) {
    $due = $state['next']['due_date'];
    $r = BillingScheduler::run((new DateTimeImmutable($due))->modify('-7 days')->format('Y-m-d'));
    check($r['reminders'] >= 1, 'no reminder');
    same(0, $r['charged'], 'charged before due date');
    check((int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title LIKE "Échéance trimestrielle à venir"', [$state['user']]) === 1, 'reminder notification missing');
});
test('Prélèvement à l\'échéance avec mandat consenti', function () use (&$state) {
    $r = BillingScheduler::run($state['next']['due_date']);
    same(1, $r['charged']);
    same('paid', Database::value('SELECT status FROM subscription_installments WHERE id = ?', [$state['next']['id']]));
    $t = Database::one('SELECT * FROM transactions WHERE installment_id = ? AND status = "succeeded"', [$state['next']['id']]);
    same('renewal', $t['type']);
    check(Database::value('SELECT 1 FROM invoices WHERE transaction_id = ?', [$t['id']]) !== null, 'renewal invoice missing');
});
test('Échec de prélèvement : nouvelles tentatives puis suspension après délai de grâce', function () use (&$state) {
    Env::set('SANDBOX_RECURRING_OUTCOME', 'decline');
    $i3 = Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND sequence = 3', [$state['sub']]);
    $r = BillingScheduler::run($i3['due_date']);
    same(1, $r['failures']);
    $i = Database::one('SELECT * FROM subscription_installments WHERE id = ?', [$i3['id']]);
    same('failed', $i['status']);
    same(1, (int) $i['attempts']);
    check($i['next_retry_at'] !== null, 'no retry scheduled');
    $late = (new DateTimeImmutable($i3['due_date']))->modify('+11 days')->format('Y-m-d');
    BillingScheduler::run($late);
    same('suspended', SubscriptionService::find($state['sub'])['status']);
    same('suspended', Database::value('SELECT status FROM enrollments WHERE application_id = ?', [$state['app']]));
    Env::set('SANDBOX_RECURRING_OUTCOME', 'approve');
    $state['i3'] = $i3;
});
test('Règlement manuel de l\'échéance impayée : accès rétabli', function () use (&$state) {
    $t = paySandbox((int) $state['i3']['id'], $state['user'], 'wave');
    same('succeeded', $t['status']);
    same('manual', $t['type']);
    same('active', SubscriptionService::find($state['sub'])['status']);
    same('active', Database::value('SELECT status FROM enrollments WHERE application_id = ?', [$state['app']]));
});
test('Résiliation : échéances annulées, mandat révoqué, reprise possible', function () use (&$state) {
    SubscriptionService::cancelRenewal($state['sub'], 'Test');
    $sub = SubscriptionService::find($state['sub']);
    same(1, (int) $sub['cancel_at_period_end']);
    same(0, (int) Database::value('SELECT COUNT(*) FROM subscription_installments WHERE subscription_id = ? AND status IN ("scheduled","pending","failed")', [$state['sub']]));
    same(0, (int) Database::value('SELECT COUNT(*) FROM payment_mandates WHERE subscription_id = ? AND status = "active"', [$state['sub']]));
    check(SubscriptionService::resumeRenewal($state['sub']), 'resume failed');
    $sub = SubscriptionService::find($state['sub']);
    same(0, (int) $sub['cancel_at_period_end']);
    same('manual', $sub['renewal_mode'], 'resuming must not silently re-enable automatic charges');
});
test('Sans consentement : aucun mandat, renouvellement manuel', function () use ($protocol) {
    $res = applicant('manuel@test.local', false, (int) $protocol['id']);
    $uid = (int) Database::value('SELECT user_id FROM applications WHERE number = ?', [$res['number']]);
    $sid = (int) Database::value('SELECT id FROM subscriptions WHERE user_id = ?', [$uid]);
    same(2, SubscriptionService::installmentsFor((int) $protocol['duration_months']), '6 months = 2 quarters');
    paySandbox((int) firstInstallment($uid)['id'], $uid, 'card');
    same(2, (int) Database::value('SELECT COUNT(*) FROM subscription_installments WHERE subscription_id = ?', [$sid]), 'second quarter scheduled after payment');
    $sub = SubscriptionService::find($sid);
    same('manual', $sub['renewal_mode']);
    same(0, (int) Database::value('SELECT COUNT(*) FROM payment_mandates WHERE subscription_id = ?', [$sid]));
    $i2 = Database::one('SELECT * FROM subscription_installments WHERE subscription_id = ? AND sequence = 2', [$sid]);
    $before = (int) Database::value('SELECT COUNT(*) FROM transactions WHERE user_id = ?', [$uid]);
    $r = BillingScheduler::run($i2['due_date']);
    check($r['manual_requests'] >= 1, 'no payment request sent');
    same($before, (int) Database::value('SELECT COUNT(*) FROM transactions WHERE user_id = ?', [$uid]), 'a charge was attempted without consent');
});
test('Moyen sans prélèvement (Wave) : bascule en manuel malgré le consentement', function () use ($protocol) {
    $res = applicant('wave@test.local', true, (int) $protocol['id']);
    $uid = (int) Database::value('SELECT user_id FROM applications WHERE number = ?', [$res['number']]);
    paySandbox((int) firstInstallment($uid)['id'], $uid, 'wave');
    $sid = (int) Database::value('SELECT id FROM subscriptions WHERE user_id = ?', [$uid]);
    same('manual', SubscriptionService::find($sid)['renewal_mode']);
    same(0, (int) Database::value('SELECT COUNT(*) FROM payment_mandates WHERE subscription_id = ?', [$sid]));
});
test('Paiement refusé : échéance non réglée, abonnement en attente', function () use ($protocol) {
    $res = applicant('refus@test.local', false, (int) $protocol['id']);
    $uid = (int) Database::value('SELECT user_id FROM applications WHERE number = ?', [$res['number']]);
    $t = paySandbox((int) firstInstallment($uid)['id'], $uid, 'mtn_momo', 'SANDBOX_DECLINED');
    same('failed', $t['status']);
    same('pending', Database::value('SELECT status FROM subscriptions WHERE user_id = ?', [$uid]));
    same(0, (int) Database::value('SELECT COUNT(*) FROM invoices WHERE user_id = ? AND status = "paid"', [$uid]));
});
test('Refus de candidature : résiliation et remboursement en file', function () use ($protocol) {
    $res = applicant('rejet@test.local', false, (int) $protocol['id']);
    $app = Database::one('SELECT * FROM applications WHERE number = ?', [$res['number']]);
    paySandbox((int) firstInstallment((int) $app['user_id'])['id'], (int) $app['user_id'], 'card');
    ApplicationService::decide((int) $app['id'], 'rejected', 'Dossier incomplet', (int) Database::value('SELECT id FROM users WHERE email = "dir@test.local"'));
    same('cancelled', Database::value('SELECT status FROM subscriptions WHERE user_id = ?', [$app['user_id']]));
    same(360000, (int) Database::value('SELECT SUM(r.amount) FROM refunds r JOIN transactions t ON t.id = r.transaction_id WHERE t.user_id = ? AND r.status = "requested"', [$app['user_id']]));
});

echo "\nPédagogie et certification\n";
test('Correction automatique des évaluations', function () {
    $a = Database::one('SELECT * FROM assessments ORDER BY id LIMIT 1');
    $good = [];
    $bad = [];
    foreach (Database::all('SELECT id FROM questions WHERE assessment_id = ?', [$a['id']]) as $q) {
        $good[$q['id']] = array_map('intval', array_column(Database::all('SELECT id FROM answers WHERE question_id = ? AND is_correct = 1', [$q['id']]), 'id'));
        $bad[$q['id']] = array_map('intval', array_column(Database::all('SELECT id FROM answers WHERE question_id = ? AND is_correct = 0 LIMIT 1', [$q['id']]), 'id'));
    }
    same(100.0, (float) LearningService::grade((int) $a['id'], $good)['percent']);
    same(0.0, (float) LearningService::grade((int) $a['id'], $bad)['percent']);
});
test('Certificat : conditions, formateur habilité, vérification publique, révocation', function () use (&$state) {
    $enr = Database::one('SELECT * FROM enrollments WHERE application_id = ?', [$state['app']]);
    $e = CertificateService::eligibility((int) $enr['id']);
    check(!$e['eligible'] && $e['missing'], 'eligible without completing the course');
    foreach (LearningService::modulesForCourse((int) $enr['course_id']) as $m) {
        foreach (Database::all('SELECT id FROM lessons WHERE module_id = ? AND status = "published"', [$m['id']]) as $l) {
            LearningService::completeLesson($state['user'], (int) $l['id']);
        }
        foreach (Database::all('SELECT * FROM assessments WHERE module_id = ? AND status = "published"', [$m['id']]) as $a) {
            $resp = [];
            foreach (Database::all('SELECT id, type FROM questions WHERE assessment_id = ?', [$a['id']]) as $q) {
                $resp[$q['id']] = in_array($q['type'], ['open', 'practical'], true) ? 'Réponse rédigée du participant.' : array_map('intval', array_column(Database::all('SELECT id FROM answers WHERE question_id = ? AND is_correct = 1', [$q['id']]), 'id'));
            }
            LearningService::submit($state['user'], $a, $resp, now());
        }
    }
    // Written papers wait for the trainer: not eligible until they are graded.
    $pending = (int) Database::value('SELECT COUNT(*) FROM results WHERE user_id = ? AND status = "pending_review"', [$state['user']]);
    check($pending > 0, 'written papers should await correction');
    check(!CertificateService::eligibility((int) $enr['id'])['eligible'], 'eligible before correction');
    Database::query('UPDATE results SET status = "graded", percent = 75, passed = 1, graded_at = ? WHERE user_id = ? AND status = "pending_review"', [now(), $state['user']]);
    $e = CertificateService::eligibility((int) $enr['id']);
    check($e['eligible'], 'still not eligible: ' . implode(', ', $e['missing']));
    $mk = function (string $email, int $can) {
        $uid = Database::insert('users', ['role_id' => (int) Database::value('SELECT id FROM roles WHERE slug = "trainer"'), 'email' => $email, 'password_hash' => Auth::hash('Xx1234567890'), 'first_name' => 'Paul', 'last_name' => 'SIGNATAIRE', 'status' => 'active', 'created_at' => now()]);
        Database::insert('trainers', ['user_id' => $uid, 'trainer_number' => 'FOR-' . $uid, 'title' => 'Formateur', 'specialty' => 'Protocole', 'can_certify' => $can, 'signature_name' => 'Paul SIGNATAIRE', 'status' => 'active', 'created_at' => now()]);
        return $uid;
    };
    $noRight = $mk('t1@test.local', 0);
    throws(fn () => CertificateService::issue((int) $enr['id'], $noRight), 'non-certifying trainer issued a certificate');
    $id = CertificateService::issue((int) $enr['id'], $mk('t2@test.local', 1));
    $c = Database::one('SELECT * FROM certificates WHERE id = ?', [$id]);
    check((bool) preg_match('/^PSDA-CERT-\d{4}-[A-Z0-9]{6}$/', $c['number']), 'certificate number ' . $c['number']);
    same(12, strlen($c['verification_code']));
    check(str_ends_with(CertificateService::verificationUrl($c), '/verification/' . $c['verification_code']), 'verification url');
    CertificateService::revoke($id, 'Erreur matérielle');
    same('revoked', Database::value('SELECT status FROM certificates WHERE id = ?', [$id]));
});

test('Programme de démonstration enrichi : chapitres, leçons, évaluations, unités', function () {
    same(0, (int) Database::value('SELECT COUNT(*) FROM lessons WHERE is_demo = 1 AND chapter_id IS NULL'));
    check((int) Database::value('SELECT COUNT(*) FROM chapters WHERE is_demo = 1') >= 12);
    check((int) Database::value('SELECT COUNT(*) FROM lessons WHERE kind IN ("practical", "case_study")') >= 10);
    same(7, (int) Database::value('SELECT COUNT(*) FROM assessments WHERE kind <> "quiz"'));
    same(0, (int) Database::value('SELECT COUNT(*) FROM questions q JOIN assessments a ON a.id = q.assessment_id WHERE a.kind <> "quiz" AND (q.guidance IS NULL OR q.guidance = "")'));
    same(0, (int) Database::value('SELECT COUNT(*) FROM courses WHERE is_demo = 1 AND (objectives IS NULL OR programme IS NULL OR total_hours = 0)'));
    check((int) Database::value('SELECT COUNT(*) FROM teaching_units') >= 11);
    // Enriched lessons keep the restricted flag and every body stays clean once sanitised.
    same(3, (int) Database::value('SELECT COUNT(*) FROM lessons WHERE is_restricted = 1'));
    foreach (Database::all('SELECT body FROM lessons WHERE is_demo = 1') as $l) {
        check(substr_count(HtmlSanitizer::clean($l['body']), '<aside>') === substr_count($l['body'], '<aside>'));
    }
});

test('Enrichissement idempotent et respectueux des modifications', function () use ($root) {
    $edited = (int) Database::value('SELECT id FROM lessons WHERE is_demo = 1 ORDER BY id LIMIT 1');
    Database::update('lessons', ['body' => '<p>Texte de l\'académie</p>', 'updated_at' => now()], 'id = :id', ['id' => $edited]);
    Database::update('courses', ['objectives' => 'Objectifs de l\'académie'], 'slug = :s', ['s' => 'cycle-integre']);
    $counts = fn () => Database::value('SELECT CONCAT((SELECT COUNT(*) FROM lessons), "/", (SELECT COUNT(*) FROM chapters), "/", (SELECT COUNT(*) FROM assessments), "/", (SELECT COUNT(*) FROM questions), "/", (SELECT COUNT(*) FROM teaching_units))');
    $before = $counts();
    exec(escapeshellarg(PHP_BINARY) . ' ' . $root . '/bin/seed.php --catalogue 2>&1', $out, $code);
    same(0, $code);
    same($before, $counts());
    same('<p>Texte de l\'académie</p>', Database::value('SELECT body FROM lessons WHERE id = ?', [$edited]));
    same('Objectifs de l\'académie', Database::value('SELECT objectives FROM courses WHERE slug = "cycle-integre"'));
});

test('Approfondissements et dossiers d\'exercices appliqués', function () {
    // The edited lesson of the previous test keeps the academy's text; every other course lesson is deepened.
    same(36, (int) Database::value('SELECT COUNT(*) FROM lessons WHERE body LIKE "%<h3>Approfondissement</h3>%"'));
    same(13, (int) Database::value('SELECT COUNT(*) FROM lessons WHERE kind IN ("practical", "case_study") AND body LIKE "%<h3>Livrable attendu</h3>%"'));
    same(0, (int) Database::value('SELECT COUNT(*) FROM lessons WHERE body LIKE "%<h3>Approfondissement</h3>%<h3>Approfondissement</h3>%"'));
    foreach (Database::all('SELECT title, body FROM lessons WHERE body LIKE "%<h3>Approfondissement</h3>%"') as $l) {
        check(strpos($l['body'], '<h3>Approfondissement</h3>') < (strpos($l['body'], '<h4>À retenir</h4>') ?: PHP_INT_MAX), 'section placed before « À retenir » : ' . $l['title']);
        same(substr_count($l['body'], '<'), substr_count(HtmlSanitizer::clean($l['body']), '<'), 'tags kept by the sanitizer : ' . $l['title']);
    }
});

test('Tronc commun : module 7 rattaché à CI-UE1 et volumes cohérents', function () use ($root) {
    $ci = (int) Database::value('SELECT id FROM courses WHERE slug = "cycle-integre"');
    $m7 = (int) Database::value('SELECT id FROM modules WHERE slug = "cadre-juridique-deontologie-communication"');
    $link = fn () => Database::one('SELECT cm.position, u.code FROM course_modules cm LEFT JOIN teaching_units u ON u.id = cm.unit_id WHERE cm.course_id = ? AND cm.module_id = ?', [$ci, $m7]);
    same(['position' => 1, 'code' => 'CI-UE1'], array_map(fn ($v) => is_numeric($v) ? (int) $v : $v, $link() ?: []));
    same('general', Database::value('SELECT department FROM modules WHERE id = ?', [$m7]));
    same(3, (int) Database::value('SELECT COUNT(*) FROM chapters WHERE module_id = ?', [$m7]));
    same(8, (int) Database::value('SELECT COUNT(*) FROM lessons WHERE module_id = ?', [$m7]));
    // Every unit of the integrated cycle now has modules whose hours match it, and the cycle total matches its units.
    foreach (Database::all('SELECT u.code, u.hours, COALESCE(SUM(m.duration_hours), 0) AS mh FROM teaching_units u LEFT JOIN course_modules cm ON cm.unit_id = u.id LEFT JOIN modules m ON m.id = cm.module_id WHERE u.course_id = ? GROUP BY u.id, u.code, u.hours', [$ci]) as $u) {
        same((int) $u['hours'], (int) $u['mh'], $u['code']);
    }
    same(408, (int) Database::value('SELECT total_hours FROM courses WHERE id = ?', [$ci]));

    // An installation made before module 7: the module is linked at the head of the cycle and the original
    // values are corrected, while a value changed by the academy is kept.
    Database::query('DELETE FROM course_modules WHERE course_id = ? AND module_id = ?', [$ci, $m7]);
    Database::query('UPDATE course_modules SET position = position - 1 WHERE course_id = ?', [$ci]);
    Database::query('UPDATE teaching_units SET hours = 48 WHERE code = "CI-UE2"');
    Database::query('UPDATE courses SET total_hours = 400 WHERE id = ?', [$ci]);
    exec(escapeshellarg(PHP_BINARY) . ' ' . $root . '/bin/seed.php --catalogue 2>&1', $out, $code);
    same(0, $code);
    same(['position' => 1, 'code' => 'CI-UE1'], array_map(fn ($v) => is_numeric($v) ? (int) $v : $v, $link() ?: []));
    same(7, (int) Database::value('SELECT MAX(position) FROM course_modules WHERE course_id = ?', [$ci]));
    same(60, (int) Database::value('SELECT hours FROM teaching_units WHERE code = "CI-UE2"'));
    same(400, (int) Database::value('SELECT total_hours FROM courses WHERE id = ?', [$ci]));
    Database::query('UPDATE courses SET total_hours = 408 WHERE id = ?', [$ci]);
    same(['I', 'VI', 'VII', 'IX', 'XIV', 'XL'], array_map('roman', [1, 6, 7, 9, 14, 40]));
    same('0', roman(0));
});

test('Production : programme chargeable, comptes de démonstration refusés', function () use ($root) {
    $run = function (string $args) use ($root): int {
        exec('APP_ENV=production ' . escapeshellarg(PHP_BINARY) . ' ' . $root . '/bin/seed.php ' . $args . ' 2>&1', $out, $code);
        return $code;
    };
    check($run('--demo') !== 0, '--demo accepted in production');
    check($run('--catalogue') !== 0, '--catalogue accepted in production');
    $lessons = (int) Database::value('SELECT COUNT(*) FROM lessons');
    same(0, $run('--programme'));
    same($lessons, (int) Database::value('SELECT COUNT(*) FROM lessons'));
    same(0, (int) Database::value('SELECT COUNT(*) FROM users WHERE is_demo = 1 AND email LIKE "%@demo.psda.local"'));
});

test('Mise en service : adoption en une commande et liste de contrôle', function () use ($root) {
    $cmd = fn (string $script, string $args = '') => [exec('APP_ENV=production ' . escapeshellarg(PHP_BINARY) . ' ' . $root . '/bin/' . $script . ' ' . $args . ' 2>&1', $out, $code), $code, implode("\n", $out)];
    check($cmd('seed.php', '--adopt')[1] !== 0, '--adopt accepted without --programme');
    check($cmd('seed.php', '--demo --adopt')[1] !== 0, '--adopt accepted with --demo');
    [, $code, $out] = $cmd('check.php');
    same(1, $code);
    check(str_contains($out, '[À VÉRIFIER] Programme officiel'), $out);
    [, $code, $out] = $cmd('seed.php', '--programme --adopt');
    same(0, $code, $out);
    same(0, (int) Database::value('SELECT COUNT(*) FROM courses WHERE is_demo = 1 AND status <> "archived"'));
    same(0, (int) Database::value('SELECT COUNT(*) FROM modules m JOIN course_modules cm ON cm.module_id = m.id WHERE m.is_demo = 1'));
    same('0', Database::value('SELECT `value` FROM settings WHERE `key` = "demo_public"'));
    same(1, (int) Database::value('SELECT COUNT(*) FROM audit_logs WHERE action = "demo.adopted"'));
    // Running it again changes nothing, and the checklist now reports the programme as official.
    [, $code, $out] = $cmd('seed.php', '--programme --adopt');
    same(0, $code);
    check(str_contains($out, 'Nothing left to adopt'), $out);
    [, , $out] = $cmd('check.php');
    check(str_contains($out, '[PRÊT]      Programme officiel') && str_contains($out, '[PRÊT]      Formations publiées'), $out);
    check(!str_contains($out, 'test-secret'), 'secret printed');
});

echo "\n" . ($failed ? "\033[31m" . count($failed) . " échec(s)\033[0m, " : '') . "$passed réussi(s)\n";
exit($failed ? 1 : 0);
