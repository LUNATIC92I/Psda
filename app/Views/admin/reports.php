<?php
$printing = isset($_GET['imprimer']);
$types = ['initial' => 'Inscriptions', 'renewal' => 'Prélèvements autorisés', 'manual' => 'Échéances réglées en ligne', 'refund' => 'Remboursements'];
$q = fn (array $extra = []) => url('/admin/rapports?' . http_build_query(array_filter(['periode' => $period, 'mois' => $ref, 'test' => $includeTest ? 1 : null] + $extra, fn ($v) => $v !== null)));
?>
<?php if ($printing): ?>
<div class="sheet">
  <header class="doc-head">
    <div class="doc-brand"><?= svg_inline('emblem') ?><div><strong>PSDA</strong><small>Presidential Security &amp; Diplomatic Academy</small></div></div>
    <div class="doc-title"><h1>Rapport <?= e($period) ?></h1><p><?= e($label) ?><br>Du <?= e(fr_date($from)) ?> au <?= e(fr_date($to)) ?></p></div>
  </header>
  <?php if ($includeTest): ?><p class="stamp stamp--test">Inclut des transactions de test</p><?php endif; ?>
  <h2 class="doc-h2">Synthèse financière</h2>
  <table class="doc-table">
    <tbody>
      <tr><td>Montant encaissé (<?= (int) $report['collected_count'] ?> paiement(s) confirmé(s))</td><td class="num"><?= e(money($report['collected'])) ?></td></tr>
      <tr><td>Échéances attendues sur la période</td><td class="num"><?= e(money($report['expected'])) ?></td></tr>
      <tr><td>Restant dû sur la période</td><td class="num"><?= e(money($report['outstanding'])) ?></td></tr>
      <tr><td>Remboursements effectués</td><td class="num"><?= e(money($report['refunded'])) ?></td></tr>
      <tr><td>Paiements échoués</td><td class="num"><?= (int) $report['failed'] ?></td></tr>
    </tbody>
  </table>
  <h2 class="doc-h2">Encaissements par moyen de paiement</h2>
  <table class="doc-table">
    <thead><tr><th>Moyen</th><th class="num">Nombre</th><th class="num">Montant</th></tr></thead>
    <tbody>
    <?php foreach ($report['by_channel'] as $c): ?><tr><td><?= e(ucwords(str_replace('_', ' ', (string) $c['channel']))) ?></td><td class="num"><?= (int) $c['n'] ?></td><td class="num"><?= e(money($c['total'])) ?></td></tr><?php endforeach; ?>
    <?php if (!$report['by_channel']): ?><tr><td colspan="3">Aucun encaissement sur la période.</td></tr><?php endif; ?>
    </tbody>
    <tfoot><tr><td colspan="2">Total</td><td class="num"><?= e(money($report['collected'])) ?></td></tr></tfoot>
  </table>
  <h2 class="doc-h2">Admissions et certifications</h2>
  <table class="doc-table">
    <tbody>
      <tr><td>Candidatures reçues</td><td class="num"><?= (int) $report['applications'] ?></td></tr>
      <tr><td>Candidatures admises</td><td class="num"><?= (int) $report['approved'] ?></td></tr>
      <tr><td>Candidatures non retenues</td><td class="num"><?= (int) $report['rejected'] ?></td></tr>
      <tr><td>Certificats délivrés</td><td class="num"><?= (int) $report['certificates'] ?></td></tr>
    </tbody>
  </table>
  <footer class="doc-foot"><span>Édité le <?= e(fr_date(now(), true)) ?></span><span>Document interne. Montants confirmés côté serveur auprès du prestataire de paiement.</span></footer>
</div>
<?php return; endif; ?>
<div class="dhead">
  <div><span class="label">Pilotage</span><h1>Rapport <?= e($period) ?></h1><p><?= e($label) ?> · du <?= e(fr_date($from)) ?> au <?= e(fr_date($to)) ?></p></div>
  <div class="dhead__actions"><a class="btn btn--small btn--solid" href="<?= e($q(['imprimer' => 1])) ?>" target="_blank" rel="noopener" data-no-transition><i class="fa-regular fa-file-pdf"></i> Version PDF</a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/rapports')) ?>">
  <div class="field"><label for="periode">Période</label><select id="periode" name="periode"><option value="mensuel"<?= $period === 'mensuel' ? ' selected' : '' ?>>Mensuelle</option><option value="trimestriel"<?= $period === 'trimestriel' ? ' selected' : '' ?>>Trimestrielle</option></select></div>
  <div class="field"><label for="mois">Mois de référence</label><input id="mois" type="month" name="mois" value="<?= e($ref) ?>"></div>
  <label class="check"><input type="checkbox" name="test" value="1"<?= $includeTest ? ' checked' : '' ?>> Inclure les transactions de test</label>
  <button class="btn btn--small" type="submit">Afficher</button>
</form>

<?php if ($includeTest): ?><div class="alert alert--test">Ce rapport inclut des transactions de test issues du simulateur : les montants ne reflètent pas des encaissements réels.</div><?php endif; ?>

<div class="kpis">
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= e(money($report['collected'])) ?></span><span class="kpi__l">Encaissé · <?= (int) $report['collected_count'] ?> paiement(s)</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= e(money($report['expected'])) ?></span><span class="kpi__l">Échéances attendues</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= e(money($report['outstanding'])) ?></span><span class="kpi__l">Restant dû sur la période</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= e(money($report['refunded'])) ?></span><span class="kpi__l">Remboursé</span></div>
</div>

<div class="cols">
  <div class="c-6">
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Encaissements par moyen</h2></div>
      <table class="table">
        <thead><tr><th>Moyen</th><th class="num">Nombre</th><th class="num">Montant</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_channel'] as $c): ?><tr><td><?= e(ucwords(str_replace('_', ' ', (string) $c['channel']))) ?></td><td class="num"><?= (int) $c['n'] ?></td><td class="num"><?= e(money($c['total'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$report['by_channel']): ?><tr><td colspan="3" class="muted">Aucun encaissement sur la période.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($report['by_channel']): ?><tfoot><tr><td>Total</td><td class="num"><?= (int) $report['collected_count'] ?></td><td class="num"><?= e(money($report['collected'])) ?></td></tr></tfoot><?php endif; ?>
      </table>
    </section>
  </div>
  <div class="c-6">
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Encaissements par nature</h2></div>
      <table class="table">
        <thead><tr><th>Nature</th><th class="num">Nombre</th><th class="num">Montant</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_type'] as $t): ?><tr><td><?= e($types[$t['type']] ?? $t['type']) ?></td><td class="num"><?= (int) $t['n'] ?></td><td class="num"><?= e(money($t['total'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$report['by_type']): ?><tr><td colspan="3" class="muted">Aucun encaissement sur la période.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </section>
  </div>
  <div class="c-12">
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Activité pédagogique et admissions</h2></div>
      <table class="table">
        <tbody>
          <tr><td>Candidatures reçues</td><td class="num"><?= (int) $report['applications'] ?></td></tr>
          <tr><td>Candidatures admises</td><td class="num"><?= (int) $report['approved'] ?></td></tr>
          <tr><td>Candidatures non retenues</td><td class="num"><?= (int) $report['rejected'] ?></td></tr>
          <tr><td>Certificats délivrés</td><td class="num"><?= (int) $report['certificates'] ?></td></tr>
          <tr><td>Paiements échoués</td><td class="num"><?= (int) $report['failed'] ?></td></tr>
        </tbody>
      </table>
    </section>
  </div>
</div>

<?php if (App\Core\Auth::can('exports.run')): ?>
<section class="panel">
  <div class="panel__head"><h2>Exports</h2><span class="small muted">CSV (séparateur point-virgule, UTF-8) ou Excel</span></div>
  <div class="export-grid">
    <?php foreach (['transactions' => 'Transactions', 'factures' => 'Factures', 'echeances' => 'Échéances', 'candidatures' => 'Candidatures', 'etudiants' => 'Étudiants', 'resultats' => 'Résultats', 'certificats' => 'Certificats'] as $ds => $lbl): ?>
    <div class="export-item"><span><?= e($lbl) ?></span><a href="<?= e(url('/admin/export/' . $ds . '?format=csv')) ?>" data-no-transition>CSV</a><a href="<?= e(url('/admin/export/' . $ds . '?format=xlsx')) ?>" data-no-transition>Excel</a></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
