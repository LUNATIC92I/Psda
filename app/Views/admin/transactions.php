<?php use App\Core\Auth; $types = ['initial' => 'Inscription', 'renewal' => 'Prélèvement', 'manual' => 'Échéance', 'refund' => 'Remboursement']; ?>
<div class="dhead">
  <div><span class="label">Facturation</span><h1>Transactions</h1><p>Un paiement n'est réputé réussi qu'après vérification serveur auprès du prestataire.</p></div>
  <?php if (Auth::can('exports.run')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/export/transactions?format=csv' . ($includeTest ? '&tests=1' : ''))) ?>" data-no-transition>CSV</a><a class="btn btn--small" href="<?= e(url('/admin/export/transactions?format=xlsx' . ($includeTest ? '&tests=1' : ''))) ?>" data-no-transition>Excel</a></div><?php endif; ?>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/transactions')) ?>">
  <div class="field"><label for="q">Recherche</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Référence, nom ou e-mail"></div>
  <div class="field"><label for="st">Statut</label><select id="st" name="statut"><option value="">Tous</option><?php foreach (['succeeded', 'pending', 'initiated', 'failed', 'cancelled', 'refunded'] as $s): ?><option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select></div>
  <?php if ($testCount): ?><label class="check"><input type="checkbox" name="tests" value="1"<?= $includeTest ? ' checked' : '' ?>> Afficher les <?= $testCount ?> transaction(s) de test</label><?php endif; ?>
  <button class="btn btn--small" type="submit">Filtrer</button>
</form>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Date</th><th>Référence</th><th>Participant</th><th>Nature</th><th>Prestataire</th><th class="num">Montant</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $t): ?>
      <tr>
        <td><?= e(fr_date($t['created_at'], true)) ?></td>
        <td><?= e($t['reference']) ?><?= $t['is_test'] ? ' <span class="badge badge--test">Test</span>' : '' ?><?= $t['provider_transaction_id'] ? '<br><span class="code">' . e($t['provider_transaction_id']) . '</span>' : '' ?></td>
        <td><?= e($t['last_name'] . ' ' . $t['first_name']) ?></td>
        <td><?= e($types[$t['type']] ?? $t['type']) ?></td>
        <td><?= e($t['provider']) ?><br><span class="small muted"><?= e(str_replace('_', ' ', (string) $t['channel'])) ?></span></td>
        <td class="num"><?= e(money($t['amount'])) ?></td>
        <td><?= badge($t['status']) ?><?= $t['failure_reason'] ? '<br><span class="small muted">' . e($t['failure_reason']) . '</span>' : '' ?><?= $t['refund_count'] ? '<br><span class="small muted">' . (int) $t['refund_count'] . ' remboursement(s)</span>' : '' ?></td>
        <td class="num"><?php if (Auth::can('billing.manage')): ?><div class="row-actions">
          <?php if (in_array($t['status'], ['initiated', 'pending'], true)): ?><form class="inline-form" method="post" action="<?= e(url('/admin/transactions/' . $t['id'] . '/verifier')) ?>"><?= csrf_field() ?><button class="btn btn--small" type="submit">Vérifier</button></form><?php endif; ?>
          <?php if ($t['status'] === 'succeeded'): ?><button class="btn btn--small" type="button" data-modal-open="refund-<?= (int) $t['id'] ?>">Rembourser</button><?php endif; ?>
        </div><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8"><div class="empty">Aucune transaction.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php if (Auth::can('billing.manage')): foreach ($rows as $t): if ($t['status'] !== 'succeeded') continue; ?>
<dialog class="modal" id="refund-<?= (int) $t['id'] ?>" aria-labelledby="refund-h-<?= (int) $t['id'] ?>">
  <form method="post" action="<?= e(url('/admin/transactions/' . $t['id'] . '/rembourser')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="refund-h-<?= (int) $t['id'] ?>">Demande de remboursement</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <p class="span-2">Transaction <?= e($t['reference']) ?> · <?= e(money($t['amount'])) ?>. La demande sera exécutée par la comptabilité depuis l'espace du prestataire, puis enregistrée ici avec sa référence.</p>
      <div class="field"><label for="ra-<?= (int) $t['id'] ?>">Montant (FCFA)</label><input id="ra-<?= (int) $t['id'] ?>" type="number" name="amount" min="1" max="<?= (int) $t['amount'] ?>" value="<?= (int) $t['amount'] ?>" required></div>
      <div class="field span-2"><label for="rr-<?= (int) $t['id'] ?>">Motif</label><input id="rr-<?= (int) $t['id'] ?>" name="reason" minlength="5" maxlength="255" required></div>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Enregistrer la demande</button></div>
  </form>
</dialog>
<?php endforeach; endif; ?>
