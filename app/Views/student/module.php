<div class="dhead">
  <div><a class="small" href="<?= e(url('/espace/formations')) ?>">Mes formations</a><span class="label" style="display:block;margin-top:8px">Module <?= (int) $m['number'] ?></span><h1><?= e($m['title']) ?></h1></div>
  <div style="min-width:220px"><span class="small muted">Progression <span data-progress-value><?= (int) $progress ?> %</span></span><div class="progress progress--lg" style="margin-top:8px"><span data-progress-bar="<?= (int) $progress ?>"></span></div></div>
</div>
<div class="cols">
  <section class="panel c-8">
    <div class="panel__head"><h2>Chapitres</h2></div>
    <?php foreach ($lessons as $i => $l): ?>
    <a class="module-card" href="<?= e(url('/espace/lecons/' . $l['id'])) ?>">
      <span class="module-card__n"><?= $i + 1 ?></span>
      <span><h3><?= e($l['title']) ?></h3><span class="small muted"><?= (int) $l['duration_minutes'] ?> min · <?= $l['type'] === 'video' ? 'Vidéo' : ($l['type'] === 'pdf' ? 'Document PDF' : 'Texte') ?><?= $l['is_restricted'] ? ' · Séance en présentiel' : '' ?></span></span>
      <span><?= $l['completed_at'] ? badge('completed') : '<span class="badge badge--muted">À faire</span>' ?></span>
    </a>
    <?php endforeach; ?>
  </section>
  <div class="c-4">
    <section class="panel panel--green">
      <div class="panel__head"><h2>Évaluation</h2></div>
      <?php foreach ($assessments as $a): ?>
        <p><?= e($a['title']) ?></p>
        <p class="small" style="color:var(--muted)">Seuil <?= (int) $a['pass_mark'] ?> % · <?= (int) $a['duration_minutes'] ?> min · <?= (int) $a['used'] ?>/<?= (int) $a['max_attempts'] ?> tentatives</p>
        <?php if ($a['best'] && $a['best']['passed']): ?><p><?= badge('approved') ?> Meilleur score : <?= e(number_format((float) $a['best']['percent'], 0)) ?> %</p>
        <?php elseif ($a['used'] < $a['max_attempts']): ?><a class="btn btn--small" href="<?= e(url('/espace/evaluations/' . $a['id'])) ?>">Commencer l'évaluation</a>
        <?php else: ?><p class="small">Tentatives épuisées : contactez votre formateur.</p><?php endif; ?>
      <?php endforeach; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Objectifs</h2></div>
      <ul class="list"><?php foreach (array_filter(explode("\n", $m['objectives'])) as $o): ?><li><?= e(trim($o)) ?></li><?php endforeach; ?></ul>
    </section>
  </div>
</div>
