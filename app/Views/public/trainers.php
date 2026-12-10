<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><a href="<?= e(url('/academie')) ?>">L'Académie</a><span>/</span><span>Formateurs</span></nav>
    <h1 class="h1">Les formateurs de l'académie.</h1>
    <p class="lede">Praticiens et pédagogues qui ont accepté la publication de leur profil.</p>
  </div>
</header>
<section class="sec">
  <div class="wrap">
    <?php if ($trainers): ?>
    <div class="people">
      <?php foreach ($trainers as $t): ?>
      <a class="person-card" href="<?= e(url('/formateurs/' . $t['slug'])) ?>">
        <?php if ($t['photo_path']): ?><img src="<?= e(url('/formateurs/' . $t['slug'] . '/photo')) ?>" alt="" loading="lazy"><?php else: ?><span class="person-card__mono" aria-hidden="true"><?= e(mb_substr($t['first_name'], 0, 1) . mb_substr($t['last_name'], 0, 1)) ?></span><?php endif; ?>
        <span class="label"><?= e($t['title']) ?></span>
        <h2 class="h3"><?= e($t['first_name'] . ' ' . $t['last_name']) ?></h2>
        <p><?= e($t['specialty']) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="lede">La présentation du corps enseignant sera publiée prochainement, après accord de chaque formateur.</p>
    <?php endif; ?>
  </div>
</section>
