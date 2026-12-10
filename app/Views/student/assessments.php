<div class="dhead"><div><span class="label">Contrôle des connaissances</span><h1>Évaluations</h1><p>QCM corrigés automatiquement ; réponses rédigées corrigées par votre formateur. Le seuil de réussite et le barème sont indiqués pour chaque évaluation.</p></div></div>
<section class="panel table-wrap">
<table class="table">
  <thead><tr><th>Module</th><th>Évaluation</th><th>Durée</th><th>Disponibilité</th><th>Tentatives</th><th>Meilleure note</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $a): $notYet = $a['opens_at'] && $a['opens_at'] > now(); $closed = $a['closes_at'] && $a['closes_at'] < now(); ?>
    <tr>
      <td><?= (int) $a['module_number'] ?>. <?= e($a['module_title']) ?></td>
      <td><?= e($a['title']) ?><br><span class="small muted"><?= e(ASSESSMENT_KINDS[$a['kind']] ?? '') ?> · seuil <?= (int) $a['pass_mark'] ?> % · sur <?= (int) $a['grading_scale'] ?></span></td>
      <td><?= (int) $a['duration_minutes'] ?> min</td>
      <td class="small"><?= $notYet ? 'Ouvre le ' . e(fr_date($a['opens_at'], true)) : ($closed ? 'Close' : ($a['closes_at'] ? 'Jusqu\'au ' . e(fr_date($a['closes_at'], true)) : 'Ouverte')) ?></td>
      <td><?= (int) $a['used'] ?> / <?= (int) $a['max_attempts'] ?></td>
      <td><?= $a['best'] && ($a['best']['status'] ?? 'graded') === 'graded' ? e(App\Services\LearningService::onScale((float) $a['best']['percent'], (int) $a['grading_scale'])) . ' ' . ($a['best']['passed'] ? badge('approved') : '') : '' ?></td>
      <td class="num">
        <?php if (!$a['accessible']): ?><span class="small muted">Inscription inactive</span>
        <?php elseif ($a['pending']): ?><span class="badge badge--wait">Correction en cours</span>
        <?php elseif ($a['best'] && $a['best']['passed']): ?><?= badge('completed') ?>
        <?php elseif ($notYet || $closed): ?><span class="small muted"><?= $notYet ? 'Pas encore ouverte' : 'Close' ?></span>
        <?php elseif ($a['used'] < $a['max_attempts']): ?><a class="btn btn--small" href="<?= e(url('/espace/evaluations/' . $a['id'])) ?>">Commencer</a>
        <?php else: ?><span class="small muted">Tentatives épuisées</span><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">Aucune évaluation disponible.</td></tr><?php endif; ?>
  </tbody>
</table>
</section>
