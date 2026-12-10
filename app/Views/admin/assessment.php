<?php
$types = ['single' => 'Choix unique', 'multiple' => 'Choix multiples', 'open' => 'Réponse rédigée', 'practical' => 'Exercice pratique'];
$total = array_sum(array_column($questions, 'points'));
$manual = count(array_filter($questions, fn ($q) => in_array($q['type'], ['open', 'practical'], true)));
?>
<div class="dhead">
  <div><span class="label">Module <?= (int) $a['number'] ?> · <?= e($a['module']) ?></span><h1><?= e($a['title']) ?></h1>
    <p><?= e(ASSESSMENT_KINDS[$a['kind']] ?? $a['kind']) ?> · <?= count($questions) ?> question(s) · <?= (int) $total ?> point(s) · noté sur <?= (int) $a['grading_scale'] ?> · seuil <?= (int) $a['pass_mark'] ?> % · <?= (int) $a['duration_minutes'] ?> min · <?= (int) $a['max_attempts'] ?> tentative(s)</p></div>
  <div class="dhead__actions"><?= demo_badge((int) $a['is_demo']) ?><?= workflow_badge($a['status']) ?><a class="btn btn--small" href="<?= e(url('/admin/evaluations?module=' . $a['module_id'])) ?>">Retour</a></div>
</div>
<?php if ($manual): ?><div class="note note--warn"><?= $manual ?> question(s) à réponse rédigée : les copies seront placées en correction auprès des formateurs du module avant l'attribution de la note.</div><?php endif; ?>
<div class="cols">
  <div class="c-7">
    <section class="panel" id="questions">
      <div class="panel__head"><h2>Questions</h2><span class="small muted"><?= $submissions ?> copie(s) remise(s)</span></div>
      <?php foreach ($questions as $n => $q): ?>
      <div class="q-card">
        <div class="q-card__head">
          <strong><?= $n + 1 ?>. <?= nl2br(e($q['body'])) ?></strong>
          <?php if ($canEdit && !$submissions): ?><form class="inline-form" method="post" action="<?= e(url('/admin/questions/' . $q['id'] . '/supprimer')) ?>" data-confirm="Supprimer cette question ?"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer la question <?= $n + 1 ?>" title="Supprimer"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form><?php endif; ?>
        </div>
        <span class="small muted"><?= e($types[$q['type']] ?? $q['type']) ?> · <?= (int) $q['points'] ?> point(s)</span>
        <?php if ($q['answers']): ?><ol type="a"><?php foreach ($q['answers'] as $an): ?><li class="<?= $an['is_correct'] ? 'is-correct' : '' ?>"><?= e($an['body']) ?><?= $an['is_correct'] ? ' <span class="small">(bonne réponse)</span>' : '' ?></li><?php endforeach; ?></ol><?php endif; ?>
        <?php if ($q['guidance']): ?><p class="small"><strong>Guide de correction :</strong> <?= nl2br(e($q['guidance'])) ?></p><?php endif; ?>
        <?php if ($q['explanation']): ?><p class="small muted"><strong>Explication :</strong> <?= e($q['explanation']) ?></p><?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if (!$questions): ?><div class="empty">Aucune question. L'évaluation ne pourra être soumise qu'avec au moins une question.</div><?php endif; ?>
    </section>
    <?php if ($canEdit): ?>
    <section class="panel">
      <div class="panel__head"><h2>Ajouter une question</h2></div>
      <form method="post" action="<?= e(url('/admin/evaluations/' . $a['id'] . '/questions')) ?>" data-question-form>
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field"><label for="q-type">Type de question</label><select id="q-type" name="type" data-question-type><?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>"<?= old('type') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="q-pts">Points</label><input id="q-pts" type="number" min="1" max="100" name="points" value="<?= old('points', '1') ?>"><?= field_error('points') ?></div>
          <div class="field span-2"><label for="q-body">Énoncé</label><textarea id="q-body" name="body" rows="4" maxlength="5000" required><?= old('body') ?></textarea><?= field_error('body') ?></div>
          <div class="field span-2" data-for-types="single multiple"><span class="field-label">Propositions (cochez la ou les bonnes réponses)</span>
            <div class="answers-editor">
              <?php for ($i = 0; $i < 5; $i++): ?>
              <div class="ans"><label class="check" aria-label="Proposition <?= $i + 1 ?> correcte"><input type="checkbox" name="correct[]" value="<?= $i ?>"></label><input name="answers[]" maxlength="500" placeholder="Proposition <?= $i + 1 ?><?= $i < 2 ? '' : ' (facultative)' ?>" aria-label="Proposition <?= $i + 1 ?>"<?= $i < 2 ? ' data-required-choice' : '' ?>></div>
              <?php endfor; ?>
            </div>
            <?= field_error('answers') ?><?= field_error('correct') ?>
          </div>
          <div class="field span-2" data-for-types="open practical" hidden><label for="q-guide">Guide de correction (visible des correcteurs uniquement)</label><textarea id="q-guide" name="guidance" rows="3" maxlength="5000"></textarea></div>
          <div class="field span-2"><label for="q-exp">Explication affichée à l'étudiant après correction</label><textarea id="q-exp" name="explanation" rows="2" maxlength="2000"></textarea></div>
        </div>
        <div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Ajouter la question</button></div>
      </form>
    </section>
    <?php endif; ?>
  </div>
  <div class="c-5">
    <section class="panel">
      <div class="panel__head"><h2>Paramètres</h2></div>
      <form method="post" action="<?= e(url('/admin/evaluations/' . $a['id'])) ?>" data-validate>
        <?= csrf_field() ?>
        <?= App\Core\View::partial('admin/_assessment-fields', ['a' => $a, 'modules' => $modules, 'disabled' => !$canEdit]) ?>
        <?php if ($a['status'] === 'published' && $canEdit): ?><p class="field-hint">Évaluation publiée : toute modification de dates, durée, tentatives, seuil ou consignes est notifiée aux étudiants du module.</p><?php endif; ?>
        <?php if ($canEdit): ?><div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Enregistrer</button></div><?php endif; ?>
      </form>
    </section>
    <?= App\Core\View::partial('admin/_workflow', ['entity' => 'assessment', 'row' => $a, 'actions' => $actions, 'history' => $history]) ?>
    <?= App\Core\View::partial('admin/_resources', ['ownerType' => 'assessment', 'ownerId' => (int) $a['id'], 'resources' => $resources, 'canEdit' => $canEdit]) ?>
  </div>
</div>
