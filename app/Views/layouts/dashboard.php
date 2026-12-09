<?php
use App\Core\Auth;
$u = Auth::user();
$isStudent = $u['role_slug'] === 'student';
$unread = App\Services\NotificationService::unreadCount((int) $u['id']);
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
    ['Candidatures', '/admin/candidatures', 'fa-regular fa-folder-open', 'applications.manage'],
    ['Étudiants', '/admin/etudiants', 'fa-solid fa-user-graduate', 'students.view'],
    ['Formateurs', '/admin/formateurs', 'fa-solid fa-chalkboard-user', 'trainers.manage'],
    ['Formations et modules', '/admin/formations', 'fa-solid fa-book', 'courses.manage'],
    ['Calendrier', '/admin/calendrier', 'fa-regular fa-calendar', 'courses.manage'],
    ['Évaluations', '/admin/evaluations', 'fa-regular fa-pen-to-square', 'assessments.manage'],
    ['Certifications', '/admin/certifications', 'fa-solid fa-award', 'certificates.view'],
    ['Abonnements', '/admin/abonnements', 'fa-solid fa-arrows-rotate', 'billing.view'],
    ['Échéances', '/admin/echeances', 'fa-regular fa-clock', 'billing.view'],
    ['Transactions', '/admin/transactions', 'fa-solid fa-money-bill-transfer', 'billing.view'],
    ['Remboursements', '/admin/remboursements', 'fa-solid fa-rotate-left', 'billing.view'],
    ['Webhooks', '/admin/webhooks', 'fa-solid fa-satellite-dish', 'billing.view'],
    ['Rapports', '/admin/rapports', 'fa-solid fa-chart-line', 'reports.view'],
    ['Notifications', '/admin/notifications', 'fa-regular fa-bell', 'notifications.send'],
    ['Personnel et rôles', '/admin/utilisateurs', 'fa-solid fa-user-shield', 'users.manage'],
    ['Journal d\'audit', '/admin/journal', 'fa-solid fa-list-check', 'audit.view'],
];
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!doctype html>
<html lang="fr" data-theme="light">
<head>
<?= App\Core\View::partial('partials/head', get_defined_vars()) ?>
<link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
</head>
<body class="dash <?= $isStudent ? 'dash--student' : 'dash--admin' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<aside class="side" id="side" aria-label="Navigation de l'espace">
  <a class="side__brand" href="<?= e(url('/')) ?>"><?= svg_inline('emblem', 'side__seal') ?><span><strong>PSDA</strong><small><?= $isStudent ? 'Espace participant' : 'Administration' ?></small></span></a>
  <nav class="side__nav">
    <?php foreach ($nav as $item): [$label, $href, $icon, $perm] = $item; $exact = $item[4] ?? false;
      if ($perm && !Auth::can($perm)) continue;
      $active = $exact ? $path === $href : str_starts_with($path, $href); ?>
      <a href="<?= e(url($href)) ?>" class="<?= $active ? 'is-active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>><i class="<?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span><?php if ($href === '/espace/notifications' && $unread): ?><em class="side__count" data-unread-count><?= $unread ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="side__foot">
    <span class="small"><?= e($u['role_name']) ?></span>
  </div>
</aside>
<div class="dash__main">
  <header class="dash__top">
    <button class="icon-btn dash__burger" type="button" aria-controls="side" aria-expanded="false" aria-label="Menu" data-side-toggle><i class="fa-solid fa-bars"></i></button>
    <div class="dash__title"><?= e($pageTitle ?? '') ?></div>
    <div class="dash__tools">
      <button class="icon-btn" type="button" data-theme-toggle aria-label="Changer de thème"><i class="fa-regular fa-moon"></i></button>
      <?php if ($isStudent): ?><a class="icon-btn dash__bell" href="<?= e(url('/espace/notifications')) ?>" aria-label="Notifications"><i class="fa-regular fa-bell"></i><?php if ($unread): ?><span class="dot"></span><?php endif; ?></a><?php endif; ?>
      <span class="dash__user"><span class="avatar" aria-hidden="true"><?= e(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1)) ?></span><span class="dash__name"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></span></span>
      <form method="post" action="<?= e(url('/deconnexion')) ?>"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Se déconnecter" title="Se déconnecter"><i class="fa-solid fa-arrow-right-from-bracket"></i></button></form>
    </div>
  </header>
  <main id="contenu" class="dash__content">
    <?= $content ?>
  </main>
</div>
<div class="side__scrim" data-side-toggle></div>
<?= App\Core\View::partial('partials/toasts', ['flash' => $flash ?? []]) ?>
<script src="<?= e(asset('vendor/gsap.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/aos.js')) ?>"></script>
<script src="<?= e(asset('vendor/chart.umd.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/qrcode.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/dashboard.js')) ?>"></script>
</body>
</html>
