<div class="dhead">
  <div><span class="label">Module <?= (int) $a['number'] ?> · <?= e($a['module']) ?></span><h1><?= e($a['title']) ?></h1><p><?= count($questions) ?> question(s) · seuil <?= (int) $a['pass_mark'] ?> % · <?= (int) $a['duration_minutes'] ?> minutes</p></div>
  <div class="dhead__actions"><?= badge($a['status']) ?><a class="btn btn--small" href="<?= e(url('/admin/evaluations')) ?>">Retour</a></div>
</div>
<div class="cols">
  <div class="c-7">
    <section class="panel">
      <div class="panel__head"><h2>Questions</h2></div>
      <?php foreach ($questions as $n => $q): ?>
      <div class="q-card">
        <div class="row-actions" style="justify-content:space-between">
          <strong><?= $n + 1 ?>. <?= e($q['body']) ?></strong>
          <form class="inline-form" method="post" action="<?= e(url('/admin/questions/' . $q['id'] . '/supprimer')) ?>" data-confirm="Supprimer cette question ?"><?= csrf_field() ?><button class="btn btn--small" type="submit">Supprimer</button></form>
        </div>
        <span class="small muted"><?= $q['type'] === 'multiple' ? 'Choix multiples' : 'Choix unique' ?> · <?= (int) $q['points'] ?> point(s)</span>
        <ol type="a"><?php foreach ($q['answers'] as $an): ?><li class="<?= $an['is_correct'] ? 'is-correct' : '' ?>"><?= e($an['body']) ?><?= $an['is_correct'] ? ' <span class="small">(bonne réponse)</span>' : '' ?></li><?php endforeach; ?></ol>
        <?php if ($q['explanation']): ?><p class="small muted"><?= e($q['explanation']) ?></p><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if (!$questions): ?><div class="empty">Aucune question. L'évaluation ne pourra être publiée qu'avec au moins une question.</div><?php endif; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Ajouter une question</h2></div>
      <form method="post" action="<?= e(url('/admin/evaluations/' . $a['id'] . '/questions')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field span-2"><label for="q-body">Énoncé</label><textarea id="q-body" name="body" maxlength="2000" required><?= old('body') ?></textarea><?= field_error('body') ?></div>
          <div class="field"><label for="q-type">Type</label><select id="q-type" name="type"><option value="single">Choix unique</option><option value="multiple">Choix multiples</option></select></div>
          <div class="field"><label for="q-pts">Points</label><input id="q-pts" type="number" min="1" max="10" name="points" value="1"></div>
          <div class="field span-2"><span class="field-label">Propositions (cochez la ou les bonnes réponses)</span>
            <div class="answers-editor">
              <?php for ($i = 0; $i < 5; $i++): ?>
              <div class="ans"><label class="check" aria-label="Proposition <?= $i + 1 ?> correcte"><input type="checkbox" name="correct[]" value="<?= $i ?>"></label><input name="answers[]" maxlength="500" placeholder="Proposition <?= $i + 1 ?><?= $i < 2 ? '' : ' (facultative)' ?>" aria-label="Proposition <?= $i + 1 ?>"<?= $i < 2 ? ' required' : '' ?>></div>
              <?php endfor; ?>
            </div>
            <?= field_error('answers') ?><?= field_error('correct') ?>
          </div>
          <div class="field span-2"><label for="q-exp">Explication affichée après correction</label><textarea id="q-exp" name="explanation" maxlength="2000"></textarea></div>
        </div>
        <div class="row-actions" style="margin-top:18px"><button class="btn btn--small btn--solid" type="submit">Ajouter</button></div>
      </form>
    </section>
  </div>
  <div class="c-5">
    <section class="panel">
      <div class="panel__head"><h2>Paramètres</h2></div>
      <form method="post" action="<?= e(url('/admin/evaluations/' . $a['id'])) ?>">
        <?= csrf_field() ?>
        <?= App\Core\View::partial('admin/_assessment-fields', ['a' => $a, 'modules' => $modules]) ?>
        <div class="field" style="margin-top:20px"><label for="a-status">Statut</label><select id="a-status" name="status"><option value="published"<?= $a['status'] === 'published' ? ' selected' : '' ?>>Publiée</option><option value="draft"<?= $a['status'] === 'draft' ? ' selected' : '' ?>>Brouillon</option></select><?= field_error('status') ?></div>
        <div class="row-actions" style="margin-top:18px"><button class="btn btn--small btn--solid" type="submit">Enregistrer</button></div>
      </form>
    </section>
  </div>
</div>
