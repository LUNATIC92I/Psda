<?php use App\Core\Auth; $canBill = Auth::can('billing.view'); ?>
<div class="dhead">
  <div><span class="label">Administration</span><h1>Tableau de bord</h1><p><?= e(fr_date(now())) ?><?= $includeTest ? ' · transactions de test incluses' : '' ?></p></div>
  <div class="dhead__actions">
    <?php if ($canBill && $k['test_transactions']): ?><a class="btn btn--small" href="<?= e(url('/admin' . ($includeTest ? '' : '?test=1'))) ?>"><?= $includeTest ? 'Exclure les tests' : 'Inclure les tests (' . (int) $k['test_transactions'] . ')' ?></a><?php endif; ?>
    <?php if (Auth::can('reports.view')): ?><a class="btn btn--small btn--solid" href="<?= e(url('/admin/rapports')) ?>">Rapports</a><?php endif; ?>
  </div>
</div>

<?php if ($canBill && $k['test_transactions'] && !$includeTest): ?>
<div class="alert alert--test"><strong>Mode test présent.</strong> <?= (int) $k['test_transactions'] ?> transaction(s) issues du simulateur sont exclues des montants affichés. Elles ne correspondent à aucun encaissement réel.</div>
<?php endif; ?>

<div class="kpis" data-stagger>
  <a class="kpi kpi--link" href="<?= e(url('/admin/etudiants')) ?>"><i class="kpi__i fa-solid fa-user-graduate" aria-hidden="true"></i><span class="kpi__v" data-count="<?= (int) $k['students'] ?>"><?= (int) $k['students'] ?></span><span class="kpi__l">Participants actifs</span></a>
  <a class="kpi kpi--link" href="<?= e(url('/admin/candidatures?statut=under_review')) ?>"><i class="kpi__i fa-regular fa-folder-open" aria-hidden="true"></i><span class="kpi__v"><span data-count="<?= (int) $k['applications_review'] ?>"><?= (int) $k['applications_review'] ?></span><small class="kpi__s"> / <?= (int) $k['applications_total'] ?></small></span><span class="kpi__l">Dossiers à examiner</span></a>
  <?php if ($canBill): ?>
  <a class="kpi kpi--link" href="<?= e(url('/admin/transactions')) ?>"><i class="kpi__i fa-solid fa-coins" aria-hidden="true"></i><span class="kpi__v kpi__v--money" data-count="<?= (int) $k['revenue_month'] ?>" data-format="money"><?= e(money($k['revenue_month'])) ?></span><span class="kpi__l">Encaissé ce mois</span></a>
  <a class="kpi kpi--link" href="<?= e(url('/admin/abonnements')) ?>"><i class="kpi__i fa-solid fa-arrows-rotate" aria-hidden="true"></i><span class="kpi__v" data-count="<?= (int) $k['active_subs'] ?>"><?= (int) $k['active_subs'] ?></span><span class="kpi__l">Abonnements actifs · <?= (int) $k['automatic'] ?> automatiques</span></a>
  <a class="kpi kpi--link" href="<?= e(url('/admin/abonnements?statut=past_due')) ?>"><i class="kpi__i fa-regular fa-clock" aria-hidden="true"></i><span class="kpi__v<?= $k['past_due'] ? ' is-alert' : '' ?>" data-count="<?= (int) $k['past_due'] ?>"><?= (int) $k['past_due'] ?></span><span class="kpi__l">Impayés ou suspendus</span></a>
  <a class="kpi kpi--link" href="<?= e(url('/admin/echeances?vue=echecs')) ?>"><i class="kpi__i fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span class="kpi__v" data-count="<?= (int) $k['failed_30'] ?>"><?= (int) $k['failed_30'] ?></span><span class="kpi__l">Paiements échoués (30 j)</span></a>
  <?php endif; ?>
  <a class="kpi kpi--link" href="<?= e(url('/admin/certifications')) ?>"><i class="kpi__i fa-solid fa-award" aria-hidden="true"></i><span class="kpi__v" data-count="<?= (int) $k['certificates'] ?>"><?= (int) $k['certificates'] ?></span><span class="kpi__l">Certificats délivrés</span></a>
  <?php if ($canBill): ?><a class="kpi kpi--link" href="<?= e(url('/admin/remboursements')) ?>"><i class="kpi__i fa-solid fa-rotate-left" aria-hidden="true"></i><span class="kpi__v" data-count="<?= (int) $k['refunds_pending'] ?>"><?= (int) $k['refunds_pending'] ?></span><span class="kpi__l">Remboursements à traiter</span></a><?php endif; ?>
</div>

<div class="cols">
  <?php if ($revenue !== null): ?>
  <div class="c-8">
    <section class="panel panel--ink">
      <div class="panel__head"><h2>Encaissements sur douze mois</h2><span class="small muted">Paiements confirmés par le prestataire</span></div>
      <div class="chart-box"><canvas data-money="1" data-chart='<?= e(json_encode(['type' => 'bar', 'data' => ['labels' => array_column($revenue, 'label'), 'datasets' => [['label' => 'Encaissé (FCFA)', 'data' => array_column($revenue, 'value')]]]])) ?>' role="img" aria-label="Encaissements mensuels sur douze mois"></canvas></div>
    </section>
  </div>
  <?php endif; ?>
  <div class="<?= $revenue !== null ? 'c-4' : 'c-6' ?>">
    <section class="panel">
      <div class="panel__head"><h2>Inscriptions par formation</h2></div>
      <div class="chart-box"><canvas data-chart='<?= e(json_encode(['type' => 'doughnut', 'data' => ['labels' => array_column($byCourse, 'label'), 'datasets' => [['data' => array_map('intval', array_column($byCourse, 'value'))]]]])) ?>' role="img" aria-label="Répartition des inscriptions par formation"></canvas></div>
    </section>
  </div>
  <div class="<?= $revenue !== null ? 'c-12' : 'c-6' ?>">
    <section class="panel">
      <div class="panel__head"><h2>Candidatures reçues</h2><span class="small muted">Douze derniers mois</span></div>
      <div class="chart-box chart-box--short"><canvas data-chart='<?= e(json_encode(['type' => 'line', 'data' => ['labels' => array_column($signups, 'label'), 'datasets' => [['label' => 'Candidatures', 'data' => array_column($signups, 'value')]]]])) ?>' role="img" aria-label="Candidatures mensuelles"></canvas></div>
    </section>
  </div>
  <?php if ($pendingApps): ?>
  <div class="c-6">
    <section class="panel">
      <div class="panel__head"><h2>Dossiers récents</h2><a class="small" href="<?= e(url('/admin/candidatures')) ?>">Tout voir</a></div>
      <ul class="list">
        <?php foreach ($pendingApps as $a): ?>
        <li><a href="<?= e(url('/admin/candidatures/' . $a['id'])) ?>"><strong><?= e($a['last_name'] . ' ' . $a['first_name']) ?></strong><span class="small muted"><?= e($a['number']) ?> · <?= e($a['title']) ?></span></a><?= badge($a['status']) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
  <?php endif; ?>
  <?php if ($dueSoon): ?>
  <div class="c-6">
    <section class="panel">
      <div class="panel__head"><h2>Prochaines échéances</h2><a class="small" href="<?= e(url('/admin/echeances')) ?>">Échéancier</a></div>
      <ul class="list">
        <?php foreach ($dueSoon as $i): ?>
        <li><span><strong><?= e($i['last_name'] . ' ' . $i['first_name']) ?></strong><span class="small muted"><?= e(fr_date($i['due_date'])) ?> · <?= e(money($i['amount'])) ?> · <?= $i['renewal_mode'] === 'automatic' ? 'prélèvement autorisé' : 'paiement manuel' ?></span></span><?= badge($i['status']) ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
  <?php endif; ?>
  <?php if ($recent): ?>
  <div class="c-12">
    <section class="panel">
      <div class="panel__head"><h2>Activité récente</h2><span class="small muted">Candidatures, inscriptions, paiements et certificats</span></div>
      <?= App\Core\View::partial('partials/timeline', ['events' => $recent]) ?>
    </section>
  </div>
  <?php endif; ?>
</div>
