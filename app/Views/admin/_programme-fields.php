<?php
/** Formation record fields. Expects $c (current values or []), $staff, $deps, $disabled (bool). */
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k) => e((string) ($o[$k] ?? ($c[$k] ?? '')));
$dis = !empty($disabled) ? ' disabled' : '';
?>
<fieldset class="fset"<?= $dis ?>>
  <legend>Identification</legend>
  <div class="form-grid">
    <div class="field span-2"><label for="pf-title">Nom de la formation</label><input id="pf-title" name="title" value="<?= $v('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
    <?php if (empty($c['id'])): ?><div class="field"><label for="pf-code">Code (facultatif)</label><input id="pf-code" name="code" value="<?= $v('code') ?>" maxlength="16" placeholder="Généré automatiquement"></div><?php endif; ?>
    <div class="field"><label for="pf-dep">Département</label><select id="pf-dep" name="department"><?php foreach ($deps as $k => $label): ?><option value="<?= e($k) ?>"<?= ($o['department'] ?? $c['department'] ?? 'general') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="pf-lead">Responsable pédagogique</label><select id="pf-lead" name="lead_user_id"><option value="">À désigner</option><?php foreach ($staff as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) ($o['lead_user_id'] ?? $c['lead_user_id'] ?? 0) === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?> · <?= e($s['role']) ?></option><?php endforeach; ?></select><?= field_error('lead_user_id') ?></div>
    <div class="field span-2"><label for="pf-sum">Présentation courte</label><textarea id="pf-sum" name="summary" rows="3" maxlength="2000" required><?= $v('summary') ?></textarea><p class="field-hint">Affichée dans le catalogue et l'espace étudiant.</p><?= field_error('summary') ?></div>
  </div>
</fieldset>
<fieldset class="fset"<?= $dis ?>>
  <legend>Calendrier et volume</legend>
  <div class="form-grid">
    <div class="field"><label for="pf-dur">Durée totale (mois)</label><input id="pf-dur" type="number" min="1" max="60" name="duration_months" value="<?= $v('duration_months') ?: 12 ?>" required><?= field_error('duration_months') ?></div>
    <div class="field"><label for="pf-h">Volume horaire total (heures)</label><input id="pf-h" type="number" min="0" max="10000" name="total_hours" value="<?= $v('total_hours') ?>"><?= field_error('total_hours') ?></div>
    <div class="field"><label for="pf-s">Date de début</label><input id="pf-s" type="date" name="starts_on" value="<?= $v('starts_on') ?>"><?= field_error('starts_on') ?></div>
    <div class="field"><label for="pf-e">Date de fin</label><input id="pf-e" type="date" name="ends_on" value="<?= $v('ends_on') ?>"><?= field_error('ends_on') ?></div>
  </div>
</fieldset>
<fieldset class="fset"<?= $dis ?>>
  <legend>Contenu pédagogique</legend>
  <div class="form-grid">
    <div class="field span-2"><label for="pf-desc">Description complète</label><textarea id="pf-desc" name="description" rows="6" maxlength="20000"><?= $v('description') ?></textarea><?= field_error('description') ?></div>
    <div class="field"><label for="pf-obj">Objectifs (un par ligne)</label><textarea id="pf-obj" name="objectives" rows="5" maxlength="5000"><?= $v('objectives') ?></textarea></div>
    <div class="field"><label for="pf-sk">Compétences visées (une par ligne)</label><textarea id="pf-sk" name="skills" rows="5" maxlength="5000"><?= $v('skills') ?></textarea></div>
    <div class="field"><label for="pf-aud">Public cible</label><textarea id="pf-aud" name="target_audience" rows="4" maxlength="2000"><?= $v('target_audience') ?></textarea></div>
    <div class="field"><label for="pf-pre">Prérequis (un par ligne)</label><textarea id="pf-pre" name="prerequisites" rows="4" maxlength="5000"><?= $v('prerequisites') ?></textarea></div>
    <div class="field span-2"><label for="pf-adm">Conditions d'admission</label><textarea id="pf-adm" name="admission_requirements" rows="4" maxlength="5000"><?= $v('admission_requirements') ?></textarea></div>
    <div class="field span-2"><label for="pf-prog">Programme détaillé</label><textarea id="pf-prog" name="programme" rows="8" maxlength="30000"><?= $v('programme') ?></textarea><p class="field-hint">Déroulé par période, unité ou module. Texte simple, un élément par ligne.</p></div>
  </div>
</fieldset>
