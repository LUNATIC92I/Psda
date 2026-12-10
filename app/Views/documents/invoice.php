<div class="sheet">
  <div class="watermark" aria-hidden="true"><?= svg_inline('emblem') ?></div>
  <header class="doc-head">
    <div class="doc-brand"><?= svg_inline('emblem') ?><div><strong>PSDA</strong><small>Presidential Security &amp; Diplomatic Academy</small></div></div>
    <div class="doc-title"><h1><?= $inv['status'] === 'paid' ? 'Facture acquittée' : 'Facture' ?></h1><p>N° <?= e($inv['number']) ?><br>Émise le <?= e(fr_date($inv['issued_at'])) ?></p></div>
  </header>
  <div class="doc-parties">
    <div><span class="k">Émetteur</span><?= e(legal('legal_name')) ?><?= legal('legal_form') !== '' ? ', ' . e(legal('legal_form')) : '' ?><?= legal('legal_capital') !== '' ? ' au capital de ' . e(legal('legal_capital')) : '' ?><br>
      <?php $seat = trim(implode(', ', array_filter([legal('legal_address'), legal('legal_city'), legal('legal_country')]))); ?><?= $seat !== '' ? e($seat) . '<br>' : '' ?>
      <?php $ids = array_filter(['RCCM ' . legal('legal_rccm') => legal('legal_rccm'), 'NIF ' . legal('legal_nif') => legal('legal_nif')]); ?>
      <?php if ($ids): ?><span style="font-size:12px"><?= e(implode(' · ', array_keys($ids))) ?></span><br><?php endif; ?>
      <?= legal('legal_email') !== '' || legal('legal_phone') !== '' ? '<span style="font-size:12px">' . e(implode(' · ', array_filter([legal('legal_phone'), legal('legal_email')]))) . '</span><br>' : '' ?>
      Secrétariat académique et comptabilité</div>
    <div><span class="k">Facturé à</span><?= e($inv['first_name'] . ' ' . $inv['last_name']) ?><br><?= $inv['student_number'] ? 'N° étudiant ' . e($inv['student_number']) . '<br>' : '' ?><?= e($inv['email']) ?><br><?= e(trim(($inv['address'] ?? '') . ' ' . ($inv['country_of_residence'] ?? ''))) ?></div>
  </div>
  <table class="doc-table">
    <thead><tr><th>Désignation</th><th>Période</th><th class="num">Quantité</th><th class="num">Montant</th></tr></thead>
    <tbody><tr><td><?= e($inv['description']) ?><br><span style="font-size:12px;color:#6d675e">Abonnement <?= e($inv['sub_reference']) ?></span></td><td><?= $inv['period_start'] ? e(fr_date($inv['period_start']) . ' au ' . fr_date($inv['period_end'])) : '' ?></td><td class="num">1</td><td class="num"><?= e(money($inv['amount'])) ?></td></tr></tbody>
    <tfoot><tr><td colspan="3">Total à payer (<?= e($inv['currency']) ?>)</td><td class="num"><?= e(money($inv['amount'])) ?></td></tr></tfoot>
  </table>
  <p style="font-size:12px;color:#6d675e;margin-top:4mm">TVA : régime applicable à la formation professionnelle continue à préciser selon la législation du pays d'établissement.</p>
  <?php if ($inv['status'] === 'paid'): ?>
  <div class="doc-parties" style="margin-top:6mm">
    <div><span class="k">Reçu de paiement</span>Réglé le <?= e(fr_date($inv['paid_at'], true)) ?><br>Référence <?= e($inv['txn_reference']) ?><br>Moyen : <?= e(channel_label($inv['channel'])) ?> via <?= e(provider_label($inv['provider'])) ?><br>Vérifié auprès du prestataire le <?= e(fr_date($inv['verified_at'], true)) ?></div>
    <div style="text-align:right"><span class="stamp <?= $inv['is_test'] ? 'stamp--test' : '' ?>"><?= $inv['is_test'] ? 'Test, sans valeur' : 'Acquittée' ?></span></div>
  </div>
  <?php endif; ?>
  <footer class="doc-foot"><span>PSDA · Excellence, Discipline, Protection et Protocole</span><span>Document généré électroniquement. Les données de paiement sont détenues par le prestataire.</span></footer>
</div>
