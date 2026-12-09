<form method="post" action="<?= e(url('/espace/evaluations/' . $a['id'])) ?>" data-confirm="Valider vos réponses ? Cette tentative sera comptabilisée.">
  <?= csrf_field() ?>
  <div class="dhead">
    <div><span class="label"><?= e($a['module_title']) ?></span><h1><?= e($a['title']) ?></h1><p>Tentative <?= (int) $used + 1 ?> sur <?= (int) $a['max_attempts'] ?> · Seuil <?= (int) $a['pass_mark'] ?> %</p></div>
    <div style="text-align:right"><span class="small muted">Temps restant</span><br><span class="timer" data-timer="<?= (int) $a['duration_minutes'] * 60 ?>" aria-live="off"><?= (int) $a['duration_minutes'] ?>:00</span></div>
  </div>
  <section class="panel">
    <?php if ($a['instructions']): ?><p class="muted"><?= e($a['instructions']) ?></p><?php endif; ?>
    <?php foreach ($questions as $i => $q): ?>
    <fieldset class="question" style="border:0;margin:0">
      <legend><span class="label" style="display:block;margin-bottom:6px">Question <?= $i + 1 ?><?= $q['type'] === 'multiple' ? ' · plusieurs réponses' : '' ?></span><?= e($q['body']) ?></legend>
      <?php foreach ($q['answers'] as $ans): ?>
      <label class="check"><input type="<?= $q['type'] === 'multiple' ? 'checkbox' : 'radio' ?>" name="q[<?= (int) $q['id'] ?>]<?= $q['type'] === 'multiple' ? '[]' : '' ?>" value="<?= (int) $ans['id'] ?>"><span><?= e($ans['body']) ?></span></label>
      <?php endforeach; ?>
    </fieldset>
    <?php endforeach; ?>
    <div class="form-nav"><a class="btn" href="<?= e(url('/espace/evaluations')) ?>">Quitter sans valider</a><button class="btn btn--solid" type="submit">Valider mes réponses</button></div>
  </section>
</form>
