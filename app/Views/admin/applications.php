<?php $tabs = ['' => 'Toutes', 'under_review' => 'À examiner', 'payment_pending' => 'Paiement en attente', 'approved' => 'Admises', 'rejected' => 'Non retenues']; ?>
<div class="dhead">
  <div><span class="label">Admissions</span><h1>Candidatures</h1><p>Le dossier passe en examen dès que le premier règlement est confirmé.</p></div>
  <?php if (App\Core\Auth::can('exports.run')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/export/candidatures?format=xlsx')) ?>" data-no-transition>Exporter</a></div><?php endif; ?>
</div>
<nav class="tabs" aria-label="Filtrer par statut">
  <?php foreach ($tabs as $k => $lbl): $n = $k === '' ? array_sum($counts) : (int) ($counts[$k] ?? 0); ?>
  <a href="<?= e(url('/admin/candidatures' . ($k ? '?statut=' . $k : ''))) ?>" class="<?= $status === $k ? 'is-active' : '' ?>"><?= e($lbl) ?><em><?= $n ?></em></a>
  <?php endforeach; ?>
</nav>
<form class="filters" method="get" action="<?= e(url('/admin/candidatures')) ?>">
  <?php if ($status): ?><input type="hidden" name="statut" value="<?= e($status) ?>"><?php endif; ?>
  <div class="field"><label for="q">Recherche</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, e-mail ou numéro"></div>
  <button class="btn btn--small" type="submit">Rechercher</button>
</form>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Numéro</th><th>Candidat</th><th>Formation</th><th>Pays</th><th>Expérience</th><th>Reçue le</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td><?= e($a['number']) ?></td>
        <td><strong><?= e($a['last_name'] . ' ' . $a['first_name']) ?></strong><br><span class="small muted"><?= e($a['email']) ?></span></td>
        <td><?= e($a['course_title']) ?></td>
        <td><?= e($a['country_of_residence']) ?></td>
        <td><?= (int) $a['experience_years'] ?> an(s)</td>
        <td><?= e(fr_date($a['created_at'])) ?></td>
        <td><?= badge($a['status']) ?></td>
        <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/candidatures/' . $a['id'])) ?>">Ouvrir</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8"><div class="empty">Aucune candidature pour ce filtre.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
