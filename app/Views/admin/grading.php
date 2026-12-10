<div class="dhead">
  <div><span class="label">Pédagogie</span><h1>Corrections</h1><p>Copies comportant des réponses rédigées (questions ouvertes, études de cas, exercices pratiques). La note est communiquée à l'étudiant dès l'enregistrement de la correction.</p></div>
  <?php if (App\Core\Auth::can('results.view')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/resultats')) ?>">Tous les résultats</a></div><?php endif; ?>
</div>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Copies à corriger</h2><span class="small muted"><?= count($rows) ?> copie(s)</span></div>
  <table class="table">
    <thead><tr><th>Remise</th><th>Étudiant</th><th>Évaluation</th><th>Module</th><th class="num">Tentative</th><th class="num">Points automatiques</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td><?= e(fr_date($r['submitted_at'], true)) ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><td><strong><?= e($r['title']) ?></strong><br><span class="small muted"><?= e(ASSESSMENT_KINDS[$r['kind']] ?? '') ?></span></td><td><?= (int) $r['number'] ?> · <?= e($r['module']) ?></td><td class="num"><?= (int) $r['attempt'] ?></td><td class="num"><?= e(rtrim(rtrim((string) $r['score'], '0'), '.')) ?> / <?= e(rtrim(rtrim((string) $r['max_score'], '0'), '.')) ?></td><td class="num"><a class="btn btn--small btn--solid" href="<?= e(url('/admin/corrections/' . $r['id'])) ?>">Corriger</a></td></tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucune copie en attente de correction.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php if ($recent): ?>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Dernières corrections</h2></div>
  <table class="table">
    <thead><tr><th>Corrigée</th><th>Étudiant</th><th>Évaluation</th><th class="num">Note</th><th>Résultat</th><th></th></tr></thead>
    <tbody><?php foreach ($recent as $r): ?><tr><td><?= e(fr_date($r['graded_at'], true)) ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><td><?= e($r['title']) ?></td><td class="num"><?= e(App\Services\LearningService::onScale((float) $r['percent'], (int) $r['grading_scale'])) ?></td><td><?= $r['passed'] ? badge('approved') : badge('failed') ?></td><td class="num"><a class="btn btn--small" href="<?= e(url('/admin/corrections/' . $r['id'])) ?>">Revoir</a></td></tr><?php endforeach; ?></tbody>
  </table>
</section>
<?php endif; ?>
