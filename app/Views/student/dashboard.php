<?php $romans = ['I','II','III','IV','V','VI']; ?>
<div class="dhead">
  <div><span class="label">Espace participant</span><h1>Bonjour, <?= e($u['first_name']) ?>.</h1><p>N° étudiant <?= e($profile['student_number'] ?? '') ?></p></div>
  <div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/espace/carte')) ?>" data-no-transition>Carte d'étudiant</a><a class="btn btn--small btn--solid" href="<?= e(url('/espace/formations')) ?>">Reprendre les cours</a></div>
</div>

<?php if ($application && $application['status'] === 'payment_pending'): ?>
<div class="alert"><strong>Inscription à finaliser.</strong> Votre candidature <?= e($application['number']) ?> est enregistrée. Le premier règlement de <?= e(money(360000)) ?> est attendu. <a href="<?= e(url('/inscription/paiement/' . $application['number'])) ?>">Procéder au paiement</a></div>
<?php elseif ($application && $application['status'] === 'under_review'): ?>
<div class="alert"><strong>Dossier en cours d'examen.</strong> Votre premier règlement est confirmé. La direction pédagogique examine votre candidature ; les cours s'ouvriront dès sa décision.</div>
<?php elseif ($application && $application['status'] === 'rejected'): ?>
<div class="alert alert--error"><strong>Candidature non retenue.</strong> <?= e($application['review_note'] ?? '') ?> Les sommes versées vous seront remboursées.</div>
<?php endif; ?>
<?php if ($sub && in_array($sub['status'], ['past_due', 'suspended'], true)): ?>
<div class="alert alert--error"><strong><?= $sub['status'] === 'suspended' ? 'Accès suspendu.' : 'Échéance impayée.' ?></strong> Réglez votre échéance pour <?= $sub['status'] === 'suspended' ? 'rétablir' : 'conserver' ?> l'accès aux cours. <a href="<?= e(url('/espace/abonnement')) ?>">Régler maintenant</a></div>
<?php endif; ?>

<div class="kpis">
  <div class="kpi"><span class="kpi__v" data-progress-value><?= (int) ($main['stats']['percent'] ?? 0) ?> %</span><span class="kpi__l">Progression du cycle</span></div>
  <div class="kpi"><span class="kpi__v"><?= (int) ($main['stats']['lessons_done'] ?? 0) ?><small class="kpi__s"> / <?= (int) ($main['stats']['lessons'] ?? 0) ?></small></span><span class="kpi__l">Chapitres terminés</span></div>
  <div class="kpi"><span class="kpi__v"><?= (int) ($main['stats']['assessments_passed'] ?? 0) ?><small class="kpi__s"> / <?= (int) ($main['stats']['assessments'] ?? 0) ?></small></span><span class="kpi__l">Évaluations validées</span></div>
  <div class="kpi"><span class="kpi__v" style="font-size:1.5rem"><?= $nextInst ? e(fr_date($nextInst['due_date'])) : '·' ?></span><span class="kpi__l">Prochaine échéance</span></div>
</div>

<div class="cols">
  <div class="c-8">
    <section class="panel">
      <div class="panel__head"><h2>Progression par module</h2><span class="small muted"><?= e($main['title'] ?? 'Aucune formation active') ?></span></div>
      <?php if ($modules): ?>
      <div class="chart-box"><canvas data-chart='<?= e(json_encode(['type' => 'bar', 'data' => ['labels' => array_column($modules, 'label'), 'datasets' => [['label' => 'Progression (%)', 'data' => array_column($modules, 'value')]]], 'options' => ['scales' => ['y' => ['max' => 100]]]])) ?>' role="img" aria-label="Progression par module en pourcentage"></canvas></div>
      <?php else: ?><p class="empty">Les modules apparaîtront ici dès l'ouverture de vos cours.</p><?php endif; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Derniers résultats</h2><a class="link-arrow" href="<?= e(url('/espace/resultats')) ?>">Tous les résultats</a></div>
      <?php if ($results): ?><ul class="list"><?php foreach ($results as $r): ?><li><span><?= e($r['title']) ?><br><span class="meta"><?= e(fr_date($r['submitted_at'], true)) ?></span></span><span><?= e(number_format((float) $r['percent'], 0)) ?> % <?= $r['passed'] ? badge('approved') : badge('failed') ?></span></li><?php endforeach; ?></ul>
      <?php else: ?><p class="muted">Aucune évaluation passée pour le moment.</p><?php endif; ?>
    </section>
  </div>
  <div class="c-4">
    <section class="panel panel--ink">
      <div class="panel__head"><h2>Inscription</h2></div>
      <ul class="list">
        <li><span class="meta">Candidature</span><span><?= $application ? badge($application['status']) : '' ?></span></li>
        <li><span class="meta">Formation</span><span style="text-align:right"><?= e($main['title'] ?? '') ?></span></li>
        <li><span class="meta">Statut</span><span><?= $main ? badge($main['status']) : '' ?></span></li>
        <li><span class="meta">Abonnement</span><span><?= $sub ? badge($sub['status']) : '' ?></span></li>
        <li><span class="meta">Renouvellement</span><span><?= $sub ? ($sub['cancel_at_period_end'] ? 'Résilié' : ($sub['renewal_mode'] === 'automatic' ? 'Automatique' : 'Manuel')) : '' ?></span></li>
      </ul>
      <a class="btn btn--small" style="margin-top:16px" href="<?= e(url('/espace/abonnement')) ?>">Gérer l'abonnement</a>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Prochaines séances</h2><a class="link-arrow" href="<?= e(url('/espace/calendrier')) ?>">Calendrier</a></div>
      <?php if ($sessions): ?><ul class="list"><?php foreach ($sessions as $s): ?><li><span><?= e($s['title']) ?><br><span class="meta"><?= e(fr_date($s['starts_at'], true)) ?> · <?= e($s['location']) ?></span></span></li><?php endforeach; ?></ul>
      <?php else: ?><p class="muted">Aucune séance programmée.</p><?php endif; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Notifications</h2><a class="link-arrow" href="<?= e(url('/espace/notifications')) ?>">Toutes</a></div>
      <?php if ($notifications): ?><ul class="list"><?php foreach ($notifications as $n): ?><li><span><?= e($n['title']) ?><br><span class="meta"><?= e(fr_date($n['created_at'], true)) ?></span></span></li><?php endforeach; ?></ul>
      <?php else: ?><p class="muted">Aucune notification.</p><?php endif; ?>
    </section>
  </div>
</div>
