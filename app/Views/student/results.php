<?php
$best = [];
foreach ($rows as $r) { if ($r['status'] !== 'graded') continue; $k = $r['module_number']; $best[$k] = max($best[$k] ?? 0, (float) $r['percent']); }
ksort($best);
?>
<div class="dhead"><div><span class="label">Résultats</span><h1>Notes et résultats</h1></div></div>
<?php if ($best): ?>
<section class="panel"><div class="panel__head"><h2>Meilleur score par module</h2></div>
<div class="chart-box chart-box--sm"><canvas data-chart='<?= e(json_encode(['type' => 'bar', 'data' => ['labels' => array_map(fn ($k) => 'Module ' . $k, array_keys($best)), 'datasets' => [['label' => 'Score (%)', 'data' => array_values($best)]]], 'options' => ['scales' => ['y' => ['max' => 100]]]])) ?>' role="img" aria-label="Meilleur score par module"></canvas></div></section>
<?php endif; ?>
<section class="panel table-wrap">
<table class="table">
  <thead><tr><th>Date</th><th>Évaluation</th><th>Tentative</th><th>Note</th><th>Résultat</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $resp = json_decode((string) $r['responses'], true) ?: []; $comments = array_filter(array_map(fn ($x) => is_array($x) ? ($x['comment'] ?? '') : '', $resp)); ?>
  <tr><td><?= e(fr_date($r['submitted_at'], true)) ?></td>
    <td><?= e($r['title']) ?><br><span class="small muted">Module <?= (int) $r['module_number'] ?></span>
      <?php if ($r['feedback'] || $comments): ?><details class="disclosure"><summary>Appréciation du correcteur</summary><?php if ($r['feedback']): ?><p class="small"><?= nl2br(e($r['feedback'])) ?></p><?php endif; ?><?php foreach ($comments as $c): ?><p class="small muted"><?= e($c) ?></p><?php endforeach; ?></details><?php endif; ?></td>
    <td><?= (int) $r['attempt'] ?> / <?= (int) $r['max_attempts'] ?></td>
    <td><?= $r['status'] === 'graded' ? e(App\Services\LearningService::onScale((float) $r['percent'], (int) $r['grading_scale'])) . ' <span class="small muted">(' . e(number_format((float) $r['percent'], 0)) . ' %)</span>' : '<span class="small muted">En attente</span>' ?></td>
    <td><?= $r['status'] === 'pending_review' ? '<span class="badge badge--wait">Correction en cours</span>' : ($r['passed'] ? badge('approved') : badge('failed')) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">Aucun résultat.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
