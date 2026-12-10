<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    $base = rtrim((string) Env::get('APP_BASE_PATH', ''), '/');
    return $base . '/' . ltrim($path, '/');
}

function absolute_url(string $path = '/'): string
{
    return rtrim((string) Env::get('APP_URL', 'http://localhost:8000'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr((string) filemtime($file), -6) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function csrf_token(): string
{
    return Csrf::token();
}

function now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function money(int|float|string|null $amount, string $currency = 'FCFA'): string
{
    return number_format((float) $amount, 0, ',', "\u{202F}") . "\u{00A0}" . $currency;
}

function fr_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date . (strlen($date) > 10 ? ' UTC' : ''));
    $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $tz = new DateTimeZone((string) Env::get('APP_TIMEZONE', 'Africa/Abidjan'));
    $d = (new DateTime('@' . $ts))->setTimezone($tz);
    $out = $d->format('j') . ' ' . $months[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    return $withTime ? $out . ' à ' . $d->format('H\hi') : $out;
}

/** Relative French date for activity feeds ("il y a 3 h"), with the full date beyond a week. */
function fr_ago(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date . (strlen($date) > 10 ? ' UTC' : ''));
    $d = time() - $ts;
    return match (true) {
        $d < 60 => "à l'instant",
        $d < 3600 => 'il y a ' . intdiv($d, 60) . ' min',
        $d < 86400 => 'il y a ' . intdiv($d, 3600) . ' h',
        $d < 172800 => 'hier',
        $d < 604800 => 'il y a ' . intdiv($d, 86400) . ' jours',
        default => fr_date($date),
    };
}

function client_ip(): string
{
    // Only trust X-Forwarded-For when explicitly configured behind a known proxy.
    if (Env::get('TRUST_PROXY') && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function input(string $key, mixed $default = null): mixed
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function old(string $key, string $default = ''): string
{
    return e($GLOBALS['_old'][$key] ?? $default);
}

function field_error(string $key): string
{
    $err = $GLOBALS['_errors'][$key] ?? null;
    return $err ? '<p class="field-error" role="alert">' . e($err) . '</p>' : '';
}

function status_label(string $status): string
{
    return [
        'pending' => 'En attente', 'submitted' => 'Soumise', 'under_review' => 'En examen', 'approved' => 'Admise',
        'rejected' => 'Non retenue', 'active' => 'Actif', 'past_due' => 'Échéance impayée', 'suspended' => 'Suspendu',
        'cancelled' => 'Résilié', 'expired' => 'Expiré', 'paid' => 'Réglé', 'failed' => 'Échec', 'succeeded' => 'Réussi',
        'initiated' => 'Initié', 'refunded' => 'Remboursé', 'issued' => 'Émis', 'void' => 'Annulé', 'revoked' => 'Révoqué',
        'in_progress' => 'En cours', 'completed' => 'Terminé', 'awaiting_payment' => 'Paiement attendu',
        'requested' => 'Demandé', 'processed' => 'Traité', 'scheduled' => 'Programmé', 'draft' => 'Brouillon',
        'published' => 'Publié', 'payment_pending' => 'Paiement en attente', 'enrolled' => 'Inscrit', 'inactive' => 'Inactif',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function badge(string $status): string
{
    $tone = match ($status) {
        'active', 'paid', 'succeeded', 'approved', 'issued', 'completed', 'published', 'processed', 'enrolled' => 'ok',
        'failed', 'rejected', 'revoked', 'past_due', 'suspended', 'void' => 'alert',
        'cancelled', 'expired', 'refunded', 'draft', 'inactive' => 'muted',
        default => 'wait',
    };
    return '<span class="badge badge--' . $tone . '">' . e(status_label($status)) . '</span>';
}

function is_active_path(string $prefix): bool
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return $prefix === '/' ? $path === '/' : str_starts_with($path, $prefix);
}

function photo(string $name, string $alt, string $class = ''): string
{
    // Licensed institutional photographs are placed in public/assets/img/photos.
    // When a file is missing, an architectural plate drawn for PSDA is used instead.
    foreach (['jpg', 'webp', 'jpeg'] as $ext) {
        if (is_file(APP_ROOT . "/public/assets/img/photos/$name.$ext")) {
            return '<img class="' . e($class) . '" src="' . e(asset("img/photos/$name.$ext")) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">';
        }
    }
    return '<img class="' . e($class) . ' is-plate" src="' . e(asset("img/plates/$name.svg")) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">';
}

/** Inline an SVG from public/assets/img so that it inherits currentColor. */
function svg_inline(string $name, string $class = '', string $label = ''): string
{
    static $cache = [];
    $cache[$name] ??= (string) @file_get_contents(APP_ROOT . '/public/assets/img/' . basename($name) . '.svg');
    $svg = preg_replace('/<title[^>]*>.*?<\/title>/s', '', $cache[$name]) ?? '';
    // Make ids unique per inclusion so several emblems can live on one page.
    $uid = 'e' . bin2hex(random_bytes(3));
    $svg = str_replace(['id="ring"', '#ring', 'aria-labelledby="t"'], ['id="ring' . $uid . '"', '#ring' . $uid, ''], $svg);
    $attrs = ' class="' . e($class) . '"' . ($label !== '' ? ' role="img" aria-label="' . e($label) . '"' : ' aria-hidden="true" focusable="false"');
    return preg_replace('/<svg\b([^>]*?)\s+role="img"/', '<svg$1', preg_replace('/<svg\b/', '<svg' . $attrs, $svg, 1) ?? '', 1) ?? '';
}

function channel_label(?string $channel): string
{
    return [
        'orange_money' => 'Orange Money', 'mtn_momo' => 'MTN Mobile Money', 'moov_money' => 'Moov Money',
        'wave' => 'Wave', 'card' => 'Carte bancaire',
    ][(string) $channel] ?? ucwords(str_replace('_', ' ', (string) $channel));
}

function provider_label(?string $provider): string
{
    return ['cinetpay' => 'CinetPay', 'sandbox' => 'prestataire de test'][(string) $provider] ?? (string) $provider;
}

/* Academic management --------------------------------------------------------- */

function setting(string $key, ?string $default = null): ?string
{
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        try {
            $v = App\Core\Database::value('SELECT `value` FROM settings WHERE `key` = ?', [$key]);
        } catch (\Throwable) {
            $v = null;
        }
        $cache[$key] = $v === null || $v === false ? null : (string) $v;
    }
    return $cache[$key] ?? $default;
}

/** Whether demonstration content may be shown on the public site (always marked as such). */
function demo_public(): bool
{
    return setting('demo_public', '0') === '1';
}

/** SQL fragment hiding demonstration rows from the public site when the academy has switched them off. */
function demo_filter(string $alias): string
{
    return demo_public() ? '' : ' AND ' . $alias . '.is_demo = 0';
}

function demo_badge(mixed $flag): string
{
    return $flag ? '<span class="badge badge--demo" title="Donnée de démonstration : elle ne représente aucun contenu ni aucune personne réels">Démo</span>' : '';
}

const WORKFLOW = [
    'draft' => 'Brouillon', 'preparing' => 'En préparation', 'pending' => 'En attente de validation',
    'validated' => 'Validé', 'published' => 'Publié', 'archived' => 'Archivé',
];

function workflow_label(string $status): string
{
    return WORKFLOW[$status] ?? $status;
}

function workflow_badge(string $status): string
{
    $tone = match ($status) {
        'published' => 'ok', 'validated' => 'info', 'pending' => 'wait', 'archived' => 'muted', default => 'draft',
    };
    return '<span class="badge badge--' . $tone . '">' . e(workflow_label($status)) . '</span>';
}

const SESSION_KINDS = [
    'in_person' => 'Cours présentiel', 'online' => 'Cours en ligne', 'practical' => 'Travaux pratiques',
    'workshop' => 'Atelier professionnel', 'conference' => 'Conférence', 'seminar' => 'Séminaire', 'exam' => 'Examen',
];

const ASSESSMENT_KINDS = [
    'quiz' => 'QCM', 'open' => 'Questions ouvertes', 'case_study' => 'Étude de cas', 'practical' => 'Exercice pratique',
    'midterm' => 'Évaluation intermédiaire', 'final' => 'Examen final',
];

const LESSON_KINDS = ['lesson' => 'Leçon', 'practical' => 'Travaux pratiques', 'case_study' => 'Étude de cas'];

const PERSON_STATUSES = ['active' => 'Actif', 'pending' => 'En attente', 'suspended' => 'Suspendu', 'former' => 'Ancien collaborateur'];

const STAFF_DEPARTMENTS = [
    'general_direction' => 'Direction générale', 'academic_direction' => 'Direction académique',
    'pedagogical_direction' => 'Direction pédagogique', 'administration' => 'Administration',
    'finance' => 'Finances', 'admissions' => 'Admissions', 'human_resources' => 'Ressources humaines',
    'it' => 'Informatique', 'general_secretariat' => 'Secrétariat général', 'communication' => 'Communication',
];

function person_badge(string $status): string
{
    $tone = ['active' => 'ok', 'pending' => 'wait', 'suspended' => 'alert', 'former' => 'muted'][$status] ?? 'muted';
    return '<span class="badge badge--' . $tone . '">' . e(PERSON_STATUSES[$status] ?? $status) . '</span>';
}

/** Plain lines of a multi-line text field. */
function lines(?string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) $text))), fn ($l) => $l !== ''));
}

/** Embeddable player address for YouTube or Vimeo links (the only video hosts allowed by the CSP), or null. */
function video_embed(?string $url): ?string
{
    if (!$url) {
        return null;
    }
    if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})~', $url, $m)) {
        return 'https://www.youtube-nocookie.com/embed/' . $m[1];
    }
    if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}

/** A month given in the query string (YYYY-MM), checked strictly; the current month otherwise. */
function month_param(string $key = 'mois'): string
{
    $v = (string) ($_GET[$key] ?? '');
    if (preg_match('/^(\d{4})-(\d{2})$/', $v, $m) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100 && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
        return $v;
    }
    return gmdate('Y-m');
}

/* Legal identity of the institution -------------------------------------------- */

/** Fields entered by the academy in « Identité de l'établissement ». Nothing is pre-filled except the name. */
function legal_fields(): array
{
    return [
        'legal_name' => ['Dénomination', 190, true],
        'legal_form' => ['Forme juridique', 120, true],
        'legal_capital' => ['Capital social', 60, false],
        'legal_rccm' => ['Numéro RCCM (registre du commerce)', 80, true],
        'legal_nif' => ['Numéro d\'identification fiscale', 80, true],
        'legal_approval' => ['Agrément ou autorisation', 255, false],
        'legal_address' => ['Siège social', 255, true],
        'legal_city' => ['Ville', 120, false],
        'legal_country' => ['Pays', 120, true],
        'legal_phone' => ['Téléphone', 40, false],
        'legal_email' => ['E-mail de contact', 190, false],
        'legal_director' => ['Directeur de la publication', 160, true],
        'legal_host_name' => ['Hébergeur du site', 160, true],
        'legal_host_address' => ['Coordonnées de l\'hébergeur', 255, false],
    ];
}

function legal(string $key): string
{
    $v = trim((string) setting($key, ''));
    return $v === '' && $key === 'legal_name' ? 'Presidential Security & Diplomatic Academy' : $v;
}

/** Required fields still empty, by label. */
function legal_missing(): array
{
    $out = [];
    foreach (legal_fields() as $k => [$label, , $required]) {
        if ($required && legal($k) === '') {
            $out[] = $label;
        }
    }
    return $out;
}

/**
 * Hides demonstration sessions from real participants: their dates are invented and must never reach
 * a real calendar. Demonstration accounts keep seeing them so the demonstration still works.
 */
function demo_sessions_sql(string $alias = 's'): string
{
    return (int) (App\Core\Auth::user()['is_demo'] ?? 0) === 1 ? '' : ' AND ' . $alias . '.is_demo = 0';
}

/**
 * Split of a module's announced hours between lessons available online and supervised in-person work
 * (sessions, exercises, assessments). Online time is the sum of the published lessons' durations.
 * @return array{online: float, onsite: float}
 */
function module_hours(int $totalHours, array $lessons): array
{
    $online = round(array_sum(array_map(fn ($l) => (int) ($l['duration_minutes'] ?? 0), $lessons)) / 60 * 2) / 2;
    return ['online' => $online, 'onsite' => max(0, $totalHours - $online)];
}

function hours_label(float $h): string
{
    return str_replace('.', ',', rtrim(rtrim(number_format($h, 1, '.', ''), '0'), '.')) . ' h';
}

/** Roman numeral for a module or formation number (any positive integer; others are shown as digits). */
function roman(int $n): string
{
    if ($n < 1 || $n > 3999) {
        return (string) $n;
    }
    $out = '';
    foreach (['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1] as $r => $v) {
        while ($n >= $v) {
            $out .= $r;
            $n -= $v;
        }
    }
    return $out;
}
