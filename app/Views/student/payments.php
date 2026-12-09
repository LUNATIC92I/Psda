<div class="dhead"><div><span class="label">Finances</span><h1>Paiements et factures</h1><p>Total réglé : <?= e(money($paid)) ?></p></div><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/espace/abonnement')) ?>">Échéancier</a></div></div>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Historique des transactions</h2></div>
  <table class="table">
    <thead><tr><th>Date</th><th>Référence</th><th>Objet</th><th>Moyen</th><th class="num">Montant</th><th>Statut</th><th>Reçu</th></tr></thead>
    <tbody>
    <?php foreach ($transactions as $t): ?>
      <tr>
        <td><?= e(fr_date($t['created_at'], true)) ?></td>
        <td><?= e($t['reference']) ?><?= $t['is_test'] ? ' <span class="badge badge--test">Test</span>' : '' ?></td>
        <td><?= e(['initial' => 'Inscription', 'renewal' => 'Prélèvement trimestriel', 'manual' => 'Échéance trimestrielle', 'refund' => 'Remboursement'][$t['type']] ?? $t['type']) ?><?= $t['sequence'] ? ' · trimestre ' . (int) $t['sequence'] : '' ?></td>
        <td><?= e(str_replace('_', ' ', (string) $t['channel'])) ?></td>
        <td class="num"><?= e(money($t['amount'])) ?></td>
        <td><?= badge($t['status']) ?><?php if ($t['status'] === 'failed' && $t['failure_reason']): ?><br><span class="small muted"><?= e($t['failure_reason']) ?></span><?php endif; ?></td>
        <td><?php if ($t['invoice_number']): ?><a href="<?= e(url('/espace/factures/' . $t['invoice_number'])) ?>" data-no-transition target="_blank" rel="noopener"><?= e($t['invoice_number']) ?></a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$transactions): ?><tr><td colspan="7" class="muted">Aucune transaction.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Factures</h2></div>
  <table class="table">
    <thead><tr><th>Numéro</th><th>Date</th><th>Désignation</th><th>Période</th><th class="num">Montant</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($invoices as $i): ?>
      <tr><td><?= e($i['number']) ?></td><td><?= e(fr_date($i['issued_at'])) ?></td><td><?= e($i['description']) ?></td><td><?= $i['period_start'] ? e(fr_date($i['period_start']) . ' au ' . fr_date($i['period_end'])) : '' ?></td><td class="num"><?= e(money($i['amount'])) ?></td><td><?= badge($i['status']) ?></td>
      <td class="num"><a class="btn btn--small" href="<?= e(url('/espace/factures/' . $i['number'])) ?>" data-no-transition target="_blank" rel="noopener"><i class="fa-regular fa-file-pdf"></i> Télécharger</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$invoices): ?><tr><td colspan="7" class="muted">Aucune facture.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
