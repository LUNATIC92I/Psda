<?php $canManage = App\Core\Auth::can('staff.manage'); ?>
<div class="dhead">
  <div><span class="label">Équipe administrative</span><h1>Personnel administratif</h1><p>Registre interne des membres du personnel, par service. Ces fiches ne sont jamais publiées sur le site.</p></div>
  <div class="dhead__actions"><?php if ($canManage): ?><a class="btn btn--small btn--solid" href="<?= e(url('/admin/personnel/nouveau')) ?>">Nouvelle fiche</a><?php endif; ?></div>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/personnel')) ?>">
  <div class="field"><label for="st-dep">Service</label><select id="st-dep" name="service" data-autosubmit><option value="">Tous les services (<?= array_sum($counts) ?>)</option><?php foreach (STAFF_DEPARTMENTS as $k => $label): ?><option value="<?= e($k) ?>"<?= $dept === $k ? ' selected' : '' ?>><?= e($label) ?> (<?= (int) ($counts[$k] ?? 0) ?>)</option><?php endforeach; ?></select></div>
  <div class="field"><label for="st-st">Statut</label><select id="st-st" name="statut" data-autosubmit><option value="">Tous</option><?php foreach (PERSON_STATUSES as $k => $label): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
  <noscript><button class="btn btn--small" type="submit">Filtrer</button></noscript>
</form>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Membre</th><th>Poste</th><th>Service</th><th>Compte</th><th>Prise de fonction</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><div class="person"><?php if ($s['photo_path']): ?><img class="person__img" src="<?= e(url('/admin/personnel/' . $s['id'] . '/photo')) ?>" alt="" loading="lazy"><?php else: ?><span class="avatar" aria-hidden="true"><?= e(mb_substr($s['first_name'], 0, 1) . mb_substr($s['last_name'], 0, 1)) ?></span><?php endif; ?>
          <span><strong><?= e($s['first_name'] . ' ' . $s['last_name']) ?></strong> <?= demo_badge((int) $s['is_demo']) ?></span></div></td>
        <td><?= e($s['position']) ?></td>
        <td><?= e(STAFF_DEPARTMENTS[$s['department']] ?? $s['department']) ?></td>
        <td><?= $s['account_email'] ? e($s['role_name']) : '<span class="small muted">Aucun</span>' ?></td>
        <td><?= $s['started_on'] ? e(fr_date($s['started_on'])) : '<span class="small muted">Non renseignée</span>' ?></td>
        <td><?= person_badge($s['status']) ?></td>
        <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/personnel/' . $s['id'])) ?>">Fiche</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucune fiche<?= $dept || $status ? ' pour ce filtre' : '' ?>. <?= $canManage && !$dept && !$status ? 'Créez la première fiche à partir des informations fournies par chaque membre du personnel.' : '' ?></div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
