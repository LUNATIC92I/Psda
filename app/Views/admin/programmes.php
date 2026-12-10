<?php $canProg = App\Core\Auth::can('programmes.manage'); $canMod = App\Core\Auth::can('courses.manage') && App\Services\Scope::all(); ?>
<div class="dhead">
  <div><span class="label">Programme</span><h1>Formations et modules</h1><p>Seuls les contenus validés puis publiés sont visibles des étudiants inscrits. Les éléments marqués Démo illustrent la plateforme et ne constituent pas le programme officiel.</p></div>
  <div class="dhead__actions">
    <?php if ($canMod): ?><button class="btn btn--small" type="button" data-modal-open="new-module">Nouveau module</button><?php endif; ?>
    <?php if ($canProg): ?><a class="btn btn--small btn--solid" href="<?= e(url('/admin/formations/nouvelle')) ?>">Nouvelle formation</a><?php endif; ?>
  </div>
</div>

<?php if (!$courses): ?>
  <section class="panel"><div class="empty">Aucune formation<?= App\Services\Scope::all() ? '' : ' ne vous est attribuée' ?>. <?php if ($canProg): ?><a href="<?= e(url('/admin/formations/nouvelle')) ?>">Créer la première formation</a>.<?php endif; ?></div></section>
<?php endif; ?>

<div class="cols">
  <?php foreach ($courses as $c): $k = $c['completeness']; ?>
  <div class="c-4">
    <section class="panel prog-card<?= $c['status'] === 'archived' ? ' is-archived' : '' ?>">
      <div class="panel__head"><h2><a href="<?= e(url('/admin/formations/' . $c['id'])) ?>"><?= e($c['title']) ?></a></h2><span class="row-actions"><?= demo_badge((int) $c['is_demo']) ?><?= workflow_badge($c['status']) ?></span></div>
      <p class="small"><?= e($c['code']) ?> · <?= e($deps[$c['department']] ?? $c['department']) ?> · <?= (int) $c['duration_months'] ?> mois<?= $c['total_hours'] ? ' · ' . (int) $c['total_hours'] . ' h' : '' ?> · <?= (int) $c['learners'] ?> inscrit(s)</p>
      <div class="compl compl--mini" aria-label="Complétude">
        <div class="compl__row"><span class="compl__l">Complétude</span><span class="compl__bar"><span style="width:<?= (int) $k['average'] ?>%"></span></span><span class="compl__v"><?= (int) $k['average'] ?> %</span></div>
      </div>
      <p class="small muted"><?= e($k['state']) ?> · <?= (int) $k['module_count'] ?> module(s) · <?= (int) $k['lesson_count'] ?> leçon(s)</p>
      <a class="btn btn--small" href="<?= e(url('/admin/formations/' . $c['id'])) ?>">Ouvrir la fiche</a>
    </section>
  </div>
  <?php endforeach; ?>
</div>

<section class="panel table-wrap">
  <div class="panel__head"><h2><?= App\Services\Scope::all() ? 'Modules' : 'Mes modules' ?></h2><span class="small muted"><?= count($modules) ?> module(s)</span></div>
  <table class="table">
    <thead><tr><th>N°</th><th>Intitulé</th><th>Formations</th><th>Volume</th><th>Formateur référent</th><th class="num">Chapitres</th><th class="num">Leçons</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($modules as $m): ?>
      <tr>
        <td><?= (int) $m['number'] ?></td>
        <td><strong><?= e($m['title']) ?></strong> <?= demo_badge((int) $m['is_demo']) ?></td>
        <td><?= e($m['courses'] ?: 'Non rattaché') ?></td>
        <td><?= (int) $m['duration_hours'] ?> h · <?= (int) $m['duration_weeks'] ?> sem.</td>
        <td><?= e($m['trainer'] ?? 'Non attribué') ?></td>
        <td class="num"><?= (int) $m['chapters'] ?></td>
        <td class="num"><?= (int) $m['lessons'] ?></td>
        <td><?= workflow_badge($m['status']) ?></td>
        <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/modules/' . $m['id'])) ?>">Gérer</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$modules): ?><tr><td colspan="9"><div class="empty">Aucun module<?= App\Services\Scope::all() ? '' : ' ne vous est attribué. La direction académique vous affecte aux modules que vous enseignez' ?>.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php if ($canMod): ?>
<dialog class="modal modal--wide" id="new-module" aria-labelledby="new-module-h">
  <form method="post" action="<?= e(url('/admin/modules')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-module-h">Nouveau module</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><?= App\Core\View::partial('admin/_module-fields', ['m' => [], 'trainers' => $trainers]) ?></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer en brouillon</button></div>
  </form>
</dialog>
<?php endif; ?>
