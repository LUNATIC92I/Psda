<?php
$mid = (int) $m['id'];
$total = array_sum(array_map('count', $byChapter));
$loose = $byChapter[0] ?? [];
$lessonRow = function (array $ls, int $i, int $n) use ($canAuthor) {
    ob_start(); ?>
    <li class="lrow">
      <span class="lrow__main"><a href="<?= e(url('/admin/lecons/' . $ls['id'])) ?>"><strong><?= e($ls['title']) ?></strong></a>
        <span class="small muted"><?= e(LESSON_KINDS[$ls['kind']] ?? $ls['kind']) ?> · <?= (int) $ls['duration_minutes'] ?> min<?= $ls['video_url'] ? ' · vidéo' : '' ?><?= $ls['file_path'] ? ' · PDF' : '' ?><?= (int) $ls['readers'] ? ' · ' . (int) $ls['readers'] . ' lecture(s)' : '' ?></span>
        <?= $ls['is_restricted'] ? '<span class="badge badge--wait">Restreint</span>' : '' ?><?= workflow_badge($ls['status']) ?></span>
      <span class="row-actions">
        <a class="icon-btn" href="<?= e(url('/admin/lecons/' . $ls['id'] . '/apercu')) ?>" aria-label="Aperçu de <?= e($ls['title']) ?>" title="Aperçu"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>
        <?php if ($canAuthor): ?>
        <form class="inline-form" method="post" action="<?= e(url('/admin/lecons/' . $ls['id'] . '/deplacer')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="icon-btn" type="submit" aria-label="Monter <?= e($ls['title']) ?>" title="Monter"<?= $i === 0 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button></form>
        <form class="inline-form" method="post" action="<?= e(url('/admin/lecons/' . $ls['id'] . '/deplacer')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="icon-btn" type="submit" aria-label="Descendre <?= e($ls['title']) ?>" title="Descendre"<?= $i === $n - 1 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button></form>
        <?php endif; ?>
        <a class="icon-btn" href="<?= e(url('/admin/lecons/' . $ls['id'])) ?>" aria-label="Modifier <?= e($ls['title']) ?>" title="Ouvrir l'éditeur"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
      </span>
    </li>
    <?php return ob_get_clean();
};
?>
<div class="dhead">
  <div><span class="label">Module <?= (int) $m['number'] ?><?= $courses ? ' · ' . e(implode(', ', array_column($courses, 'code'))) : '' ?></span><h1><?= e($m['title']) ?></h1><p><?= count($chapters) ?> chapitre(s) · <?= $total ?> leçon(s) · <?= (int) $m['duration_hours'] ?> heures · <?= count($assessments) ?> évaluation(s)</p></div>
  <div class="dhead__actions"><?= demo_badge((int) $m['is_demo']) ?><?= workflow_badge($m['status']) ?><a class="btn btn--small" href="<?= e(url('/admin/formations')) ?>">Retour</a></div>
</div>
<?php if ($m['is_demo']): ?><div class="alert alert--test demo-note"><strong>Module de démonstration.</strong> Ce contenu illustre la plateforme et ne constitue pas le programme officiel de l'académie.</div><?php endif; ?>

<div class="cols">
  <div class="c-8">
    <section class="panel" id="contenu">
      <div class="panel__head"><h2>Chapitres et leçons</h2>
        <?php if ($canAuthor && $m['status'] !== 'archived'): ?><span class="row-actions"><button class="btn btn--small" type="button" data-modal-open="new-chapter">Nouveau chapitre</button><button class="btn btn--small btn--solid" type="button" data-modal-open="new-lesson">Nouvelle leçon</button></span><?php endif; ?>
      </div>
      <?php if (!$chapters && !$loose): ?><div class="empty">Aucun contenu. Créez un premier chapitre puis ses leçons.</div><?php endif; ?>
      <?php foreach ($chapters as $ci => $ch): $ls = $byChapter[(int) $ch['id']] ?? []; ?>
        <article class="chap" id="chapitre-<?= (int) $ch['id'] ?>">
          <header class="chap__head">
            <div><span class="chap__n">Chapitre <?= $ci + 1 ?></span><h3><?= e($ch['title']) ?></h3><?php if ($ch['summary']): ?><p class="small muted"><?= e($ch['summary']) ?></p><?php endif; ?></div>
            <div class="row-actions"><?= demo_badge((int) $ch['is_demo']) ?><?= workflow_badge($ch['status']) ?>
              <?php if ($canAuthor): ?>
              <form class="inline-form" method="post" action="<?= e(url('/admin/chapitres/' . $ch['id'] . '/deplacer')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="icon-btn" type="submit" aria-label="Monter le chapitre" title="Monter"<?= $ci === 0 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button></form>
              <form class="inline-form" method="post" action="<?= e(url('/admin/chapitres/' . $ch['id'] . '/deplacer')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="icon-btn" type="submit" aria-label="Descendre le chapitre" title="Descendre"<?= $ci === count($chapters) - 1 ? ' disabled' : '' ?>><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button></form>
              <?php endif; ?>
            </div>
          </header>
          <ul class="lrows"><?php foreach ($ls as $i => $l) { echo $lessonRow($l, $i, count($ls)); } ?><?php if (!$ls): ?><li class="small muted">Aucune leçon dans ce chapitre.</li><?php endif; ?></ul>
          <details class="disclosure chap__tools">
            <summary>Gérer le chapitre</summary>
            <?php if (!$ch['locked'] && $canAuthor): ?>
            <form method="post" action="<?= e(url('/admin/chapitres/' . $ch['id'])) ?>"><?= csrf_field() ?>
              <div class="form-grid">
                <div class="field span-2"><label for="ch-t-<?= (int) $ch['id'] ?>">Titre</label><input id="ch-t-<?= (int) $ch['id'] ?>" name="title" value="<?= e($ch['title']) ?>" maxlength="190" required></div>
                <div class="field span-2"><label for="ch-s-<?= (int) $ch['id'] ?>">Résumé</label><textarea id="ch-s-<?= (int) $ch['id'] ?>" name="summary" rows="2" maxlength="2000"><?= e($ch['summary'] ?? '') ?></textarea></div>
              </div>
              <div class="row-actions"><button class="btn btn--small" type="submit">Enregistrer</button></div>
            </form>
            <form method="post" action="<?= e(url('/admin/chapitres/' . $ch['id'] . '/supprimer')) ?>" data-confirm="Supprimer le chapitre « <?= e($ch['title']) ?> » ? Ses leçons sont conservées hors chapitre."><?= csrf_field() ?><button class="btn btn--small btn--danger" type="submit">Supprimer le chapitre</button></form>
            <?php elseif ($ch['locked']): ?><p class="small muted">Chapitre verrouillé : en validation ou publié.</p><?php endif; ?>
            <?php if ($ch['actions']): ?>
            <div class="wf-actions">
              <?php foreach ($ch['actions'] as $action => $label): $needs = App\Services\Workflow::ACTIONS[$action][3]; ?>
                <form method="post" action="<?= e(url('/admin/contenus/chapter/' . $ch['id'] . '/' . $action)) ?>"<?= $needs ? ' class="wf-inline"' : '' ?>><?= csrf_field() ?>
                  <?php if ($needs): ?><label class="sr-only" for="chc-<?= e($action) ?>-<?= (int) $ch['id'] ?>">Motif</label><input id="chc-<?= e($action) ?>-<?= (int) $ch['id'] ?>" name="comment" placeholder="Motif transmis à l'auteur" required maxlength="2000"><?php endif; ?>
                  <button class="btn btn--small<?= in_array($action, ['submit', 'validate', 'publish'], true) ? ' btn--solid' : '' ?>" type="submit"><?= e($label) ?></button>
                </form>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </details>
        </article>
      <?php endforeach; ?>
      <?php if ($loose): ?>
        <article class="chap chap--loose" id="hors-chapitre">
          <header class="chap__head"><div><span class="chap__n">Hors chapitre</span><h3>Leçons à classer</h3><p class="small muted">Rattachez-les à un chapitre depuis l'éditeur de leçon.</p></div></header>
          <ul class="lrows"><?php foreach ($loose as $i => $l) { echo $lessonRow($l, $i, count($loose)); } ?></ul>
        </article>
      <?php endif; ?>
    </section>

    <section class="panel table-wrap">
      <div class="panel__head"><h2>Évaluations du module</h2><?php if (App\Core\Auth::can('assessments.manage')): ?><a class="btn btn--small" href="<?= e(url('/admin/evaluations?module=' . $mid)) ?>">Gérer les évaluations</a><?php endif; ?></div>
      <table class="table">
        <thead><tr><th>Évaluation</th><th>Type</th><th class="num">Questions</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach ($assessments as $a): ?><tr><td><?= App\Core\Auth::can('assessments.manage') ? '<a href="' . e(url('/admin/evaluations/' . $a['id'])) . '">' . e($a['title']) . '</a>' : e($a['title']) ?></td><td><?= e(ASSESSMENT_KINDS[$a['kind']] ?? $a['kind']) ?></td><td class="num"><?= (int) $a['questions'] ?></td><td><?= workflow_badge($a['status']) ?></td></tr><?php endforeach; ?>
          <?php if (!$assessments): ?><tr><td colspan="4"><div class="empty">Aucune évaluation configurée.</div></td></tr><?php endif; ?>
        </tbody>
      </table>
    </section>

    <section class="panel">
      <details class="disclosure"<?= !empty($GLOBALS['_errors']) ? ' open' : '' ?>>
        <summary class="disclosure__big">Fiche du module <span class="small muted">objectifs, compétences, prérequis, formateurs</span></summary>
        <form method="post" action="<?= e(url('/admin/modules/' . $mid)) ?>" data-validate>
          <?= csrf_field() ?>
          <?= App\Core\View::partial('admin/_module-fields', ['m' => $m, 'trainers' => $trainers, 'units' => $units, 'coTrainers' => $coTrainers, 'canAssign' => $canAssign, 'disabled' => !$canEdit]) ?>
          <?php if ($canEdit): ?><div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Enregistrer la fiche</button></div><?php endif; ?>
        </form>
      </details>
    </section>

    <?= App\Core\View::partial('admin/_resources', ['ownerType' => 'module', 'ownerId' => $mid, 'resources' => $resources, 'canEdit' => $canEdit]) ?>
  </div>
  <div class="c-4">
    <?= App\Core\View::partial('admin/_workflow', ['entity' => 'module', 'row' => $m, 'actions' => $actions, 'history' => $history]) ?>
    <section class="panel">
      <div class="panel__head"><h2>Visibilité étudiante</h2></div>
      <p class="small">Un étudiant inscrit à la formation voit une leçon seulement si le module, son chapitre et la leçon elle-même sont publiés.</p>
      <?php if ($courses): ?><ul class="list"><?php foreach ($courses as $c): ?><li><a href="<?= e(url('/admin/formations/' . $c['id'])) ?>"><?= e($c['title']) ?></a></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Module rattaché à aucune formation : il n'est visible d'aucun étudiant.</p><?php endif; ?>
    </section>
  </div>
</div>

<?php if ($canAuthor): ?>
<dialog class="modal" id="new-chapter" aria-labelledby="new-chapter-h">
  <form method="post" action="<?= e(url('/admin/modules/' . $mid . '/chapitres')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-chapter-h">Nouveau chapitre</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field span-2"><label for="nc-t">Titre</label><input id="nc-t" name="title" maxlength="190" required></div>
      <div class="field span-2"><label for="nc-s">Résumé (facultatif)</label><textarea id="nc-s" name="summary" rows="3" maxlength="2000"></textarea></div>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer en brouillon</button></div>
  </form>
</dialog>
<dialog class="modal" id="new-lesson" aria-labelledby="new-lesson-h">
  <form method="post" action="<?= e(url('/admin/modules/' . $mid . '/lecons')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-lesson-h">Nouvelle leçon</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field span-2"><label for="nl-t">Titre</label><input id="nl-t" name="title" maxlength="190" required></div>
      <div class="field"><label for="nl-k">Nature</label><select id="nl-k" name="kind"><?php foreach (LESSON_KINDS as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="nl-c">Chapitre</label><select id="nl-c" name="chapter_id"><option value="">Hors chapitre</option><?php foreach ($chapters as $ch): ?><option value="<?= (int) $ch['id'] ?>"><?= e($ch['title']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer et rédiger</button></div>
  </form>
</dialog>
<?php endif; ?>
