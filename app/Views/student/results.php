<?php
$best = [];
foreach ($rows as $r) { $k = $r['module_number']; $best[$k] = max($best[$k] ?? 0, (float) $r['percent']); }
ksort($best);
?>
<div class="dhead"><div><span class="label">Résultats</span><h1>Notes et résultats</h1></div></div>
<?php if ($best): ?>
<section class="panel"><div class="panel__head"><h2>Meilleur score par module</h2></div>
<div class="chart-box chart-box--sm"><canvas data-chart='<?= e(json_encode(['type' => 'bar', 'data' => ['labels' => array_map(fn ($k) => 'Module ' . $k, array_keys($best)), 'datasets' => [['label' => 'Score (%)', 'data' => array_values($best)]]], 'options' => ['scales' => ['y' => ['max' => 100]]]])) ?>' role="img" aria-label="Meilleur score par module"></canvas></div></section>
<?php endif; ?>
<section class="panel table-wrap">
<table class="table">
  <thead><tr><th>Date</th><th>Évaluation</th><th>Tentative</th><th>Score</th><th>Résultat</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e(fr_date($r['submitted_at'], true)) ?></td><td><?= e($r['title']) ?><br><span class="small muted">Module <?= (int) $r['module_number'] ?></span></td><td><?= (int) $r['attempt'] ?> / <?= (int) $r['max_attempts'] ?></td><td><?= e(rtrim(rtrim((string) $r['score'], '0'), '.')) ?> / <?= e(rtrim(rtrim((string) $r['max_score'], '0'), '.')) ?> (<?= e(number_format((float) $r['percent'], 0)) ?> %)</td><td><?= $r['passed'] ? badge('approved') : badge('failed') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">Aucun résultat.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
