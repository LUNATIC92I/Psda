<div class="dhead">
  <div><span class="label">Pédagogie</span><h1>Résultats</h1><p>Copies remises par les étudiants<?= App\Services\Scope::all() ? '' : ' dans vos modules' ?>. Les notes sont exprimées sur le barème de chaque évaluation.</p></div>
  <?php if (App\Core\Auth::can('exports.run')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/export/resultats?format=xlsx')) ?>" data-no-transition>Exporter</a></div><?php endif; ?>
</div>
<div class="kpis">
  <div class="kpi"><span class="kpi__l">Copies</span><span class="kpi__v"><?= (int) $stats['papers'] ?></span></div>
  <div class="kpi"><span class="kpi__l">En correction</span><span class="kpi__v"><?= (int) $stats['pending'] ?></span></div>
  <div class="kpi"><span class="kpi__l">Moyenne</span><span class="kpi__v"><?= $stats['average'] !== null ? e(number_format($stats['average'], 1, ',', ' ')) . ' %' : 'n.d.' ?></span></div>
  <div class="kpi"><span class="kpi__l">Taux de réussite</span><span class="kpi__v"><?= $stats['pass_rate'] !== null ? (int) $stats['pass_rate'] . ' %' : 'n.d.' ?></span></div>
</div>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Copies</h2>
    <form class="inline-form" method="get"><label class="sr-only" for="rs-a">Évaluation</label><select id="rs-a" name="evaluation" data-autosubmit><option value="">Toutes les évaluations</option><?php foreach ($list as $l): ?><option value="<?= (int) $l['id'] ?>"<?= $assessment === (int) $l['id'] ? ' selected' : '' ?>>Module <?= (int) $l['number'] ?> · <?= e($l['title']) ?></option><?php endforeach; ?></select><noscript><button class="btn btn--small" type="submit">Filtrer</button></noscript></form>
  </div>
  <table class="table">
    <thead><tr><th>Remise</th><th>Étudiant</th><th>Évaluation</th><th class="num">Tentative</th><th class="num">Note</th><th>Résultat</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td><?= e(fr_date($r['submitted_at'], true)) ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><td><?= e($r['title']) ?><br><span class="small muted">Module <?= (int) $r['number'] ?></span></td><td class="num"><?= (int) $r['attempt'] ?></td>
          <td class="num"><?= $r['status'] === 'graded' ? e(App\Services\LearningService::onScale((float) $r['percent'], (int) $r['grading_scale'])) : '' ?></td>
          <td><?= $r['status'] === 'pending_review' ? '<span class="badge badge--wait">En correction</span>' : ($r['passed'] ? badge('approved') : badge('failed')) ?></td>
          <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/corrections/' . $r['id'])) ?>">Copie</a></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucune copie.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
