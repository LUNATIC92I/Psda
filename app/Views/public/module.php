<?php
$isSec = $m['department'] === 'security';
$lines = fn (string $s) => array_filter(array_map('trim', explode("\n", $s)));
?>
<header class="page-head <?= $isSec ? 'page-head--ink' : 'page-head--green' ?>">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><a href="<?= e(url('/formations')) ?>">Formations</a><span>/</span><span>Module <?= e(roman((int) $m['number'])) ?></span></nav>
    <span class="label" style="color:var(--bronze-soft);margin-top:30px">Module <?= e(roman((int) $m['number'])) ?> · <?= ['security' => 'Département Presidential Security', 'protocol' => 'Département Diplomatic Protocol'][$m['department']] ?? 'Tronc commun des deux départements' ?></span>
    <h1 class="h1"><?= e($m['title']) ?></h1>
    <p class="lede"><?= e($m['summary']) ?></p>
  </div>
</header>
<?= App\Core\View::partial('partials/demo-notice', ['items' => [$m]]) ?>

<section class="sec sec--tight">
  <div class="wrap module-layout">
    <div class="module-layout__main prose">
      <span class="label">Objectifs</span>
      <h2 style="margin-top:12px">À l'issue du module, le participant sera capable de :</h2>
      <ol class="objectives__list" style="margin-bottom:40px">
        <?php foreach ($lines($m['objectives']) as $o): ?><li><p style="color:inherit"><?= e($o) ?></p></li><?php endforeach; ?>
      </ol>

      <span class="label">Programme détaillé</span>
      <h2 style="margin-top:12px"><?= array_filter(array_column($lessons, 'chapter_id')) ? 'Chapitres et leçons' : 'Leçons' ?></h2>
      <?php $chap = false; $open = false; foreach ($lessons as $l): ?>
        <?php if ($l['chapter_id'] !== $chap): $chap = $l['chapter_id']; if ($open): ?></ol><?php endif; ?>
          <?php if ($l['chapter_title']): ?><h3 class="programme__chap"><?= e($l['chapter_title']) ?></h3><?php endif; ?>
          <ol class="programme"><?php $open = true; endif; ?>
        <li><?= e($l['title']) ?> <span class="small muted">· <?= e(LESSON_KINDS[$l['kind']] ?? 'Leçon') ?> · <?= (int) $l['duration_minutes'] ?> min<?= $l['is_restricted'] ? ' · en présentiel' : '' ?></span></li>
      <?php endforeach; if ($open): ?></ol><?php endif; ?>
      <?php if ($m['restricted_note']): ?>
      <div class="restricted"><i class="fa-solid fa-building-columns"></i><span><?= e($m['restricted_note']) ?></span></div>
      <?php endif; ?>

      <h2>Compétences acquises</h2>
      <ul><?php foreach ($lines($m['skills']) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul>
      <h2>Prérequis</h2>
      <ul><?php foreach ($lines($m['prerequisites']) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul>
      <h2>Supports pédagogiques</h2>
      <ul><?php foreach ($lines($m['materials']) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul>
      <h2>Évaluations</h2>
      <ul><?php foreach ($lines($m['evaluation']) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul>
    </div>
    <aside class="module-layout__side">
      <dl class="facts">
        <dt>Durée</dt><dd><?= (int) $m['duration_hours'] ?> heures sur <?= (int) $m['duration_weeks'] ?> semaines</dd>
        <?php $split = module_hours((int) $m['duration_hours'], $lessons); ?>
        <?php if ($split['online'] > 0 && $split['onsite'] > 0): ?><dt>Répartition</dt><dd><?= e(hours_label($split['online'])) ?> de cours en ligne<br><?= e(hours_label($split['onsite'])) ?> en présentiel encadré : séances, exercices, mises en situation et évaluations</dd><?php endif; ?>
        <dt>Leçons</dt><dd><?= count($lessons) ?></dd>
        <?php if ($assessments): ?><dt>Évaluations</dt><dd><?php foreach ($assessments as $a): ?><?= e(ASSESSMENT_KINDS[$a['kind']] ?? $a['kind']) ?>, seuil <?= (int) $a['pass_mark'] ?> %<br><?php endforeach; ?></dd><?php endif; ?>
        <?php if ($m['trainer_name']): ?><dt>Responsable</dt><dd><a href="<?= e(url('/formateurs/' . $m['trainer_slug'])) ?>"><?= e($m['trainer_name']) ?></a><br><span class="small muted"><?= e($m['trainer_title']) ?></span></dd><?php endif; ?>
        <dt>Inclus dans</dt><dd><?php foreach ($courses as $c): ?><?= e($c['title']) ?><br><?php endforeach; ?></dd>
        <dt>Tarif</dt><dd><?= e(money(360000)) ?> par trimestre</dd>
      </dl>
      <a class="btn btn--solid" style="margin-top:24px;width:100%;justify-content:center" href="<?= e(url('/inscription')) ?>">Candidater</a>
    </aside>
  </div>
</section>

<nav class="sec sec--paper sec--tight" aria-label="Autres modules">
  <div class="wrap">
    <span class="label">Autres modules</span>
    <div class="index" style="margin-top:20px">
      <?php foreach ($siblings as $s): if ($s['slug'] === $m['slug']) continue; ?>
      <a class="index__row index__row--compact" href="<?= e(url('/formations/' . $s['slug'])) ?>"><span class="index__num"><?= e(roman((int) $s['number'])) ?></span><span class="index__title" style="font-size:1.25rem"><?= e($s['title']) ?></span><span class="index__go" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</nav>
