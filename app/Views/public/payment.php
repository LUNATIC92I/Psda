<header class="page-head page-head--ink">
  <div class="wrap">
    <nav class="crumbs" aria-label="Étapes"><span>Candidature <?= e($app['number']) ?></span><span>/</span><span>Premier règlement</span></nav>
    <h1 class="h1">Récapitulatif financier</h1>
    <p class="lede">Candidature enregistrée pour <strong><?= e($app['course_title']) ?></strong>. Le premier trimestre finalise votre inscription.</p>
  </div>
</header>
<section class="sec sec--tight">
  <div class="wrap module-layout">
    <div class="module-layout__main">
      <?php if ($testMode): ?><div class="alert alert--test"><strong>Environnement de démonstration.</strong> Le prestataire de test est actif : aucun paiement réel ne sera effectué et toutes les opérations sont marquées TEST.</div><?php endif; ?>
      <table class="table">
        <caption class="sr-only">Échéancier</caption>
        <thead><tr><th>Échéance</th><th>Date indicative</th><th class="num">Montant</th></tr></thead>
        <tbody>
        <?php foreach ($schedule as $i => $s): ?>
          <tr<?= $i === 0 ? ' class="is-current"' : '' ?>><td><?= e($s['label']) ?></td><td><?= e(fr_date($s['date'])) ?></td><td class="num"><?= e(money($s['amount'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="2">Total du cycle (<?= (int) $quarters ?> trimestres)</td><td class="num"><?= e(money($quarters * $schedule[0]['amount'])) ?></td></tr></tfoot>
      </table>
      <p class="small muted" style="margin-top:12px">Les échéances suivantes sont calculées à partir de la date du premier paiement confirmé. Renouvellement : <?= $app['auto_renew_consent_at'] ? 'automatique demandé (consentement enregistré le ' . e(fr_date($app['auto_renew_consent_at'], true)) . '), mis en place uniquement si le moyen choisi le permet.' : 'paiement manuel à chaque échéance.' ?></p>

      <form method="post" action="<?= e(url('/inscription/paiement/' . $app['number'])) ?>" data-validate novalidate style="margin-top:40px">
        <?= csrf_field() ?>
        <h2 class="h3">Moyen de paiement</h2>
        <div class="radio-cards" style="margin-top:16px">
          <?php $first = true; foreach ($channels as $code => $c): ?>
          <label class="radio-card"><input type="radio" name="channel" value="<?= e($code) ?>" required <?= $first ? 'checked' : '' ?>><strong><?= e($c['label']) ?></strong><small><?= $c['recurring'] ? 'Prélèvement automatique possible' : 'Paiement manuel à chaque échéance' ?></small></label>
          <?php $first = false; endforeach; ?>
        </div>
        <div class="consent-box" style="margin-top:24px"><label class="check"><input type="checkbox" name="confirm_amount" value="1" required><span>Je confirme le règlement de <strong><?= e(money($inst['amount'])) ?></strong> pour le premier trimestre. Je serai redirigé vers la page sécurisée du prestataire ; mes données de carte ou mon code Mobile Money n'y sont jamais transmis à la PSDA.</span></label><?= field_error('confirm_amount') ?></div>
        <div class="form-nav"><a class="btn" href="<?= e(url('/espace')) ?>">Payer plus tard</a><button class="btn btn--solid" type="submit">Payer <?= e(money($inst['amount'])) ?> <span class="arrow"></span></button></div>
      </form>
      <?php if ($pending): ?>
      <h2 class="h3" style="margin-top:40px">Tentatives précédentes</h2>
      <table class="table"><tbody><?php foreach ($pending as $t): ?><tr><td><?= e($t['reference']) ?></td><td><?= e(fr_date($t['created_at'], true)) ?></td><td><?= badge($t['status']) ?></td></tr><?php endforeach; ?></tbody></table>
      <?php endif; ?>
    </div>
    <aside class="module-layout__side">
      <dl class="facts">
        <dt>Candidature</dt><dd><?= e($app['number']) ?></dd>
        <dt>Candidat</dt><dd><?= e($app['first_name'] . ' ' . $app['last_name']) ?></dd>
        <dt>Formation</dt><dd><?= e($app['course_title']) ?></dd>
        <dt>À régler maintenant</dt><dd class="h3" style="margin:4px 0 18px"><?= e(money($inst['amount'])) ?></dd>
      </dl>
    </aside>
  </div>
</section>
