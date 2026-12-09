<?php $romans = ['I','II','III','IV','V','VI']; ?>
<div class="dhead"><div><span class="label">Formation</span><h1>Mes formations</h1></div></div>
<?php if (!$enrollments): ?><p class="empty">Aucune inscription.</p><?php endif; ?>
<?php foreach ($enrollments as $e): $open = in_array($e['status'], ['active', 'completed'], true); ?>
<section class="panel">
  <div class="panel__head"><h2><?= e($e['title']) ?></h2><span><?= badge($e['status']) ?></span></div>
  <div class="progress progress--lg"><span data-progress-bar="<?= (int) $e['stats']['percent'] ?>"></span></div>
  <p class="small muted" style="margin-top:8px"><?= (int) $e['stats']['percent'] ?> % · <?= (int) $e['stats']['lessons_done'] ?>/<?= (int) $e['stats']['lessons'] ?> chapitres · <?= (int) $e['stats']['assessments_passed'] ?>/<?= (int) $e['stats']['assessments'] ?> évaluations</p>
  <?php if (!$open): ?><div class="alert" style="margin-top:16px">Les contenus s'ouvriront lorsque votre dossier sera admis et votre échéance réglée.</div><?php endif; ?>
  <?php foreach ($e['modules'] as $m): ?>
  <?php if ($open): ?><a class="module-card" href="<?= e(url('/espace/modules/' . $m['slug'])) ?>"><?php else: ?><div class="module-card" aria-disabled="true"><?php endif; ?>
    <span class="module-card__n"><?= e($romans[$m['number'] - 1]) ?></span>
    <span><h3><?= e($m['title']) ?></h3><span class="progress"><span data-progress-bar="<?= (int) $m['progress'] ?>"></span></span></span>
    <span class="small muted"><?= (int) $m['progress'] ?> % · <?= (int) $m['lessons'] ?> chapitres<?= $m['is_mandatory'] ? '' : ' · optionnel' ?></span>
  <?= $open ? '</a>' : '</div>' ?>
  <?php endforeach; ?>
</section>
<?php endforeach; ?>
