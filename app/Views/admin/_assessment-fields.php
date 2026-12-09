<div class="form-grid">
  <div class="field span-2"><label for="af-title">Intitulé</label><input id="af-title" name="title" value="<?= e($a['title'] ?? '') ?>" maxlength="190" required><?= field_error('title') ?></div>
  <div class="field span-2"><label for="af-mod">Module</label><select id="af-mod" name="module_id"><?php foreach ($modules as $md): ?><option value="<?= (int) $md['id'] ?>"<?= (int) ($a['module_id'] ?? 0) === (int) $md['id'] ? ' selected' : '' ?>>Module <?= (int) $md['number'] ?> · <?= e($md['title']) ?></option><?php endforeach; ?></select><?= field_error('module_id') ?></div>
  <div class="field"><label for="af-pass">Seuil de réussite (%)</label><input id="af-pass" type="number" min="1" max="100" name="pass_mark" value="<?= (int) ($a['pass_mark'] ?? 70) ?>" required><?= field_error('pass_mark') ?></div>
  <div class="field"><label for="af-dur">Durée (minutes)</label><input id="af-dur" type="number" min="5" max="240" name="duration_minutes" value="<?= (int) ($a['duration_minutes'] ?? 30) ?>" required><?= field_error('duration_minutes') ?></div>
  <div class="field"><label for="af-att">Tentatives autorisées</label><input id="af-att" type="number" min="1" max="10" name="max_attempts" value="<?= (int) ($a['max_attempts'] ?? 3) ?>" required><?= field_error('max_attempts') ?></div>
  <div class="field span-2"><label for="af-ins">Consignes</label><textarea id="af-ins" name="instructions" maxlength="2000"><?= e($a['instructions'] ?? '') ?></textarea></div>
</div>
