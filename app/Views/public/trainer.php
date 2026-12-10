<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><a href="<?= e(url('/formateurs')) ?>">Formateurs</a><span>/</span><span><?= e($t['first_name'] . ' ' . $t['last_name']) ?></span></nav>
    <span class="label"><?= e($t['title']) ?></span>
    <h1 class="h1"><?= e($t['first_name'] . ' ' . $t['last_name']) ?></h1>
    <p class="lede"><?= e($t['specialty']) ?><?= $t['country'] ? ' · ' . e($t['country']) : '' ?></p>
  </div>
</header>
<section class="sec">
  <div class="wrap profile">
    <aside class="profile__aside">
      <?php if ($t['photo_path']): ?><img class="profile__photo" src="<?= e(url('/formateurs/' . $t['slug'] . '/photo')) ?>" alt="Portrait de <?= e($t['first_name'] . ' ' . $t['last_name']) ?>"><?php endif; ?>
      <?php if ($t['languages']): ?><p class="small"><span class="label label--plain">Langues</span><br><?= e($t['languages']) ?></p><?php endif; ?>
      <?php if ($courses): ?><p class="small"><span class="label label--plain">Intervient dans</span></p><ul class="list"><?php foreach ($courses as $c): ?><li><?= e($c['title']) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </aside>
    <div class="profile__body prose">
      <?php foreach (lines($t['bio']) as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
      <?php if ($t['experience']): ?><h2 class="h3">Expérience</h2><?php foreach (lines($t['experience']) as $p): ?><p><?= e($p) ?></p><?php endforeach; ?><?php endif; ?>
      <?php if ($t['diplomas']): ?><h2 class="h3">Diplômes</h2><ul><?php foreach (lines($t['diplomas']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($t['certifications']): ?><h2 class="h3">Certifications</h2><ul><?php foreach (lines($t['certifications']) as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <p class="note">Informations communiquées par le formateur et publiées avec son accord.</p>
    </div>
  </div>
</section>
