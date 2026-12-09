<?php use App\Core\Auth; ?>
<div class="dhead">
  <div><span class="label">Comptabilité</span><h1>Remboursements</h1><p>Exécutez le remboursement dans l'espace marchand du prestataire, puis enregistrez sa référence ici. La plateforme ne déclare jamais un remboursement qu'elle ne peut justifier.</p></div>
</div>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Demandé le</th><th>Participant</th><th>Transaction</th><th class="num">Montant</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(fr_date($r['created_at'], true)) ?><br><span class="small muted"><?= e($r['requester'] ?? 'Système') ?></span></td>
        <td><?= e($r['last_name'] . ' ' . $r['first_name']) ?></td>
        <td><?= e($r['reference']) ?><?= $r['is_test'] ? ' <span class="badge badge--test">Test</span>' : '' ?><br><span class="small muted"><?= e($r['provider']) ?> · <?= e(str_replace('_', ' ', (string) $r['channel'])) ?></span></td>
        <td class="num"><?= e(money($r['amount'])) ?></td>
        <td><?= e($r['reason']) ?></td>
        <td><?= badge($r['status']) ?><?php if ($r['processed_at']): ?><br><span class="small muted"><?= e(fr_date($r['processed_at'])) ?> · <?= e($r['processor'] ?? '') ?><?= $r['provider_reference'] ? ' · ' . e($r['provider_reference']) : '' ?></span><?php endif; ?></td>
        <td class="num"><?php if ($r['status'] === 'requested' && Auth::can('billing.refund')): ?><button class="btn btn--small btn--solid" type="button" data-modal-open="proc-<?= (int) $r['id'] ?>">Traiter</button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucune demande de remboursement.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php if (Auth::can('billing.refund')): foreach ($rows as $r): if ($r['status'] !== 'requested') continue; ?>
<dialog class="modal" id="proc-<?= (int) $r['id'] ?>" aria-labelledby="proc-h-<?= (int) $r['id'] ?>">
  <form method="post" action="<?= e(url('/admin/remboursements/' . $r['id'])) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="proc-h-<?= (int) $r['id'] ?>">Remboursement de <?= e(money($r['amount'])) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field span-2"><label for="pr-<?= (int) $r['id'] ?>">Référence du remboursement chez le prestataire</label><input id="pr-<?= (int) $r['id'] ?>" name="provider_reference" maxlength="120"><p class="field-hint">Obligatoire pour enregistrer un remboursement effectué.</p></div>
    </div>
    <div class="modal__foot"><button class="btn" type="submit" name="decision" value="rejected" formnovalidate>Rejeter la demande</button><button class="btn btn--solid" type="submit" name="decision" value="processed">Remboursement effectué</button></div>
  </form>
</dialog>
<?php endforeach; endif; ?>
