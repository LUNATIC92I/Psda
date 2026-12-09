<section class="sec">
  <div class="wrap">
    <div class="verify-card" style="text-align:left">
      <span class="badge badge--test">Prestataire de test</span>
      <h1 class="h2" style="margin-top:16px">Page de paiement simulée</h1>
      <p class="muted">Cette page remplace celle du prestataire dans l'environnement de démonstration. Aucune donnée bancaire n'est demandée et aucun montant réel n'est débité. Le résultat est transmis par une notification signée, traitée comme un vrai webhook.</p>
      <dl>
        <dt>Référence</dt><dd><?= e($txn['reference']) ?></dd>
        <dt>Montant</dt><dd><?= e(money($txn['amount'])) ?></dd>
        <dt>Canal</dt><dd><?= e(channel_label($txn['channel'])) ?></dd>
        <dt>Statut actuel</dt><dd><?= badge($txn['status']) ?></dd>
      </dl>
      <form method="post" action="<?= e(url('/paiement/test/' . $txn['reference'])) ?>" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:28px">
        <?= csrf_field() ?>
        <button class="btn btn--solid" name="decision" value="approve">Simuler un paiement accepté</button>
        <button class="btn" name="decision" value="decline">Simuler un refus</button>
        <button class="btn" name="decision" value="cancel">Abandonner</button>
      </form>
    </div>
  </div>
</section>
