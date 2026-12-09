<div class="dhead">
  <div><span class="label">Intégration</span><h1>Notifications du prestataire</h1><p>Chaque notification est authentifiée (signature), enregistrée une seule fois, puis confirmée par une vérification serveur.</p></div>
</div>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Reçue le</th><th>Prestataire</th><th>Transaction</th><th>Signature</th><th>Traitement</th><th>Origine</th><th>Extrait</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $w): ?>
      <tr>
        <td><?= e(fr_date($w['received_at'], true)) ?></td>
        <td><?= e($w['provider']) ?></td>
        <td><?= e($w['transaction_reference'] ?? '') ?></td>
        <td><?= $w['signature_valid'] ? '<span class="badge badge--ok">Valide</span>' : '<span class="badge badge--alert">Rejetée</span>' ?></td>
        <td><?= $w['processed'] ? '<span class="badge badge--ok">Traitée</span>' : '<span class="badge badge--wait">Non traitée</span>' ?><?= $w['error'] ? '<br><span class="small muted">' . e($w['error']) . '</span>' : '' ?></td>
        <td><span class="code"><?= e($w['ip_address'] ?? '') ?></span></td>
        <td><details class="disclosure"><summary class="small">Afficher</summary><pre class="code" style="white-space:pre-wrap;max-width:420px"><?= e($w['excerpt']) ?></pre></details></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucune notification reçue.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
