<?php $v = fn (string $k) => e($GLOBALS['_old'][$k] ?? ($m[$k] ?? '')); ?>
<div class="form-grid">
  <div class="field span-2"><label for="mf-title">Intitulé</label><input id="mf-title" name="title" value="<?= $v('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
  <div class="field"><label for="mf-dep">Département</label><select id="mf-dep" name="department"><option value="security"<?= ($m['department'] ?? '') === 'security' ? ' selected' : '' ?>>Sécurité présidentielle</option><option value="protocol"<?= ($m['department'] ?? '') === 'protocol' ? ' selected' : '' ?>>Protocole diplomatique</option></select></div>
  <div class="field"><label for="mf-tr">Formateur référent</label><select id="mf-tr" name="trainer_id"><option value="">Non attribué</option><?php foreach ($trainers as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) ($m['trainer_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="mf-h">Volume horaire</label><input id="mf-h" type="number" min="1" max="999" name="duration_hours" value="<?= $v('duration_hours') ?>" required><?= field_error('duration_hours') ?></div>
  <div class="field"><label for="mf-w">Durée en semaines</label><input id="mf-w" type="number" min="1" max="52" name="duration_weeks" value="<?= $v('duration_weeks') ?>" required><?= field_error('duration_weeks') ?></div>
  <div class="field span-2"><label for="mf-sum">Présentation</label><textarea id="mf-sum" name="summary" maxlength="2000" required><?= $v('summary') ?></textarea><?= field_error('summary') ?></div>
  <div class="field"><label for="mf-obj">Objectifs (un par ligne)</label><textarea id="mf-obj" name="objectives" required><?= $v('objectives') ?></textarea><?= field_error('objectives') ?></div>
  <div class="field"><label for="mf-sk">Compétences visées (une par ligne)</label><textarea id="mf-sk" name="skills" required><?= $v('skills') ?></textarea><?= field_error('skills') ?></div>
  <div class="field"><label for="mf-pre">Prérequis (un par ligne)</label><textarea id="mf-pre" name="prerequisites" required><?= $v('prerequisites') ?></textarea><?= field_error('prerequisites') ?></div>
  <div class="field"><label for="mf-mat">Supports (un par ligne)</label><textarea id="mf-mat" name="materials" required><?= $v('materials') ?></textarea><?= field_error('materials') ?></div>
  <div class="field span-2"><label for="mf-ev">Modalités d'évaluation</label><textarea id="mf-ev" name="evaluation" required><?= $v('evaluation') ?></textarea><?= field_error('evaluation') ?></div>
  <div class="field span-2"><label for="mf-rn">Mention de diffusion restreinte</label><input id="mf-rn" name="restricted_note" value="<?= $v('restricted_note') ?>" maxlength="255"><p class="field-hint">Rappel affiché sur les chapitres réservés aux participants admis, en environnement pédagogique contrôlé.</p></div>
</div>
