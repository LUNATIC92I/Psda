<div class="dhead">
  <div><span class="label">Pédagogie</span><h1>Évaluations</h1><p>Questionnaires notés automatiquement. Une évaluation publiée est obligatoire pour la certification du module.</p></div>
  <div class="dhead__actions"><?php if (App\Core\Auth::can('exports.run')): ?><a class="btn btn--small" href="<?= e(url('/admin/export/resultats?format=xlsx')) ?>" data-no-transition>Exporter les résultats</a><?php endif; ?><button class="btn btn--small btn--solid" type="button" data-modal-open="new-assessment">Nouvelle évaluation</button></div>
</div>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Module</th><th>Évaluation</th><th class="num">Questions</th><th class="num">Seuil</th><th class="num">Durée</th><th class="num">Copies</th><th class="num">Moyenne</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr><td><?= (int) $a['number'] ?> · <?= e($a['module']) ?></td><td><strong><?= e($a['title']) ?></strong></td><td class="num"><?= (int) $a['questions'] ?></td><td class="num"><?= (int) $a['pass_mark'] ?> %</td><td class="num"><?= (int) $a['duration_minutes'] ?> min</td><td class="num"><?= (int) $a['attempts'] ?></td><td class="num"><?= $a['avg_percent'] !== null ? e(number_format((float) $a['avg_percent'], 1, ',', ' ')) . ' %' : '' ?></td><td><?= badge($a['status']) ?></td><td class="num"><a class="btn btn--small" href="<?= e(url('/admin/evaluations/' . $a['id'])) ?>">Gérer</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9"><div class="empty">Aucune évaluation.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<dialog class="modal" id="new-assessment" aria-labelledby="new-assessment-h">
  <form method="post" action="<?= e(url('/admin/evaluations')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-assessment-h">Nouvelle évaluation</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><?= App\Core\View::partial('admin/_assessment-fields', ['a' => [], 'modules' => $modules]) ?></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer</button></div>
  </form>
</dialog>
