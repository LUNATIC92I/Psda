<?php $window = function (array $a): string {
    if ($a['opens_at'] && $a['opens_at'] > now()) return 'ouvre le ' . fr_date($a['opens_at'], true);
    if ($a['closes_at'] && $a['closes_at'] < now()) return 'close';
    return $a['closes_at'] ? 'jusqu\'au ' . fr_date($a['closes_at'], true) : 'sans limite';
}; ?>
<div class="dhead">
  <div><span class="label">Pédagogie</span><h1>Évaluations</h1><p>QCM corrigés automatiquement ; questions ouvertes, études de cas et exercices pratiques corrigés par le formateur. Une évaluation n'est proposée aux étudiants qu'après validation et publication.</p></div>
  <div class="dhead__actions"><?php if (App\Core\Auth::can('exports.run')): ?><a class="btn btn--small" href="<?= e(url('/admin/export/resultats?format=xlsx')) ?>" data-no-transition>Exporter les résultats</a><?php endif; ?><?php if ($modules): ?><button class="btn btn--small btn--solid" type="button" data-modal-open="new-assessment">Nouvelle évaluation</button><?php endif; ?></div>
</div>
<section class="panel table-wrap">
  <div class="panel__head"><h2><?= $module ? 'Évaluations du module' : 'Toutes les évaluations' ?></h2>
    <form class="inline-form" method="get"><label class="sr-only" for="ev-m">Module</label><select id="ev-m" name="module" data-autosubmit><option value="">Tous les modules</option><?php foreach ($modules as $md): ?><option value="<?= (int) $md['id'] ?>"<?= $module === (int) $md['id'] ? ' selected' : '' ?>>Module <?= (int) $md['number'] ?> · <?= e($md['title']) ?></option><?php endforeach; ?></select><noscript><button class="btn btn--small" type="submit">Filtrer</button></noscript></form>
  </div>
  <table class="table">
    <thead><tr><th>Module</th><th>Évaluation</th><th>Type</th><th class="num">Questions</th><th>Fenêtre</th><th class="num">Copies</th><th class="num">À corriger</th><th class="num">Moyenne</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td><?= (int) $a['number'] ?> · <?= e($a['module']) ?></td>
        <td><strong><?= e($a['title']) ?></strong> <?= demo_badge((int) $a['is_demo']) ?><br><span class="small muted">seuil <?= (int) $a['pass_mark'] ?> % · <?= (int) $a['duration_minutes'] ?> min · sur <?= (int) $a['grading_scale'] ?></span></td>
        <td><?= e(ASSESSMENT_KINDS[$a['kind']] ?? $a['kind']) ?></td>
        <td class="num"><?= (int) $a['questions'] ?></td>
        <td class="small"><?= e($window($a)) ?></td>
        <td class="num"><?= (int) $a['attempts'] ?></td>
        <td class="num"><?= (int) $a['to_grade'] ? '<a href="' . e(url('/admin/corrections')) . '"><strong>' . (int) $a['to_grade'] . '</strong></a>' : '0' ?></td>
        <td class="num"><?= $a['avg_percent'] !== null ? e(number_format((float) $a['avg_percent'], 1, ',', ' ')) . ' %' : '' ?></td>
        <td><?= workflow_badge($a['status']) ?></td>
        <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/evaluations/' . $a['id'])) ?>">Gérer</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10"><div class="empty">Aucune évaluation.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php if ($modules): ?>
<dialog class="modal modal--wide" id="new-assessment" aria-labelledby="new-assessment-h"<?= !empty($GLOBALS['_errors']) ? ' data-open' : '' ?>>
  <form method="post" action="<?= e(url('/admin/evaluations')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-assessment-h">Nouvelle évaluation</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><?= App\Core\View::partial('admin/_assessment-fields', ['a' => [], 'modules' => $modules]) ?></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer en brouillon</button></div>
  </form>
</dialog>
<?php endif; ?>
