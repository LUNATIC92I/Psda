<div class="dhead">
  <div><span class="label">Corps enseignant</span><h1>Formateurs</h1><p>Fiches saisies par l'académie à partir des pièces fournies par chaque formateur. Un profil public n'est affiché qu'avec l'accord du formateur ; les profils de démonstration ne sont jamais publiés.</p></div>
  <div class="dhead__actions"><a class="btn btn--small btn--solid" href="<?= e(url('/admin/formateurs/nouveau')) ?>">Nouveau formateur</a></div>
</div>
<nav class="tabs" aria-label="Filtrer par statut">
  <a href="<?= e(url('/admin/formateurs')) ?>" class="<?= $status === '' ? 'is-active' : '' ?>">Tous<em><?= array_sum($counts) ?></em></a>
  <?php foreach (PERSON_STATUSES as $k => $label): ?><a href="<?= e(url('/admin/formateurs?statut=' . $k)) ?>" class="<?= $status === $k ? 'is-active' : '' ?>"><?= e($label) ?><em><?= (int) ($counts[$k] ?? 0) ?></em></a><?php endforeach; ?>
</nav>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Formateur</th><th>Fonction et spécialité</th><th class="num">Formations</th><th class="num">Modules</th><th>Habilitation</th><th>Profil public</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t): ?>
      <tr>
        <td><div class="person"><?php if ($t['photo_path']): ?><img class="person__img" src="<?= e(url('/admin/formateurs/' . $t['id'] . '/photo')) ?>" alt="" loading="lazy"><?php else: ?><span class="avatar" aria-hidden="true"><?= e(mb_substr($t['first_name'], 0, 1) . mb_substr($t['last_name'], 0, 1)) ?></span><?php endif; ?>
          <span><strong><?= e($t['first_name'] . ' ' . $t['last_name']) ?></strong> <?= demo_badge((int) $t['is_demo']) ?><br><span class="small muted"><?= e($t['trainer_number']) ?></span></span></div></td>
        <td><?= e($t['title']) ?><br><span class="small muted"><?= e($t['specialty']) ?></span></td>
        <td class="num"><?= (int) $t['courses'] ?></td>
        <td class="num"><?= (int) $t['modules'] ?></td>
        <td><?= $t['can_certify'] ? '<span class="badge badge--ok">Signataire</span>' : '<span class="badge badge--muted">Non</span>' ?></td>
        <td><?= $t['is_public'] ? '<span class="badge badge--ok">Publié</span>' : '<span class="small muted">Non publié</span>' ?></td>
        <td><?= person_badge($t['status']) ?></td>
        <td class="num"><div class="row-actions">
          <a class="btn btn--small" href="<?= e(url('/admin/formateurs/' . $t['id'] . '/carte')) ?>" target="_blank" rel="noopener" data-no-transition>Carte</a>
          <a class="btn btn--small" href="<?= e(url('/admin/formateurs/' . $t['id'])) ?>">Fiche</a>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8"><div class="empty">Aucun formateur<?= $status ? ' dans ce statut' : ' enregistré' ?>.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
