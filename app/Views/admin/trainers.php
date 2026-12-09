<div class="dhead">
  <div><span class="label">Corps enseignant</span><h1>Formateurs</h1><p>Seuls les formateurs habilités peuvent signer une certification.</p></div>
  <div class="dhead__actions"><button class="btn btn--small btn--solid" type="button" data-modal-open="new-trainer">Nouveau formateur</button></div>
</div>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>N°</th><th>Formateur</th><th>Fonction et spécialité</th><th class="num">Modules</th><th>Habilitation</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t): ?>
      <tr>
        <td><?= e($t['trainer_number']) ?></td>
        <td><strong><?= e($t['first_name'] . ' ' . $t['last_name']) ?></strong><br><span class="small muted"><?= e($t['email']) ?></span></td>
        <td><?= e($t['title']) ?><br><span class="small muted"><?= e($t['specialty']) ?></span></td>
        <td class="num"><?= (int) $t['modules'] ?></td>
        <td><?= $t['can_certify'] ? '<span class="badge badge--ok">Signataire</span>' : '<span class="badge badge--muted">Non</span>' ?></td>
        <td><?= badge($t['status']) ?></td>
        <td class="num"><div class="row-actions">
          <a class="btn btn--small" href="<?= e(url('/admin/formateurs/' . $t['id'] . '/carte')) ?>" target="_blank" rel="noopener" data-no-transition>Carte</a>
          <button class="btn btn--small" type="button" data-modal-open="edit-t-<?= (int) $t['id'] ?>">Modifier</button>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucun formateur enregistré.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php foreach ($rows as $t): ?>
<dialog class="modal" id="edit-t-<?= (int) $t['id'] ?>" aria-labelledby="edit-t-h-<?= (int) $t['id'] ?>">
  <form method="post" action="<?= e(url('/admin/formateurs/' . $t['id'])) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="edit-t-h-<?= (int) $t['id'] ?>"><?= e($t['first_name'] . ' ' . $t['last_name']) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field span-2"><label for="tt-<?= (int) $t['id'] ?>">Fonction</label><input id="tt-<?= (int) $t['id'] ?>" name="title" value="<?= e($t['title']) ?>" maxlength="120" required></div>
      <div class="field span-2"><label for="ts-<?= (int) $t['id'] ?>">Spécialité</label><input id="ts-<?= (int) $t['id'] ?>" name="specialty" value="<?= e($t['specialty']) ?>" maxlength="160" required></div>
      <div class="field"><label for="st-<?= (int) $t['id'] ?>">Statut</label><select id="st-<?= (int) $t['id'] ?>" name="status"><option value="active"<?= $t['status'] === 'active' ? ' selected' : '' ?>>Actif</option><option value="inactive"<?= $t['status'] === 'inactive' ? ' selected' : '' ?>>Inactif</option></select></div>
      <label class="check span-2"><input type="checkbox" name="can_certify" value="1"<?= $t['can_certify'] ? ' checked' : '' ?>> Habilité à signer les certifications</label>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Enregistrer</button></div>
  </form>
</dialog>
<?php endforeach; ?>

<dialog class="modal" id="new-trainer" aria-labelledby="new-trainer-h">
  <form method="post" action="<?= e(url('/admin/formateurs')) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-trainer-h">Nouveau formateur</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field"><label for="nt-fn">Prénom</label><input id="nt-fn" name="first_name" value="<?= old('first_name') ?>" required><?= field_error('first_name') ?></div>
      <div class="field"><label for="nt-ln">Nom</label><input id="nt-ln" name="last_name" value="<?= old('last_name') ?>" required><?= field_error('last_name') ?></div>
      <div class="field span-2"><label for="nt-em">E-mail</label><input id="nt-em" type="email" name="email" value="<?= old('email') ?>" required><?= field_error('email') ?></div>
      <div class="field"><label for="nt-ti">Fonction</label><input id="nt-ti" name="title" value="<?= old('title') ?>" maxlength="120" required><?= field_error('title') ?></div>
      <div class="field"><label for="nt-sp">Spécialité</label><input id="nt-sp" name="specialty" value="<?= old('specialty') ?>" maxlength="160" required><?= field_error('specialty') ?></div>
      <div class="field span-2"><label for="nt-bio">Présentation</label><textarea id="nt-bio" name="bio" maxlength="2000"><?= old('bio') ?></textarea></div>
      <label class="check span-2"><input type="checkbox" name="can_certify" value="1"> Habilité à signer les certifications</label>
      <p class="field-hint span-2">Un mot de passe provisoire est envoyé à l'adresse indiquée.</p>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer le compte</button></div>
  </form>
</dialog>
