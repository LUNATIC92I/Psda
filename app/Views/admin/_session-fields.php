<?php
/** Session fields. Expects $s (values or []), $courses, $modules, $trainers, $p (id prefix). */
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k, string $def = '') => e((string) ($o[$k] ?? ($s[$k] ?? $def)));
$date = $o['date'] ?? (isset($s['starts_at']) ? substr($s['starts_at'], 0, 10) : '');
$start = $o['start'] ?? (isset($s['starts_at']) ? substr($s['starts_at'], 11, 5) : '09:00');
$end = $o['end'] ?? (isset($s['ends_at']) ? substr($s['ends_at'], 11, 5) : '12:00');
?>
<div class="form-grid">
  <div class="field span-2"><label for="<?= $p ?>-title">Intitulé</label><input id="<?= $p ?>-title" name="title" value="<?= $v('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
  <div class="field"><label for="<?= $p ?>-course">Formation</label><select id="<?= $p ?>-course" name="course_id" required><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) ($o['course_id'] ?? $s['course_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?><?= $c['is_demo'] ? ' (démo)' : '' ?></option><?php endforeach; ?></select><?= field_error('course_id') ?></div>
  <div class="field"><label for="<?= $p ?>-kind">Type de séance</label><select id="<?= $p ?>-kind" name="kind"><?php foreach (SESSION_KINDS as $k => $lbl): ?><option value="<?= e($k) ?>"<?= ($o['kind'] ?? $s['kind'] ?? 'in_person') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="<?= $p ?>-mod">Module</label><select id="<?= $p ?>-mod" name="module_id"><option value="">Aucun</option><?php foreach ($modules as $md): ?><option value="<?= (int) $md['id'] ?>"<?= (int) ($o['module_id'] ?? $s['module_id'] ?? 0) === (int) $md['id'] ? ' selected' : '' ?>>Module <?= (int) $md['number'] ?> · <?= e($md['title']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="<?= $p ?>-tr">Formateur</label><select id="<?= $p ?>-tr" name="trainer_id"><option value="">Non attribué</option><?php foreach ($trainers as $t): ?><option value="<?= (int) $t['id'] ?>"<?= (int) ($o['trainer_id'] ?? $s['trainer_id'] ?? 0) === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?><?= $t['is_demo'] ? ' (démo)' : '' ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="<?= $p ?>-date">Date</label><input id="<?= $p ?>-date" type="date" name="date" value="<?= e($date) ?>" required><?= field_error('date') ?></div>
  <div class="field field--pair"><div><label for="<?= $p ?>-start">Début</label><input id="<?= $p ?>-start" type="time" name="start" value="<?= e($start) ?>" required><?= field_error('start') ?></div><div><label for="<?= $p ?>-end">Fin</label><input id="<?= $p ?>-end" type="time" name="end" value="<?= e($end) ?>" required><?= field_error('end') ?></div></div>
  <div class="field"><label for="<?= $p ?>-loc">Lieu</label><input id="<?= $p ?>-loc" name="location" value="<?= $v('location') ?>" maxlength="190" placeholder="Salle, site"><?= field_error('location') ?></div>
  <div class="field"><label for="<?= $p ?>-video">Lien visioconférence (https)</label><input id="<?= $p ?>-video" type="url" name="video_url" value="<?= $v('video_url') ?>" placeholder="https://"><?= field_error('video_url') ?></div>
  <div class="field span-2"><label for="<?= $p ?>-ins">Consignes aux participants</label><textarea id="<?= $p ?>-ins" name="instructions" rows="3" maxlength="5000"><?= $v('instructions') ?></textarea></div>
</div>
