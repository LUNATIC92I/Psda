<?php
use App\Core\Auth;
$u = Auth::user();
$isStudent = $u['role_slug'] === 'student';
$unread = App\Services\NotificationService::unreadCount((int) $u['id']);
$todo = $isStudent ? [] : App\Services\ActivityFeed::todo();
$badgeCount = $isStudent ? $unread : array_sum(array_column($todo, 'count'));
$nav = $isStudent ? [
    ['Tableau de bord', '/espace', 'fa-regular fa-compass', null, true],
    ['Mes formations', '/espace/formations', 'fa-solid fa-book-open', null],
    ['Évaluations', '/espace/evaluations', 'fa-regular fa-pen-to-square', null],
    ['Résultats', '/espace/resultats', 'fa-solid fa-chart-simple', null],
    ['Calendrier', '/espace/calendrier', 'fa-regular fa-calendar', null],
    ['Abonnement', '/espace/abonnement', 'fa-solid fa-arrows-rotate', null],
    ['Paiements et factures', '/espace/paiements', 'fa-regular fa-file-lines', null],
    ['Certificats', '/espace/certificats', 'fa-solid fa-award', null],
    ['Notifications', '/espace/notifications', 'fa-regular fa-bell', null],
    ['Profil', '/espace/profil', 'fa-regular fa-user', null],
] : [
    ['Tableau de bord', '/admin', 'fa-regular fa-compass', null, true],
    ['§', 'Pédagogie'],
    ['Pilotage académique', '/admin/academique', 'fa-solid fa-gauge-high', 'academic.view'],
    ['Contenus à valider', '/admin/validation', 'fa-solid fa-stamp', 'courses.manage'],
    ['Formations et modules', '/admin/formations', 'fa-solid fa-book', 'courses.manage'],
    ['Calendrier', '/admin/calendrier', 'fa-regular fa-calendar', 'sessions.manage'],
    ['Évaluations', '/admin/evaluations', 'fa-regular fa-pen-to-square', 'assessments.manage'],
    ['Corrections', '/admin/corrections', 'fa-solid fa-marker', 'grading.manage'],
    ['Résultats', '/admin/resultats', 'fa-solid fa-chart-simple', 'results.view'],
    ['Certifications', '/admin/certifications', 'fa-solid fa-award', 'certificates.view'],
    ['§', 'Participants'],
    ['Candidatures', '/admin/candidatures', 'fa-regular fa-folder-open', 'applications.manage'],
    ['Étudiants', '/admin/etudiants', 'fa-solid fa-user-graduate', 'students.view'],
    ['§', 'Équipe'],
    ['Formateurs', '/admin/formateurs', 'fa-solid fa-chalkboard-user', 'trainers.manage'],
    ['Personnel administratif', '/admin/personnel', 'fa-solid fa-id-badge', 'staff.view'],
    ['Comptes et rôles', '/admin/utilisateurs', 'fa-solid fa-user-shield', 'users.manage'],
    ['§', 'Finances'],
    ['Abonnements', '/admin/abonnements', 'fa-solid fa-arrows-rotate', 'billing.view'],
    ['Échéances', '/admin/echeances', 'fa-regular fa-clock', 'billing.view'],
    ['Transactions', '/admin/transactions', 'fa-solid fa-money-bill-transfer', 'billing.view'],
    ['Remboursements', '/admin/remboursements', 'fa-solid fa-rotate-left', 'billing.view'],
    ['Webhooks', '/admin/webhooks', 'fa-solid fa-satellite-dish', 'billing.view'],
    ['§', 'Pilotage'],
    ['Rapports', '/admin/rapports', 'fa-solid fa-chart-line', 'reports.view'],
    ['Notifications', '/admin/notifications', 'fa-regular fa-bell', 'notifications.send'],
    ['Mise en service', '/admin/mise-en-service', 'fa-solid fa-clipboard-check', 'institution.manage'],
    ['Attestations de fondateur', '/admin/attestations', 'fa-solid fa-feather-pointed', 'institution.manage'],
    ['Identité de l\'établissement', '/admin/etablissement', 'fa-solid fa-landmark', 'institution.manage'],
    ['Données de démonstration', '/admin/demo', 'fa-solid fa-flask', 'demo.manage'],
    ['Journal d\'audit', '/admin/journal', 'fa-solid fa-list-check', 'audit.view'],
];
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// Keep only the entries the user may open, and the group titles that still have entries under them.
$visible = [];
foreach ($nav as $item) {
    if ($item[0] === '§' || !$item[3] || Auth::can($item[3])) {
        $visible[] = $item;
    }
}
$nav = [];
foreach ($visible as $i => $item) {
    if ($item[0] === '§' && (!isset($visible[$i + 1]) || $visible[$i + 1][0] === '§')) {
        continue;
    }
    $nav[] = $item;
}
?>
<!doctype html>
<html lang="fr" data-theme="light">
<head>
<?php $extraCss = ['css/dashboard.css']; ?>
<?= App\Core\View::partial('partials/head', get_defined_vars()) ?>
</head>
<body class="dash <?= $isStudent ? 'dash--student' : 'dash--admin' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<aside class="side" id="side" aria-label="Navigation de l'espace">
  <a class="side__brand" href="<?= e(url('/')) ?>"><?= svg_inline('emblem', 'side__seal') ?><span><strong>PSDA</strong><small><?= $isStudent ? 'Espace participant' : 'Administration' ?></small></span></a>
  <nav class="side__nav" data-side-nav>
    <span class="side__indicator" aria-hidden="true"></span>
    <?php foreach ($nav as $item): if ($item[0] === '§') { echo '<span class="side__group">' . e($item[1]) . '</span>'; continue; } [$label, $href, $icon, $perm] = $item; $exact = $item[4] ?? false;
      $active = $exact ? $path === $href : str_starts_with($path, $href); ?>
      <a href="<?= e(url($href)) ?>" class="<?= $active ? 'is-active' : '' ?>" data-tip="<?= e($label) ?>"<?= $active ? ' aria-current="page"' : '' ?>><i class="<?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span><?php if ($href === '/espace/notifications' && $unread): ?><em class="side__count" data-unread-count><?= $unread ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="side__foot">
    <span class="small side__role"><?= e($u['role_name']) ?></span>
    <button class="side__collapse" type="button" data-side-collapse aria-label="Réduire le menu" title="Réduire le menu"><i class="fa-solid fa-angles-left" aria-hidden="true"></i></button>
  </div>
</aside>
<div class="dash__main">
  <header class="dash__top">
    <button class="icon-btn dash__burger" type="button" aria-controls="side" aria-expanded="false" aria-label="Menu" data-side-toggle><i class="fa-solid fa-bars"></i></button>
    <div class="dash__title"><?= e($pageTitle ?? '') ?></div>
    <div class="dash__tools">
      <button class="icon-btn" type="button" data-theme-toggle aria-label="Changer de thème"><i class="fa-regular fa-moon"></i></button>
      <button class="icon-btn dash__bell" type="button" data-npanel-open aria-controls="npanel" aria-expanded="false" aria-label="<?= $isStudent ? 'Notifications' : 'Centre d\'activité' ?><?= $badgeCount ? ' : ' . (int) $badgeCount . ' en attente' : '' ?>"><i class="fa-regular fa-bell" aria-hidden="true"></i><?php if ($badgeCount): ?><span class="dash__badge" data-bell-count><?= $badgeCount > 99 ? '99+' : (int) $badgeCount ?></span><?php endif; ?></button>
      <span class="dash__user"><span class="avatar" aria-hidden="true"><?= e(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1)) ?></span><span class="dash__name"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></span></span>
      <form method="post" action="<?= e(url('/deconnexion')) ?>"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Se déconnecter" title="Se déconnecter"><i class="fa-solid fa-arrow-right-from-bracket"></i></button></form>
    </div>
  </header>
  <main id="contenu" class="dash__content">
    <?= $content ?>
  </main>
</div>
<div class="side__scrim" data-side-toggle></div>
<?= App\Core\View::partial('partials/notif-panel', ['u' => $u, 'isStudent' => $isStudent, 'unread' => $unread, 'todo' => $todo]) ?>
<?= App\Core\View::partial('partials/toasts', ['flash' => $flash ?? []]) ?>
<script src="<?= e(asset('vendor/gsap.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/aos.js')) ?>"></script>
<script src="<?= e(asset('vendor/chart.umd.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/qrcode.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/dashboard.js')) ?>"></script>
<script src="<?= e(asset('js/ui.js')) ?>"></script>
<?php if (!$isStudent): ?><script src="<?= e(asset('js/editor.js')) ?>"></script><?php endif; ?>
</body>
</html>
