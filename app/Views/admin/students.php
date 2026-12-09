<div class="dhead">
  <div><span class="label">Scolarité</span><h1>Étudiants</h1><p><?= count($rows) ?> participant(s)</p></div>
  <?php if (App\Core\Auth::can('exports.run')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/export/etudiants?format=xlsx')) ?>" data-no-transition>Exporter</a></div><?php endif; ?>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/etudiants')) ?>">
  <div class="field"><label for="q">Recherche</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, e-mail ou n° étudiant"></div>
  <button class="btn btn--small" type="submit">Rechercher</button>
</form>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>N° étudiant</th><th>Participant</th><th>Formation</th><th>Progression</th><th>Inscription</th><th>Abonnement</th><th>Compte</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><?= e($s['student_number'] ?? '') ?></td>
        <td><strong><?= e($s['last_name'] . ' ' . $s['first_name']) ?></strong><br><span class="small muted"><?= e($s['email']) ?></span></td>
        <td><?= e($s['course'] ?? '') ?></td>
        <td><div class="progress" style="min-width:90px"><span style="width:<?= (int) $s['progress'] ?>%"></span></div><span class="small"><?= (int) $s['progress'] ?> %</span></td>
        <td><?= $s['enr_status'] ? badge($s['enr_status']) : '' ?></td>
        <td><?= $s['sub_status'] ? badge($s['sub_status']) : '' ?></td>
        <td><?= badge($s['status']) ?></td>
        <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/etudiants/' . $s['id'])) ?>">Fiche</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8"><div class="empty">Aucun participant.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
