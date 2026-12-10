<?php $deps = ['security' => 'Sécurité', 'protocol' => 'Protocole', 'joint' => 'Commun', 'general' => 'Tronc commun']; ?>
<div class="dhead">
  <div><span class="label">Programme</span><h1>Formations et modules</h1><p>Le contenu publié est visible des participants inscrits et à jour de leurs échéances.</p></div>
  <div class="dhead__actions"><button class="btn btn--small btn--solid" type="button" data-modal-open="new-module">Nouveau module</button></div>
</div>
<div class="cols">
  <?php foreach ($courses as $c): ?>
  <div class="c-4">
    <section class="panel <?= $c['department'] === 'protocol' ? 'panel--green' : ($c['department'] === 'security' ? 'panel--ink' : '') ?>">
      <div class="panel__head"><h2><?= e($c['title']) ?></h2><?= badge($c['status']) ?></div>
      <p class="small"><?= e($c['code']) ?> · <?= (int) $c['duration_months'] ?> mois · <?= e(money($c['price_per_quarter'])) ?> par trimestre · <?= (int) $c['learners'] ?> inscrit(s)</p>
      <ul class="list">
        <?php foreach ($c['modules'] as $m): ?><li><span>Module <?= (int) $m['number'] ?> · <?= e($m['title']) ?></span><span class="small muted"><?= $m['is_mandatory'] ? 'obligatoire' : 'optionnel' ?></span></li><?php endforeach; ?>
      </ul>
      <button class="btn btn--small <?= $c['department'] === 'joint' ? '' : 'btn--light' ?>" type="button" data-modal-open="course-<?= (int) $c['id'] ?>">Modifier</button>
    </section>
  </div>
  <dialog class="modal" id="course-<?= (int) $c['id'] ?>" aria-labelledby="course-h-<?= (int) $c['id'] ?>">
    <form method="post" action="<?= e(url('/admin/formations/' . $c['id'])) ?>">
      <?= csrf_field() ?>
      <div class="modal__head"><h2 class="h3" id="course-h-<?= (int) $c['id'] ?>"><?= e($c['title']) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
      <div class="modal__body form-grid">
        <div class="field span-2"><label for="ct-<?= (int) $c['id'] ?>">Intitulé</label><input id="ct-<?= (int) $c['id'] ?>" name="title" value="<?= e($c['title']) ?>" maxlength="190" required></div>
        <div class="field span-2"><label for="cs-<?= (int) $c['id'] ?>">Présentation</label><textarea id="cs-<?= (int) $c['id'] ?>" name="summary" maxlength="2000" required><?= e($c['summary']) ?></textarea></div>
        <div class="field"><label for="cst-<?= (int) $c['id'] ?>">Statut</label><select id="cst-<?= (int) $c['id'] ?>" name="status"><option value="published"<?= $c['status'] === 'published' ? ' selected' : '' ?>>Publiée</option><option value="draft"<?= $c['status'] === 'draft' ? ' selected' : '' ?>>Brouillon</option></select></div>
        <p class="field-hint span-2">Le tarif de <?= e(money($c['price_per_quarter'])) ?> par trimestre est fixé par la configuration de l'établissement.</p>
      </div>
      <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Enregistrer</button></div>
    </form>
  </dialog>
  <?php endforeach; ?>
</div>

<section class="panel table-wrap">
  <div class="panel__head"><h2>Modules</h2></div>
  <table class="table">
    <thead><tr><th>N°</th><th>Intitulé</th><th>Département</th><th>Volume</th><th>Formateur référent</th><th class="num">Chapitres</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($modules as $m): ?>
      <tr><td><?= (int) $m['number'] ?></td><td><strong><?= e($m['title']) ?></strong></td><td><?= e($deps[$m['department']] ?? $m['department']) ?></td><td><?= (int) $m['duration_hours'] ?> h · <?= (int) $m['duration_weeks'] ?> sem.</td><td><?= e($m['trainer'] ?? 'Non attribué') ?></td><td class="num"><?= (int) $m['lessons'] ?></td><td><?= badge($m['status']) ?></td><td class="num"><a class="btn btn--small" href="<?= e(url('/admin/modules/' . $m['id'])) ?>">Gérer</a></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>

<dialog class="modal modal--wide" id="new-module" aria-labelledby="new-module-h">
  <form method="post" action="<?= e(url('/admin/modules')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-module-h">Nouveau module</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><?= App\Core\View::partial('admin/_module-fields', ['m' => [], 'trainers' => $trainers]) ?></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Créer en brouillon</button></div>
  </form>
</dialog>
