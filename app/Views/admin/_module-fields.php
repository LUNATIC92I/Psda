<?php
/** Module record fields. Expects $m, $trainers; optional $units, $coTrainers, $canAssign (default true), $disabled. */
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k) => e((string) ($o[$k] ?? ($m[$k] ?? '')));
$canAssign = $canAssign ?? true;
$units = $units ?? [];
$coTrainers = $coTrainers ?? [];
$deps = ['security' => 'Sécurité présidentielle', 'protocol' => 'Protocole diplomatique', 'joint' => 'Commun aux deux départements', 'general' => 'Transversal'];
?>
<fieldset class="fset"<?= !empty($disabled) ? ' disabled' : '' ?>>
<div class="form-grid">
  <div class="field span-2"><label for="mf-title">Intitulé</label><input id="mf-title" name="title" value="<?= $v('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
  <div class="field"><label for="mf-dep">Département</label><select id="mf-dep" name="department"><?php foreach ($deps as $k => $label): ?><option value="<?= e($k) ?>"<?= ($o['department'] ?? $m['department'] ?? 'general') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <?php if ($units): ?><div class="field"><span class="field-label">Unités d'enseignement</span><ul class="list small"><?php foreach ($units as $u): ?><li><span><?= e($u['course']) ?></span><span><?php if ($u['code'] || $u['title']): ?><strong><?= e((string) $u['code']) ?></strong> <?= e((string) $u['title']) ?><?php else: ?><a href="<?= e(url('/admin/formations/' . $u['course_id'] . '#modules')) ?>">À choisir</a><?php endif; ?></span></li><?php endforeach; ?></ul><p class="field-hint">L'unité se choisit dans la fiche de chaque formation, car un module peut appartenir à plusieurs formations.</p></div><?php endif; ?>
  <?php if ($canAssign): ?>
  <div class="field"><label for="mf-tr">Formateur référent</label><select id="mf-tr" name="trainer_id"><option value="">Non attribué</option><?php foreach ($trainers as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) ($m['trainer_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?><?= !empty($t['is_demo']) ? ' (démo)' : '' ?></option><?php endforeach; ?></select></div>
  <?php if (!empty($m['id']) && $trainers): ?>
  <fieldset class="field span-2 checks"><legend>Formateurs associés au module</legend>
    <?php foreach ($trainers as $t): ?><label class="check"><input type="checkbox" name="co_trainers[]" value="<?= (int) $t['id'] ?>"<?= in_array((int) $t['id'], $coTrainers, true) ? ' checked' : '' ?>> <span><?= e($t['name']) ?> <?= demo_badge((int) ($t['is_demo'] ?? 0)) ?></span></label><?php endforeach; ?>
    <p class="field-hint">Les formateurs associés rédigent les leçons et corrigent les évaluations du module.</p>
  </fieldset>
  <?php endif; ?>
  <?php endif; ?>
  <div class="field"><label for="mf-h">Volume horaire</label><input id="mf-h" type="number" min="1" max="999" name="duration_hours" value="<?= $v('duration_hours') ?>" required><?= field_error('duration_hours') ?></div>
  <div class="field"><label for="mf-w">Durée en semaines</label><input id="mf-w" type="number" min="1" max="104" name="duration_weeks" value="<?= $v('duration_weeks') ?>" required><?= field_error('duration_weeks') ?></div>
  <div class="field span-2"><label for="mf-sum">Présentation</label><textarea id="mf-sum" name="summary" maxlength="2000" required><?= $v('summary') ?></textarea><?= field_error('summary') ?></div>
  <div class="field"><label for="mf-obj">Objectifs (un par ligne)</label><textarea id="mf-obj" name="objectives" maxlength="5000" required><?= $v('objectives') ?></textarea><?= field_error('objectives') ?></div>
  <div class="field"><label for="mf-sk">Compétences visées (une par ligne)</label><textarea id="mf-sk" name="skills" maxlength="5000"><?= $v('skills') ?></textarea></div>
  <div class="field"><label for="mf-pre">Prérequis (un par ligne)</label><textarea id="mf-pre" name="prerequisites" maxlength="5000"><?= $v('prerequisites') ?></textarea></div>
  <div class="field"><label for="mf-mat">Supports (un par ligne)</label><textarea id="mf-mat" name="materials" maxlength="5000"><?= $v('materials') ?></textarea></div>
  <div class="field span-2"><label for="mf-ev">Modalités d'évaluation</label><textarea id="mf-ev" name="evaluation" maxlength="5000"><?= $v('evaluation') ?></textarea></div>
  <div class="field span-2"><label for="mf-rn">Mention de diffusion restreinte</label><input id="mf-rn" name="restricted_note" value="<?= $v('restricted_note') ?>" maxlength="255"><p class="field-hint">Rappel affiché sur les leçons réservées aux participants admis, en environnement pédagogique contrôlé.</p></div>
</div>
</fieldset>
