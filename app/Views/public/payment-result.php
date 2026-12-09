<?php $ok = $txn['status'] === 'succeeded'; $pending = in_array($txn['status'], ['initiated', 'pending'], true); ?>
<section class="sec">
  <div class="wrap">
    <div class="verify-card">
      <div class="seal-ok <?= $ok ? '' : ($pending ? '' : 'seal-ko') ?>"><i class="fa-solid <?= $ok ? 'fa-check' : ($pending ? 'fa-hourglass-half' : 'fa-xmark') ?>"></i></div>
      <span class="label"><?= $ok ? 'Paiement confirmé' : ($pending ? 'Paiement en cours de confirmation' : 'Paiement non abouti') ?></span>
      <h1 class="h2" style="margin-top:14px"><?= $ok ? 'Merci, votre règlement est enregistré.' : ($pending ? 'Nous attendons la confirmation du prestataire.' : 'Le paiement n\'a pas été confirmé.') ?></h1>
      <?php if ($owner): ?>
      <dl>
        <dt>Référence</dt><dd><?= e($txn['reference']) ?></dd>
        <dt>Montant</dt><dd><?= e(money($txn['amount'])) ?><?= $txn['is_test'] ? ' <span class="badge badge--test">Test</span>' : '' ?></dd>
        <?php if (!$ok && !$pending && $txn['failure_reason']): ?><dt>Motif</dt><dd><?= e($txn['failure_reason']) ?></dd><?php endif; ?>
      </dl>
      <?php endif; ?>
      <p class="muted" style="margin-top:20px"><?= $ok ? 'Votre reçu est disponible dans votre espace. Votre dossier est transmis à la direction pédagogique.' : ($pending ? 'Cette page se met à jour dès la réception de la notification. Vous pouvez aussi la recharger dans quelques instants.' : 'Aucun montant n\'a été débité pour cette tentative. Vous pouvez réessayer avec le même moyen de paiement ou un autre.') ?></p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px">
        <?php if ($pending): ?><a class="btn" href="<?= e(url('/paiement/retour/' . $txn['reference'])) ?>">Actualiser</a><?php endif; ?>
        <a class="btn btn--solid" href="<?= e(url($ok ? '/espace/paiements' : '/espace/abonnement')) ?>"><?= $ok ? 'Voir mes paiements' : 'Revenir à mon espace' ?></a>
      </div>
    </div>
  </div>
</section>
