<?php
$cid = (int) $c['id'];
$hasErr = !empty($GLOBALS['_errors']);
?>
<div class="dhead">
  <div><span class="label">Formation · <?= e($c['code']) ?></span><h1><?= e($c['title']) ?></h1><p><?= e($deps[$c['department']] ?? $c['department']) ?> · <?= (int) $c['duration_months'] ?> mois<?= $c['total_hours'] ? ' · ' . (int) $c['total_hours'] . ' heures' : '' ?><?= $c['starts_on'] ? ' · du ' . e(fr_date($c['starts_on'])) . ($c['ends_on'] ? ' au ' . e(fr_date($c['ends_on'])) : '') : '' ?> · responsable : <?= e($c['lead_name'] ?? 'à désigner') ?></p></div>
  <div class="dhead__actions"><?= demo_badge((int) $c['is_demo']) ?><?= workflow_badge($c['status']) ?><a class="btn btn--small" href="<?= e(url('/admin/formations')) ?>">Retour</a></div>
</div>
<?php if ($c['is_demo']): ?><div class="alert alert--test demo-note"><strong>Formation de démonstration.</strong> Elle illustre le fonctionnement de la plateforme et ne constitue pas un programme officiel de l'académie. Le super administrateur peut l'archiver ou la remplacer depuis la gestion des données de démonstration.</div><?php endif; ?>

<div class="cols">
  <div class="c-8">
    <section class="panel" id="fiche">
      <details class="disclosure"<?= $hasErr || $c['status'] === 'draft' ? ' open' : '' ?>>
        <summary class="disclosure__big">Fiche de la formation <span class="small muted">description, objectifs, public, admission, programme</span></summary>
        <form method="post" action="<?= e(url('/admin/formations/' . $cid)) ?>" data-validate>
          <?= csrf_field() ?>
          <?= App\Core\View::partial('admin/_programme-fields', ['c' => $c, 'staff' => $staff, 'deps' => $deps, 'disabled' => !$canEdit]) ?>
          <?php if ($canEdit): ?><div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Enregistrer la fiche</button></div><?php endif; ?>
        </form>
      </details>
    </section>

    <section class="panel table-wrap" id="modules">
      <div class="panel__head"><h2>Modules de la formation</h2><span class="small muted"><?= count($modules) ?> module(s)</span></div>
      <table class="table">
        <thead><tr><th>Ordre</th><th>Module</th><th>UE</th><th>Formateur</th><th class="num">Leçons</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($modules as $i => $m): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><a href="<?= e(url('/admin/modules/' . $m['id'])) ?>"><strong><?= e($m['title']) ?></strong></a> <?= demo_badge((int) $m['is_demo']) ?><br><span class="small muted"><?= $m['is_mandatory'] ? 'Obligatoire' : 'Optionnel' ?> · <?= (int) $m['duration_hours'] ?> h</span></td>
            <td><?php if ($canEdit && $units): ?><form class="inline-form" method="post" action="<?= e(url('/admin/formations/' . $cid . '/modules/' . $m['id'] . '/unite')) ?>" ><?= csrf_field() ?><label class="sr-only" for="unit-<?= (int) $m['id'] ?>">Unité de <?= e($m['title']) ?></label><select id="unit-<?= (int) $m['id'] ?>" name="unit_id" data-autosubmit><option value="">Aucune</option><?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"<?= (int) ($m['course_unit_id'] ?? 0) === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['code'] ?: $u['title']) ?></option><?php endforeach; ?></select><button class="btn btn--small" type="submit">OK</button></form><?php else: ?><?= e($m['unit_code'] ?? '') ?><?php endif; ?></td>
            <td><?= e($m['trainer'] ?? 'Non attribué') ?></td>
            <td class="num"><?= (int) $m['lessons'] ?></td>
            <td><?= workflow_badge($m['status']) ?></td>
            <td class="num"><?php if ($canEdit): ?><div class="row-actions">
              <form class="inline-form" method="post" action="<?= e(url('/admin/formations/' . $cid . '/modules/' . $m['id'] . '/deplacer')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="icon-btn" type="submit" aria-label="Monter <?= e($m['title']) ?>" title="Monter"<?= $i === 0 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button></form>
              <form class="inline-form" method="post" action="<?= e(url('/admin/formations/' . $cid . '/modules/' . $m['id'] . '/deplacer')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="icon-btn" type="submit" aria-label="Descendre <?= e($m['title']) ?>" title="Descendre"<?= $i === count($modules) - 1 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button></form>
              <form class="inline-form" method="post" action="<?= e(url('/admin/formations/' . $cid . '/modules/' . $m['id'] . '/obligatoire')) ?>"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="<?= $m['is_mandatory'] ? 'Rendre optionnel' : 'Rendre obligatoire' ?>" title="<?= $m['is_mandatory'] ? 'Rendre optionnel' : 'Rendre obligatoire' ?>"><i class="fa-solid <?= $m['is_mandatory'] ? 'fa-lock' : 'fa-lock-open' ?>" aria-hidden="true"></i></button></form>
              <form class="inline-form" method="post" action="<?= e(url('/admin/formations/' . $cid . '/modules/' . $m['id'] . '/retirer')) ?>" data-confirm="Retirer « <?= e($m['title']) ?> » de cette formation ? Le module et son contenu sont conservés."><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Retirer <?= e($m['title']) ?>" title="Retirer de la formation"><i class="fa-solid fa-link-slash" aria-hidden="true"></i></button></form>
            </div><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$modules): ?><tr><td colspan="7"><div class="empty">Aucun module rattaché.</div></td></tr><?php endif; ?>
        </tbody>
      </table>
      <?php if ($canEdit && $available): ?>
      <form class="attach-form" method="post" action="<?= e(url('/admin/formations/' . $cid . '/modules')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="att-m">Rattacher un module existant</label><select id="att-m" name="module_id" required><?php foreach ($available as $a): ?><option value="<?= (int) $a['id'] ?>">Module <?= (int) $a['number'] ?> · <?= e($a['title']) ?><?= $a['is_demo'] ? ' (démo)' : '' ?></option><?php endforeach; ?></select></div>
        <label class="check"><input type="checkbox" name="is_mandatory" value="1" checked> Obligatoire</label>
        <button class="btn btn--small" type="submit">Rattacher</button>
      </form>
      <?php endif; ?>
    </section>

    <section class="panel" id="structure">
      <div class="panel__head"><h2>Parcours et unités d'enseignement</h2></div>
      <div class="cols cols--tight">
        <div class="c-6">
          <h3 class="h4">Parcours</h3>
          <ul class="list">
            <?php foreach ($tracks as $t): ?>
              <li><span><strong><?= e($t['title']) ?></strong><?= $t['description'] ? '<br><span class="small muted">' . e($t['description']) . '</span>' : '' ?></span>
                <?php if ($canEdit): ?><form class="inline-form" method="post" action="<?= e(url('/admin/parcours/' . $t['id'] . '/supprimer')) ?>" data-confirm="Supprimer le parcours « <?= e($t['title']) ?> » ?"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer <?= e($t['title']) ?>" title="Supprimer"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form><?php endif; ?></li>
            <?php endforeach; ?>
            <?php if (!$tracks): ?><li class="small muted">Aucun parcours : la formation suit un tronc unique.</li><?php endif; ?>
          </ul>
          <?php if ($canEdit): ?>
          <details class="disclosure"><summary>Ajouter un parcours</summary>
            <form method="post" action="<?= e(url('/admin/formations/' . $cid . '/parcours')) ?>"><?= csrf_field() ?>
              <div class="field"><label for="tr-t">Intitulé</label><input id="tr-t" name="title" maxlength="190" required></div>
              <div class="field"><label for="tr-d">Description</label><textarea id="tr-d" name="description" rows="2" maxlength="2000"></textarea></div>
              <button class="btn btn--small" type="submit">Ajouter</button>
            </form>
          </details>
          <?php endif; ?>
        </div>
        <div class="c-6">
          <h3 class="h4">Unités d'enseignement</h3>
          <ul class="list">
            <?php foreach ($units as $u): ?>
              <li><span><strong><?= e($u['code']) ?></strong> · <?= e($u['title']) ?><br><span class="small muted"><?= $u['hours'] ? (int) $u['hours'] . ' h' : 'volume à préciser' ?><?= $u['track'] ? ' · ' . e($u['track']) : '' ?> · <?= $u['module_numbers'] ? 'module(s) ' . e($u['module_numbers']) . ((int) $u['hours'] && (int) $u['module_hours'] !== (int) $u['hours'] ? ' (' . (int) $u['module_hours'] . ' h)' : '') : 'enseignement transversal, aucun module' ?></span></span>
                <?php if ($canEdit): ?><form class="inline-form" method="post" action="<?= e(url('/admin/ue/' . $u['id'] . '/supprimer')) ?>" data-confirm="Supprimer l'unité « <?= e($u['title']) ?> » ? Les modules rattachés sont conservés."><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer <?= e($u['title']) ?>" title="Supprimer"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form><?php endif; ?></li>
            <?php endforeach; ?>
            <?php if (!$units): ?><li class="small muted">Aucune unité d'enseignement définie.</li><?php endif; ?>
          </ul>
          <?php if ($canEdit): ?>
          <details class="disclosure"><summary>Ajouter une unité</summary>
            <form method="post" action="<?= e(url('/admin/formations/' . $cid . '/ue')) ?>"><?= csrf_field() ?>
              <div class="form-grid">
                <div class="field"><label for="ue-c">Code</label><input id="ue-c" name="code" maxlength="20" required placeholder="UE1"></div>
                <div class="field"><label for="ue-h">Volume (h)</label><input id="ue-h" type="number" min="0" max="2000" name="hours"></div>
                <div class="field span-2"><label for="ue-t">Intitulé</label><input id="ue-t" name="title" maxlength="190" required></div>
                <?php if ($tracks): ?><div class="field span-2"><label for="ue-tr">Parcours</label><select id="ue-tr" name="track_id"><option value="">Tronc commun</option><?php foreach ($tracks as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['title']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
                <div class="field span-2"><label for="ue-d">Description</label><textarea id="ue-d" name="description" rows="2" maxlength="2000"></textarea></div>
              </div>
              <button class="btn btn--small" type="submit">Ajouter</button>
            </form>
          </details>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="panel" id="formateurs">
      <div class="panel__head"><h2>Formateurs associés</h2><span class="small muted"><?= count($assigned) ?> associé(s)</span></div>
      <?php if (!$trainers): ?><p class="small muted">Aucun formateur actif. Ajoutez les formateurs depuis la rubrique Formateurs.</p><?php else: ?>
      <form method="post" action="<?= e(url('/admin/formations/' . $cid . '/formateurs')) ?>"><?= csrf_field() ?>
        <fieldset class="checks"<?= $canEdit ? '' : ' disabled' ?>><legend class="sr-only">Formateurs</legend>
          <?php foreach ($trainers as $t): ?><label class="check"><input type="checkbox" name="trainers[]" value="<?= (int) $t['id'] ?>"<?= in_array((int) $t['id'], $assigned, true) ? ' checked' : '' ?>> <span><?= e($t['name']) ?> <?= demo_badge((int) $t['is_demo']) ?><?= $t['specialty'] ? '<br><span class="small muted">' . e($t['specialty']) . '</span>' : '' ?></span></label><?php endforeach; ?>
        </fieldset>
        <?php if ($canEdit): ?><button class="btn btn--small" type="submit">Enregistrer</button><?php endif; ?>
      </form>
      <?php endif; ?>
    </section>

    <?= App\Core\View::partial('admin/_resources', ['ownerType' => 'course', 'ownerId' => $cid, 'resources' => $resources, 'canEdit' => $canEdit]) ?>
  </div>
  <div class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Complétude</h2></div>
      <?= App\Core\View::partial('admin/_completeness', ['comp' => $completeness]) ?>
      <?php if ($completeness['missing_fields']): ?><p class="small muted">À renseigner : <?= e(implode(', ', $completeness['missing_fields'])) ?>.</p><?php endif; ?>
    </section>
    <?= App\Core\View::partial('admin/_workflow', ['entity' => 'course', 'row' => $c, 'actions' => $actions, 'history' => $history]) ?>
  </div>
</div>
