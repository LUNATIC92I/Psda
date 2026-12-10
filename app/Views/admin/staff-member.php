<?php
$new = empty($s['id']);
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k) => e((string) ($o[$k] ?? ($s[$k] ?? '')));
$canManage = App\Core\Auth::can('staff.manage');
$dis = $canManage ? '' : ' disabled';
$linked = (int) ($o['user_id'] ?? ($s['user_id'] ?? 0));
?>
<div class="dhead">
  <div><span class="label">Personnel administratif</span><h1><?= $new ? 'Nouvelle fiche' : e($s['first_name'] . ' ' . $s['last_name']) ?></h1>
    <p><?= $new ? 'Saisissez uniquement des informations réelles, communiquées par la personne concernée. Fiche interne, jamais publiée.' : e($s['position'] . ' · ' . (STAFF_DEPARTMENTS[$s['department']] ?? '')) ?></p></div>
  <div class="dhead__actions"><?php if (!$new): ?><?= demo_badge((int) $s['is_demo']) ?><?= person_badge($s['status']) ?><?php endif; ?><a class="btn btn--small" href="<?= e(url('/admin/personnel')) ?>">Retour</a></div>
</div>
<?php if (!$new && $s['is_demo']): ?><div class="alert alert--test demo-note"><strong>Fiche de démonstration.</strong> Cette personne n'existe pas ; la fiche doit être remplacée ou supprimée depuis l'espace des données de démonstration.</div><?php endif; ?>
<form method="post" action="<?= e(url($new ? '/admin/personnel' : '/admin/personnel/' . $s['id'])) ?>" enctype="multipart/form-data" data-validate>
  <?= csrf_field() ?>
  <div class="cols">
    <div class="c-8">
      <section class="panel">
        <fieldset class="fset"<?= $dis ?>><legend>Identité et poste</legend>
          <div class="form-grid">
            <div class="field"><label for="sm-fn">Prénom</label><input id="sm-fn" name="first_name" value="<?= $v('first_name') ?>" required maxlength="80"><?= field_error('first_name') ?></div>
            <div class="field"><label for="sm-ln">Nom</label><input id="sm-ln" name="last_name" value="<?= $v('last_name') ?>" required maxlength="80"><?= field_error('last_name') ?></div>
            <div class="field"><label for="sm-po">Poste</label><input id="sm-po" name="position" value="<?= $v('position') ?>" required maxlength="160"><?= field_error('position') ?></div>
            <div class="field"><label for="sm-de">Service</label><select id="sm-de" name="department" required><option value="">Choisir</option><?php foreach (STAFF_DEPARTMENTS as $k => $label): ?><option value="<?= e($k) ?>"<?= ($o['department'] ?? $s['department'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><?= field_error('department') ?></div>
            <div class="field"><label for="sm-pe">E-mail professionnel</label><input id="sm-pe" type="email" name="pro_email" value="<?= $v('pro_email') ?>" maxlength="190"><?= field_error('pro_email') ?></div>
            <div class="field"><label for="sm-pp">Téléphone professionnel</label><input id="sm-pp" type="tel" name="pro_phone" value="<?= $v('pro_phone') ?>" maxlength="30"><?= field_error('pro_phone') ?></div>
            <div class="field"><label for="sm-so">Date de prise de fonction</label><input id="sm-so" type="date" name="started_on" value="<?= $v('started_on') ?>"><?= field_error('started_on') ?></div>
            <div class="field span-2"><label for="sm-re">Responsabilités</label><textarea id="sm-re" name="responsibilities" rows="5" maxlength="4000"><?= $v('responsibilities') ?></textarea><?= field_error('responsibilities') ?></div>
          </div>
        </fieldset>
        <fieldset class="fset"<?= $dis ?>><legend>Photo</legend>
          <div class="field"><label for="sm-ph">Photo (JPEG, PNG ou WebP, 3 Mo)</label><input id="sm-ph" type="file" name="photo" accept="image/jpeg,image/png,image/webp"><?= field_error('photo') ?>
            <?php if (!$new && $s['photo_path']): ?><img class="person__preview" src="<?= e(url('/admin/personnel/' . $s['id'] . '/photo')) ?>" alt="Photo actuelle"><label class="check"><input type="checkbox" name="remove_photo" value="1"> <span>Retirer la photo</span></label><?php endif; ?></div>
        </fieldset>
      </section>
    </div>
    <div class="c-4">
      <section class="panel">
        <div class="panel__head"><h2>Statut et accès</h2></div>
        <fieldset class="fset"<?= $dis ?>>
          <div class="field"><label for="sm-st">Statut</label><select id="sm-st" name="status"><?php foreach (PERSON_STATUSES as $k => $label): ?><option value="<?= e($k) ?>"<?= ($o['status'] ?? $s['status'] ?? 'active') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="sm-us">Compte de la plateforme (facultatif)</label><select id="sm-us" name="user_id"><option value="">Aucun compte rattaché</option><?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>"<?= $linked === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['first_name'] . ' ' . $a['last_name'] . ' · ' . $a['role_name']) ?></option><?php endforeach; ?></select>
            <p class="field-hint">Les droits d'accès se règlent dans « Comptes et rôles ». Le statut de la fiche ne modifie pas le compte.</p><?= field_error('user_id') ?></div>
        </fieldset>
        <?php if (!$new && $s['account_email']): ?><p class="small">Compte : <?= e($s['account_email']) ?> · <?= e($s['role_name']) ?></p><?php endif; ?>
        <p class="field-hint">Fiche strictement interne : elle n'apparaît sur aucune page publique.</p>
        <?php if ($canManage): ?><div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit"><?= $new ? 'Créer la fiche' : 'Enregistrer la fiche' ?></button></div><?php endif; ?>
      </section>
    </div>
  </div>
</form>
