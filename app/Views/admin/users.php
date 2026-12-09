<?php use App\Core\Auth; $isSuper = Auth::user()['role_slug'] === 'super_admin'; $groups = []; foreach ($perms as $p) { $groups[$p['grp']][] = $p; } ?>
<div class="dhead">
  <div><span class="label">Gouvernance</span><h1>Personnel et rôles</h1><p>Contrôle d'accès par rôle. Le super administrateur dispose de tous les droits.</p></div>
  <div class="dhead__actions"><button class="btn btn--small btn--solid" type="button" data-modal-open="new-user">Nouveau compte</button></div>
</div>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Comptes du personnel</h2><span class="small muted">Les formateurs se créent depuis la rubrique Formateurs</span></div>
  <table class="table">
    <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Dernière connexion</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($staff as $s): ?><tr><td><strong><?= e($s['last_name'] . ' ' . $s['first_name']) ?></strong></td><td><?= e($s['email']) ?></td><td><?= e($s['role']) ?></td><td><?= $s['last_login_at'] ? e(fr_date($s['last_login_at'], true)) : 'Jamais' ?></td><td><?= badge($s['status']) ?></td></tr><?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php if (Auth::can('roles.manage')): ?>
<section class="panel">
  <div class="panel__head"><h2>Matrice des droits</h2></div>
  <form method="post" action="<?= e(url('/admin/roles')) ?>" data-confirm="Enregistrer la nouvelle matrice des droits ? Elle s'applique immédiatement.">
    <?= csrf_field() ?>
    <div class="table-wrap">
    <table class="table perm-matrix">
      <thead><tr><th>Permission</th><?php foreach ($roles as $r): ?><th><?= e($r['name']) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($groups as $grp => $list): ?>
        <tr><td colspan="<?= count($roles) + 1 ?>" class="small muted" style="padding-top:22px;text-transform:uppercase;letter-spacing:.16em"><?= e($grp) ?></td></tr>
        <?php foreach ($list as $p): ?>
        <tr><td><?= e($p['name']) ?><br><span class="code"><?= e($p['slug']) ?></span></td>
          <?php foreach ($roles as $r): $on = !empty($matrix[$r['id']][$p['id']]); ?>
          <td><?php if ($r['slug'] === 'super_admin'): ?><span class="small" title="Tous droits">Tous</span><?php elseif ($r['slug'] === 'student'): ?><span class="small muted">·</span><?php else: ?><label class="check" style="justify-content:center"><input type="checkbox" name="perm[<?= (int) $r['id'] ?>][<?= (int) $p['id'] ?>]" value="1"<?= $on ? ' checked' : '' ?> aria-label="<?= e($r['name'] . ' : ' . $p['name']) ?>"></label><?php endif; ?></td>
          <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="row-actions" style="margin-top:18px"><button class="btn btn--small btn--solid" type="submit">Enregistrer la matrice</button></div>
  </form>
</section>
<?php endif; ?>
<dialog class="modal" id="new-user" aria-labelledby="new-user-h">
  <form method="post" action="<?= e(url('/admin/utilisateurs')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-user-h">Nouveau compte du personnel</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field"><label for="u-fn">Prénom</label><input id="u-fn" name="first_name" value="<?= old('first_name') ?>" required><?= field_error('first_name') ?></div>
      <div class="field"><label for="u-ln">Nom</label><input id="u-ln" name="last_name" value="<?= old('last_name') ?>" required><?= field_error('last_name') ?></div>
      <div class="field span-2"><label for="u-em">E-mail</label><input id="u-em" type="email" name="email" value="<?= old('email') ?>" required><?= field_error('email') ?></div>
      <div class="field span-2"><label for="u-role">Rôle</label><select id="u-role" name="role_id"><?php foreach ($roles as $r): if (in_array($r['slug'], ['student', 'trainer'], true) || ($r['slug'] === 'super_admin' && !$isSuper)) continue; ?><option value="<?= (int) $r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select><?= field_error('role_id') ?></div>
      <p class="field-hint span-2">Un mot de passe provisoire est envoyé par e-mail. L'opération est journalisée.</p>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer</button></div>
  </form>
</dialog>
