<div class="dhead"><div><span class="label">Abonnement trimestriel</span><h1>Gestion de l'abonnement</h1><?php if ($sub): ?><p><?= e($sub['course_title']) ?> · Réf. <?= e($sub['reference']) ?></p><?php endif; ?></div></div>
<?php if (!$sub): ?><p class="empty">Aucun abonnement.</p><?php return; endif; ?>
<?php if ($testMode): ?><div class="alert alert--test"><strong>Environnement de démonstration.</strong> Les paiements passent par le prestataire de test : aucune somme réelle n'est débitée.</div><?php endif; ?>
<div class="kpis">
  <div class="kpi"><span class="kpi__v" style="font-size:1.4rem"><?= badge($sub['status']) ?></span><span class="kpi__l">Statut</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= e(money($sub['amount'])) ?></span><span class="kpi__l">Par trimestre</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= $sub['current_period_end'] ? e(fr_date($sub['current_period_end'])) : '·' ?></span><span class="kpi__l">Fin de la période réglée</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= $sub['cancel_at_period_end'] ? 'Résilié' : ($sub['renewal_mode'] === 'automatic' ? 'Automatique' : 'Manuel') ?></span><span class="kpi__l">Renouvellement</span></div>
</div>
<div class="cols">
  <section class="panel c-8 table-wrap">
    <div class="panel__head"><h2>Échéancier</h2><span class="small muted"><?= (int) $total ?> trimestres au total</span></div>
    <table class="table">
      <thead><tr><th>Trimestre</th><th>Échéance</th><th>Période</th><th class="num">Montant</th><th>Statut</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($installments as $i): $payable = in_array($i['status'], ['pending', 'failed'], true) || ($i['status'] === 'scheduled' && !$sub['cancel_at_period_end']); ?>
        <tr<?= in_array($i['status'], ['pending', 'failed'], true) ? ' class="is-current"' : '' ?>>
          <td><?= (int) $i['sequence'] ?></td><td><?= e(fr_date($i['due_date'])) ?></td><td><?= e(fr_date($i['period_start'])) ?> au <?= e(fr_date($i['period_end'])) ?></td><td class="num"><?= e(money($i['amount'])) ?></td>
          <td><?= badge($i['status']) ?><?php if ($i['status'] === 'failed' && $i['next_retry_at']): ?><br><span class="small muted">Nouvelle tentative le <?= e(fr_date($i['next_retry_at'])) ?></span><?php endif; ?></td>
          <td class="num"><?php if ($payable && $i['status'] !== 'paid'): ?><button class="btn btn--small btn--solid" type="button" data-modal-open="pay-<?= (int) $i['id'] ?>">Régler</button><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php for ($k = count($installments) + 1; $k <= $total && !$sub['cancel_at_period_end']; $k++): ?>
        <tr><td><?= $k ?></td><td colspan="2" class="muted">Programmée après le règlement du trimestre précédent</td><td class="num"><?= e(money($sub['amount'])) ?></td><td><span class="badge badge--muted">À venir</span></td><td></td></tr>
      <?php endfor; ?>
      </tbody>
    </table>
    <?php foreach ($installments as $i): if (!in_array($i['status'], ['pending', 'failed', 'scheduled'], true)) continue; ?>
    <dialog class="modal" id="pay-<?= (int) $i['id'] ?>" aria-labelledby="pay-t-<?= (int) $i['id'] ?>">
      <form method="post" action="<?= e(url('/espace/abonnement/echeances/' . $i['id'] . '/payer')) ?>">
        <?= csrf_field() ?>
        <div class="modal__head"><h2 class="h3" id="pay-t-<?= (int) $i['id'] ?>">Régler le trimestre <?= (int) $i['sequence'] ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
        <div class="modal__body">
          <p>Montant : <strong><?= e(money($i['amount'])) ?></strong>. Vous serez redirigé vers la page sécurisée du prestataire.</p>
          <div class="radio-cards"><?php $f = true; foreach ($channels as $code => $label): ?><label class="radio-card"><input type="radio" name="channel" value="<?= e($code) ?>" <?= $f ? 'checked' : '' ?>><strong><?= e($label) ?></strong></label><?php $f = false; endforeach; ?></div>
        </div>
        <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Payer <?= e(money($i['amount'])) ?></button></div>
      </form>
    </dialog>
    <?php endforeach; ?>
  </section>
  <div class="c-4">
    <section class="panel panel--ink">
      <div class="panel__head"><h2>Renouvellement</h2></div>
      <?php if ($sub['cancel_at_period_end']): ?>
        <p>Le renouvellement est résilié depuis le <?= e(fr_date($sub['cancelled_at'])) ?>. Aucun prélèvement ne sera effectué.<?= $sub['current_period_end'] ? ' Accès maintenu jusqu\'au ' . e(fr_date($sub['current_period_end'])) . '.' : '' ?></p>
        <?php if (in_array($sub['status'], ['active', 'past_due'], true)): ?><form method="post" action="<?= e(url('/espace/abonnement/reprendre')) ?>"><?= csrf_field() ?><button class="btn btn--small" type="submit">Réactiver le renouvellement</button></form><?php endif; ?>
      <?php else: ?>
        <?php if ($sub['renewal_mode'] === 'automatic' && $mandate && $mandate['status'] === 'active'): ?>
          <p>Prélèvement automatique actif sur <strong><?= e($mandate['method_label']) ?></strong>, dans la limite de <?= e(money($mandate['max_amount'])) ?> par trimestre. Vous êtes prévenu 7 jours avant chaque prélèvement.</p>
          <p class="small" style="color:var(--muted)">Mandat <?= e($mandate['reference']) ?>, consentement du <?= e(fr_date($mandate['consent_at'], true)) ?>.</p>
          <form method="post" action="<?= e(url('/espace/abonnement/manuel')) ?>" data-confirm="Désactiver le prélèvement automatique ? Vous réglerez chaque échéance en ligne."><?= csrf_field() ?><button class="btn btn--small" type="submit">Passer au paiement manuel</button></form>
        <?php else: ?>
          <p>Paiement manuel : vous recevez un lien de paiement 7 jours avant chaque échéance.</p>
          <?php if ($sub['auto_renew_consent_at']): ?><p class="small" style="color:var(--muted)">Vous aviez demandé le renouvellement automatique, mais le moyen de paiement utilisé ne permet pas de mandat chez notre prestataire.</p><?php endif; ?>
        <?php endif; ?>
        <hr class="rule" style="margin:20px 0">
        <button class="btn btn--small" type="button" data-modal-open="cancel-sub">Résilier le renouvellement</button>
      <?php endif; ?>
    </section>
    <section class="panel"><div class="panel__head"><h2>Rappels</h2></div><ul class="list"><li>Avis 7 jours avant chaque échéance.</li><li>En cas de refus : nouvelle tentative 3 jours plus tard, 3 tentatives au plus.</li><li>Délai de grâce de 10 jours avant suspension des cours.</li></ul></section>
  </div>
</div>
<dialog class="modal" id="cancel-sub" aria-labelledby="cancel-t">
  <form method="post" action="<?= e(url('/espace/abonnement/resilier')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="cancel-t">Résilier le renouvellement</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body">
      <p>Aucune nouvelle échéance ne sera prélevée ni demandée. Votre accès reste ouvert jusqu'à la fin du trimestre réglé. Le certificat ne peut être délivré que si l'ensemble du cycle est validé.</p>
      <div class="field"><label for="reason">Motif (facultatif)</label><input id="reason" name="reason" maxlength="255"></div>
      <label class="check" style="margin-top:16px"><input type="checkbox" name="confirm" value="1" required><span>Je confirme la résiliation du renouvellement.</span></label>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Conserver</button><button class="btn btn--solid" type="submit">Résilier</button></div>
  </form>
</dialog>
