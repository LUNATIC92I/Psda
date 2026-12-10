<?php
/** Assessment settings. Expects $a (values or []), $modules; optional $disabled. */
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k, $def = '') => e((string) ($o[$k] ?? ($a[$k] ?? $def)));
$dt = fn (string $k) => e((string) ($o[$k] ?? (!empty($a[$k]) ? str_replace(' ', 'T', substr($a[$k], 0, 16)) : '')));
?>
<fieldset class="fset"<?= !empty($disabled) ? ' disabled' : '' ?>>
<div class="form-grid">
  <div class="field span-2"><label for="af-title">Intitulé</label><input id="af-title" name="title" value="<?= $v('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
  <div class="field"><label for="af-kind">Type</label><select id="af-kind" name="kind"><?php foreach (ASSESSMENT_KINDS as $k => $label): ?><option value="<?= e($k) ?>"<?= ($o['kind'] ?? $a['kind'] ?? 'quiz') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="af-mod">Module</label><select id="af-mod" name="module_id" required><?php foreach ($modules as $md): ?><option value="<?= (int) $md['id'] ?>"<?= (int) ($o['module_id'] ?? $a['module_id'] ?? ($_GET['module'] ?? 0)) === (int) $md['id'] ? ' selected' : '' ?>>Module <?= (int) $md['number'] ?> · <?= e($md['title']) ?></option><?php endforeach; ?></select><?= field_error('module_id') ?></div>
  <div class="field"><label for="af-scale">Barème</label><select id="af-scale" name="grading_scale"><?php foreach ([20, 10, 100] as $sc): ?><option value="<?= $sc ?>"<?= (int) ($o['grading_scale'] ?? $a['grading_scale'] ?? 20) === $sc ? ' selected' : '' ?>>Note sur <?= $sc ?></option><?php endforeach; ?></select><?= field_error('grading_scale') ?></div>
  <div class="field"><label for="af-pass">Seuil de réussite (%)</label><input id="af-pass" type="number" min="1" max="100" name="pass_mark" value="<?= $v('pass_mark', 50) ?>" required><?= field_error('pass_mark') ?></div>
  <div class="field"><label for="af-dur">Durée (minutes)</label><input id="af-dur" type="number" min="5" max="480" name="duration_minutes" value="<?= $v('duration_minutes', 30) ?>" required><?= field_error('duration_minutes') ?></div>
  <div class="field"><label for="af-att">Tentatives autorisées</label><input id="af-att" type="number" min="1" max="10" name="max_attempts" value="<?= $v('max_attempts', 1) ?>" required><?= field_error('max_attempts') ?></div>
  <div class="field"><label for="af-open">Ouverture (facultatif)</label><input id="af-open" type="datetime-local" name="opens_at" value="<?= $dt('opens_at') ?>"><?= field_error('opens_at') ?></div>
  <div class="field"><label for="af-close">Clôture (facultatif)</label><input id="af-close" type="datetime-local" name="closes_at" value="<?= $dt('closes_at') ?>"><?= field_error('closes_at') ?></div>
  <div class="field span-2"><label for="af-ins">Consignes</label><textarea id="af-ins" name="instructions" rows="3" maxlength="5000"><?= $v('instructions') ?></textarea></div>
</div>
</fieldset>
