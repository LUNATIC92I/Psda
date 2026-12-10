<form method="post" action="<?= e(url('/espace/evaluations/' . $a['id'])) ?>" data-confirm="Valider vos réponses ? Cette tentative sera comptabilisée.">
  <?= csrf_field() ?>
  <div class="dhead">
    <div><span class="label"><?= e($a['module_title']) ?></span><h1><?= e($a['title']) ?></h1><p>Tentative <?= (int) $used + 1 ?> sur <?= (int) $a['max_attempts'] ?> · seuil <?= (int) $a['pass_mark'] ?> % · noté sur <?= (int) $a['grading_scale'] ?><?= $a['closes_at'] ? ' · clôture le ' . e(fr_date($a['closes_at'], true)) : '' ?></p></div>
    <div style="text-align:right"><span class="small muted">Temps restant</span><br><span class="timer" data-timer="<?= (int) $a['duration_minutes'] * 60 ?>" aria-live="off"><?= (int) $a['duration_minutes'] ?>:00</span></div>
  </div>
  <section class="panel">
    <?php if ($a['instructions']): ?><p class="muted"><?= nl2br(e($a['instructions'])) ?></p><?php endif; ?>
    <?php foreach ($questions as $i => $q): ?>
    <fieldset class="question">
      <legend><span class="label label--block">Question <?= $i + 1 ?> · <?= (int) $q['points'] ?> pt<?= $q['type'] === 'multiple' ? ' · plusieurs réponses' : ($q['type'] === 'open' ? ' · réponse rédigée' : ($q['type'] === 'practical' ? ' · exercice pratique' : '')) ?></span><?= nl2br(e($q['body'])) ?></legend>
      <?php if (in_array($q['type'], ['open', 'practical'], true)): ?>
        <label class="sr-only" for="ans-<?= (int) $q['id'] ?>">Votre réponse</label>
        <textarea id="ans-<?= (int) $q['id'] ?>" name="q[<?= (int) $q['id'] ?>]" rows="7" maxlength="20000" placeholder="Rédigez votre réponse"></textarea>
      <?php else: foreach ($q['answers'] as $ans): ?>
      <label class="check"><input type="<?= $q['type'] === 'multiple' ? 'checkbox' : 'radio' ?>" name="q[<?= (int) $q['id'] ?>]<?= $q['type'] === 'multiple' ? '[]' : '' ?>" value="<?= (int) $ans['id'] ?>"><span><?= e($ans['body']) ?></span></label>
      <?php endforeach; endif; ?>
    </fieldset>
    <?php endforeach; ?>
    <div class="form-nav"><a class="btn" href="<?= e(url('/espace/evaluations')) ?>">Quitter sans valider</a><button class="btn btn--solid" type="submit">Valider mes réponses</button></div>
  </section>
</form>
