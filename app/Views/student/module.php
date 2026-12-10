<?php
$groups = [];
foreach ($chapters as $ch) { $groups[(int) $ch['id']] = ['chapter' => $ch, 'lessons' => []]; }
$loose = [];
foreach ($lessons as $l) {
    if ($l['chapter_id'] && isset($groups[(int) $l['chapter_id']])) { $groups[(int) $l['chapter_id']]['lessons'][] = $l; } else { $loose[] = $l; }
}
if ($loose) { $groups[0] = ['chapter' => null, 'lessons' => $loose]; }
$n = 0;
?>
<div class="dhead">
  <div><a class="small" href="<?= e(url('/espace/formations')) ?>">Mes formations</a><span class="label label--block">Module <?= (int) $m['number'] ?></span><h1><?= e($m['title']) ?></h1></div>
  <div class="dhead__progress"><span class="small muted">Progression <span data-progress-value><?= (int) $progress ?> %</span></span><div class="progress progress--lg"><span data-progress-bar="<?= (int) $progress ?>"></span></div></div>
</div>
<?php if ($m['is_demo']): ?><div class="alert alert--test demo-note"><strong>Module de démonstration.</strong> Ce contenu illustre la plateforme et ne constitue pas le programme officiel de l'académie.</div><?php endif; ?>
<div class="cols">
  <div class="c-8">
    <section class="panel">
      <div class="panel__head"><h2>Contenu du module</h2><span class="panel__aside"><span class="small muted"><?= count($lessons) ?> leçon(s)<?php $split = module_hours((int) $m['duration_hours'], $lessons); if ($split['online'] > 0): ?> · <?= e(hours_label($split['online'])) ?> en ligne<?= $split['onsite'] > 0 ? ', ' . e(hours_label($split['onsite'])) . ' en présentiel' : '' ?><?php endif; ?></span><?php if ($lessons): ?><a class="btn btn--small" href="<?= e(url('/espace/modules/' . $m['slug'] . '/recueil')) ?>" target="_blank" rel="noopener" data-no-transition><i class="fa-solid fa-book-open" aria-hidden="true"></i> Recueil imprimable</a><?php endif; ?></span></div>
      <?php if (!$lessons): ?><div class="empty">Les leçons de ce module seront publiées prochainement.</div><?php endif; ?>
      <?php foreach ($groups as $g): if (!$g['lessons']) continue; ?>
        <div class="chap chap--student">
          <?php if ($g['chapter']): ?><h3 class="chap__title"><?= e($g['chapter']['title']) ?></h3><?php if ($g['chapter']['summary']): ?><p class="small muted"><?= e($g['chapter']['summary']) ?></p><?php endif; ?><?php elseif (count($groups) > 1): ?><h3 class="chap__title">Compléments</h3><?php endif; ?>
          <?php foreach ($g['lessons'] as $l): $n++; ?>
          <a class="module-card" href="<?= e(url('/espace/lecons/' . $l['id'])) ?>">
            <span class="module-card__n"><?= $n ?></span>
            <span><h4><?= e($l['title']) ?></h4><span class="small muted"><?= e(LESSON_KINDS[$l['kind']] ?? 'Leçon') ?> · <?= (int) $l['duration_minutes'] ?> min<?= $l['video_url'] ? ' · vidéo' : '' ?><?= $l['file_path'] ? ' · PDF' : '' ?><?= $l['is_restricted'] ? ' · Séance en présentiel' : '' ?></span></span>
            <span><?= $l['completed_at'] ? badge('completed') : '<span class="badge badge--muted">À faire</span>' ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </section>
    <?= App\Core\View::partial('partials/student-resources', ['resources' => $resources]) ?>
  </div>
  <div class="c-4">
    <section class="panel panel--green">
      <div class="panel__head"><h2>Évaluations</h2></div>
      <?php if (!$assessments): ?><p class="small">Aucune évaluation publiée pour ce module.</p><?php endif; ?>
      <?php foreach ($assessments as $a): ?>
        <div class="mod-assess"><p><strong><?= e($a['title']) ?></strong><br><span class="small"><?= e(ASSESSMENT_KINDS[$a['kind']] ?? '') ?></span></p>
        <p class="small">Seuil <?= (int) $a['pass_mark'] ?> % · <?= (int) $a['duration_minutes'] ?> min · <?= (int) $a['used'] ?>/<?= (int) $a['max_attempts'] ?> tentative(s)<?= $a['closes_at'] ? ' · jusqu\'au ' . e(fr_date($a['closes_at'], true)) : '' ?></p>
        <?php if ($a['best'] && ($a['best']['status'] ?? 'graded') === 'pending_review'): ?><p><span class="badge badge--wait">Correction en cours</span></p>
        <?php elseif ($a['best'] && $a['best']['passed']): ?><p><?= badge('approved') ?> Meilleur score : <?= e(number_format((float) $a['best']['percent'], 0)) ?> %</p>
        <?php elseif ($a['opens_at'] && $a['opens_at'] > now()): ?><p class="small">Ouverture le <?= e(fr_date($a['opens_at'], true)) ?>.</p>
        <?php elseif ($a['closes_at'] && $a['closes_at'] < now()): ?><p class="small">Évaluation close.</p>
        <?php elseif ($a['used'] < $a['max_attempts']): ?><a class="btn btn--small" href="<?= e(url('/espace/evaluations/' . $a['id'])) ?>">Commencer l'évaluation</a>
        <?php else: ?><p class="small">Tentatives épuisées : contactez votre formateur.</p><?php endif; ?></div>
      <?php endforeach; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Objectifs</h2></div>
      <ul class="list"><?php foreach (lines($m['objectives']) as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul>
    </section>
  </div>
</div>
