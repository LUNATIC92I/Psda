<?php $romans = ['I','II','III','IV','V','VI','VII','VIII']; $deptLabel = ['security' => 'Presidential Security', 'protocol' => 'Diplomatic Protocol', 'joint' => 'Les deux départements']; ?>
<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><span>Formations</span></nav>
    <h1 class="h1">Le catalogue des formations.</h1>
    <p class="lede">Trois cycles composés à partir de six modules. Chaque trimestre est facturé <?= e(money(360000)) ?>, quelle que soit la formation choisie.</p>
  </div>
</header>
<?= App\Core\View::partial('partials/demo-notice', ['items' => array_merge($courses, $modules)]) ?>

<section class="sec sec--tight">
  <div class="wrap">
    <div class="sec-head"><div class="sec-head__k"><span class="label">Les cycles</span></div><div class="sec-head__t"><h2 class="h2">Choisir son parcours</h2></div></div>
    <div class="index">
      <?php foreach ($courses as $i => $c): ?>
      <div class="index__row index__row--cycle" data-aos="fade-up">
        <span class="index__num"><?= e($romans[$i]) ?></span>
        <span><span class="index__title"><?= e($c['title']) ?></span><br><span class="dept-tag dept-tag--<?= e($c['department'] === 'joint' ? 'security' : $c['department']) ?>"><?= e($deptLabel[$c['department']]) ?></span></span>
        <span class="index__desc"><?= e($c['summary']) ?><br><span class="small">Modules : <?php foreach ($c['modules'] as $k => $m): ?><a href="<?= e(url('/formations/' . $m['slug'])) ?>"><?= e($romans[$m['number'] - 1]) ?></a><?= $k < count($c['modules']) - 1 ? ', ' : '' ?><?php endforeach; ?></span></span>
        <span class="index__meta"><?= (int) $c['duration_months'] ?> mois<br><?= (int) ceil($c['duration_months'] / 3) ?> × <?= e(money($c['price_per_quarter'])) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec sec--paper">
  <div class="wrap">
    <div class="sec-head"><div class="sec-head__k"><span class="label">Les modules</span></div><div class="sec-head__t"><h2 class="h2">Programme détaillé par module</h2></div></div>
    <div class="index">
      <?php foreach ($modules as $m): ?>
      <a class="index__row" href="<?= e(url('/formations/' . $m['slug'])) ?>" data-aos="fade-up">
        <span class="index__num"><?= e($romans[$m['number'] - 1]) ?></span>
        <span><span class="index__title"><?= e($m['title']) ?></span><br><span class="dept-tag dept-tag--<?= e($m['department']) ?>"><?= e($deptLabel[$m['department']]) ?></span></span>
        <span class="index__desc"><?= e($m['summary']) ?></span>
        <span class="index__meta"><?= (int) $m['duration_hours'] ?> heures<br><?= (int) $m['duration_weeks'] ?> semaines</span>
        <span class="index__go" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
