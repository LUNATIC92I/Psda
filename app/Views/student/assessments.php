<div class="dhead"><div><span class="label">Contrôle des connaissances</span><h1>Évaluations</h1><p>Questionnaires à choix multiples. Seuil de réussite indiqué pour chaque évaluation.</p></div></div>
<section class="panel table-wrap">
<table class="table">
  <thead><tr><th>Module</th><th>Évaluation</th><th>Durée</th><th>Tentatives</th><th>Meilleur score</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $a): ?>
    <tr>
      <td><?= (int) $a['module_number'] ?>. <?= e($a['module_title']) ?></td>
      <td><?= e($a['title']) ?><br><span class="small muted">Seuil <?= (int) $a['pass_mark'] ?> %</span></td>
      <td><?= (int) $a['duration_minutes'] ?> min</td>
      <td><?= (int) $a['used'] ?> / <?= (int) $a['max_attempts'] ?></td>
      <td><?= $a['best'] ? e(number_format((float) $a['best']['percent'], 0)) . ' % ' . ($a['best']['passed'] ? badge('approved') : '') : '·' ?></td>
      <td class="num">
        <?php if (!$a['accessible']): ?><span class="small muted">Inscription inactive</span>
        <?php elseif ($a['best'] && $a['best']['passed']): ?><?= badge('completed') ?>
        <?php elseif ($a['used'] < $a['max_attempts']): ?><a class="btn btn--small" href="<?= e(url('/espace/evaluations/' . $a['id'])) ?>">Commencer</a>
        <?php else: ?><span class="small muted">Tentatives épuisées</span><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">Aucune évaluation disponible.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
