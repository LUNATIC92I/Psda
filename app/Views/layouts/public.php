<?php use App\Core\Auth; $u = Auth::user(); ?>
<!doctype html>
<html lang="fr" data-theme="light">
<head>
<?= App\Core\View::partial('partials/head', get_defined_vars()) ?>
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-intro="<?= !empty($intro) ? '1' : '0' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
<?php if (!empty($intro)): ?>
<div class="loader" id="loader" aria-hidden="true">
  <?= svg_inline('emblem', 'loader__seal') ?>
  <span class="loader__words">Excellence, Discipline, Protection et Protocole</span>
  <span class="loader__line"></span>
</div>
<?php endif; ?>
<div class="topbar">
  <div class="wrap">
    <span>Académie internationale de formation des cadres</span>
    <div class="topbar__links">
      <a href="<?= e(url('/verification')) ?>"><i class="fa-regular fa-circle-check"></i> <span>Vérifier un certificat</span></a>
      <?php if ($u): ?>
        <a href="<?= e(url(Auth::homePath())) ?>"><i class="fa-regular fa-user"></i> <span><?= e($u['first_name']) ?></span></a>
      <?php else: ?>
        <a href="<?= e(url('/connexion')) ?>"><i class="fa-regular fa-user"></i> <span>Espace participant</span></a>
      <?php endif; ?>
    </div>
  </div>
</div>
<header class="header" id="header">
  <div class="wrap">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="PSDA, accueil">
      <?= svg_inline('emblem', 'brand__seal') ?>
      <span class="brand__name"><strong>PSDA</strong><span>Presidential Security &amp; Diplomatic Academy</span></span>
    </a>
    <nav class="nav" aria-label="Navigation principale">
      <a href="<?= e(url('/academie')) ?>" class="<?= is_active_path('/academie') ? 'is-active' : '' ?>">L'Académie</a>
      <a href="<?= e(url('/departements/presidential-security')) ?>" class="<?= is_active_path('/departements/presidential-security') ? 'is-active' : '' ?>">Sécurité</a>
      <a href="<?= e(url('/departements/diplomatic-protocol')) ?>" class="<?= is_active_path('/departements/diplomatic-protocol') ? 'is-active' : '' ?>">Protocole</a>
      <a href="<?= e(url('/formations')) ?>" class="<?= is_active_path('/formations') ? 'is-active' : '' ?>">Formations</a>
      <a href="<?= e(url('/#admission')) ?>">Admission</a>
      <button class="icon-btn" type="button" data-theme-toggle aria-label="Changer de thème"><i class="fa-regular fa-moon"></i></button>
      <a class="btn btn--small btn--solid" href="<?= e(url('/inscription')) ?>">Candidater</a>
    </nav>
    <button class="icon-btn burger" type="button" aria-expanded="false" aria-controls="mobile-nav" aria-label="Ouvrir le menu" data-burger><span></span><span></span></button>
  </div>
</header>
<nav class="mobile-nav" id="mobile-nav" aria-label="Menu mobile">
  <a href="<?= e(url('/academie')) ?>">L'Académie</a>
  <a href="<?= e(url('/departements/presidential-security')) ?>">Presidential Security</a>
  <a href="<?= e(url('/departements/diplomatic-protocol')) ?>">Diplomatic Protocol</a>
  <a href="<?= e(url('/formations')) ?>">Formations</a>
  <a href="<?= e(url('/#admission')) ?>">Admission et tarifs</a>
  <a href="<?= e(url('/verification')) ?>">Vérifier un certificat</a>
  <a href="<?= e(url($u ? Auth::homePath() : '/connexion')) ?>"><?= $u ? 'Mon espace' : 'Espace participant' ?></a>
  <button class="btn btn--light btn--small" type="button" data-theme-toggle>Mode clair ou sombre</button>
  <a class="btn" href="<?= e(url('/inscription')) ?>">Déposer une candidature</a>
</nav>

<main id="contenu">
<?= $content ?>
</main>

<?= App\Core\View::partial('partials/footer') ?>
<?= App\Core\View::partial('partials/toasts', ['flash' => $flash ?? []]) ?>
<div class="page-fade" aria-hidden="true"></div>
<script src="<?= e(asset('vendor/gsap.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/ScrollTrigger.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/aos.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $s): ?><script src="<?= e(asset($s)) ?>"></script><?php endforeach; ?>
</body>
</html>
