<?php /** Completeness bars. Expects $comp from App\Services\Completeness::course(). */ ?>
<div class="compl">
  <?php foreach (App\Services\Completeness::LABELS as $k => $label): ?>
    <div class="compl__row"><span class="compl__l"><?= e($label) ?></span><span class="compl__bar" role="progressbar" aria-valuenow="<?= (int) $comp[$k] ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?= e($label) ?>"><span style="width:<?= (int) $comp[$k] ?>%"></span></span><span class="compl__v"><?= (int) $comp[$k] ?> %</span></div>
  <?php endforeach; ?>
  <p class="compl__state"><strong><?= e($comp['state']) ?></strong> · moyenne <?= (int) $comp['average'] ?> % · <?= (int) $comp['module_count'] ?> module(s), <?= (int) $comp['lesson_count'] ?> leçon(s)<?= $comp['incomplete_lessons'] ? ', dont ' . (int) $comp['incomplete_lessons'] . ' sans contenu' : '' ?></p>
</div>
