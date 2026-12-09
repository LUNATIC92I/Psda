<?php $types = ['text' => 'Texte', 'video' => 'Vidéo', 'pdf' => 'PDF']; $l = $edit ?? []; ?>
<div class="dhead">
  <div><span class="label">Module <?= (int) $m['number'] ?></span><h1><?= e($m['title']) ?></h1><p><?= count($lessons) ?> chapitre(s) · <?= (int) $m['duration_hours'] ?> heures</p></div>
  <div class="dhead__actions"><?= badge($m['status']) ?><a class="btn btn--small" href="<?= e(url('/formations/' . $m['slug'])) ?>" target="_blank" rel="noopener" data-no-transition>Fiche publique</a><a class="btn btn--small" href="<?= e(url('/admin/formations')) ?>">Retour</a></div>
</div>
<div class="cols">
  <div class="c-8">
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Chapitres</h2></div>
      <table class="table">
        <thead><tr><th>#</th><th>Titre</th><th>Format</th><th>Durée</th><th>Accès</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lessons as $i => $ls): ?>
          <tr<?= $edit && (int) $edit['id'] === (int) $ls['id'] ? ' class="is-current"' : '' ?>>
            <td><?= $i + 1 ?></td><td><?= e($ls['title']) ?></td><td><?= e($types[$ls['type']] ?? $ls['type']) ?></td><td><?= (int) $ls['duration_minutes'] ?> min</td>
            <td><?= $ls['is_restricted'] ? '<span class="badge badge--wait">Restreint</span>' : '<span class="small muted">Standard</span>' ?></td>
            <td><?= badge($ls['status']) ?></td>
            <td class="num"><div class="row-actions">
              <a class="icon-btn" href="<?= e(url('/admin/modules/' . $m['id'] . '?lecon=' . $ls['id'] . '#lecon')) ?>" aria-label="Modifier <?= e($ls['title']) ?>" title="Modifier"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
              <form class="inline-form" method="post" action="<?= e(url('/admin/lecons/' . $ls['id'] . '/supprimer')) ?>" data-confirm="Supprimer définitivement ce chapitre et la progression associée ?"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer <?= e($ls['title']) ?>" title="Supprimer"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$lessons): ?><tr><td colspan="7"><div class="empty">Aucun chapitre. Ajoutez le premier ci-contre.</div></td></tr><?php endif; ?>
        </tbody>
      </table>
    </section>
    <section class="panel">
      <details class="disclosure"<?= isset($GLOBALS['_errors']['objectives']) || isset($GLOBALS['_errors']['summary']) ? ' open' : '' ?>>
        <summary class="disclosure__big">Modifier la fiche du module <span class="small muted">objectifs, compétences, prérequis, supports, évaluation</span></summary>
        <form method="post" action="<?= e(url('/admin/modules/' . $m['id'])) ?>">
          <?= csrf_field() ?>
          <?= App\Core\View::partial('admin/_module-fields', ['m' => $m, 'trainers' => $trainers]) ?>
          <div class="row-actions" style="justify-content:space-between;margin-top:20px">
            <div class="field" style="min-width:200px"><label for="m-status">Statut</label><select id="m-status" name="status"><option value="published"<?= $m['status'] === 'published' ? ' selected' : '' ?>>Publié</option><option value="draft"<?= $m['status'] === 'draft' ? ' selected' : '' ?>>Brouillon</option></select></div>
            <button class="btn btn--small btn--solid" type="submit">Enregistrer la fiche</button>
          </div>
        </form>
      </details>
    </section>
  </div>
  <div class="c-4">
    <section class="panel" id="lecon">
      <div class="panel__head"><h2><?= $edit ? 'Modifier le chapitre' : 'Nouveau chapitre' ?></h2><?php if ($edit): ?><a class="small" href="<?= e(url('/admin/modules/' . $m['id'])) ?>">Annuler</a><?php endif; ?></div>
      <form method="post" action="<?= e(url($edit ? '/admin/lecons/' . $edit['id'] : '/admin/modules/' . $m['id'] . '/lecons')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field span-2"><label for="l-title">Titre</label><input id="l-title" name="title" value="<?= e($l['title'] ?? '') ?>" maxlength="190" required><?= field_error('title') ?></div>
          <div class="field"><label for="l-type">Format</label><select id="l-type" name="type"><option value="text"<?= ($l['type'] ?? '') === 'text' ? ' selected' : '' ?>>Texte</option><option value="video"<?= ($l['type'] ?? '') === 'video' ? ' selected' : '' ?>>Vidéo</option></select></div>
          <div class="field"><label for="l-dur">Durée (minutes)</label><input id="l-dur" type="number" min="5" max="600" name="duration_minutes" value="<?= (int) ($l['duration_minutes'] ?? 45) ?>" required></div>
          <div class="field span-2"><label for="l-video">Adresse de la vidéo (https)</label><input id="l-video" type="url" name="video_url" value="<?= e($l['video_url'] ?? '') ?>" placeholder="https://"><?= field_error('video_url') ?></div>
          <div class="field span-2"><label for="l-body">Contenu</label><textarea id="l-body" name="body" rows="10"><?= e($l['body'] ?? '') ?></textarea><p class="field-hint">HTML simple accepté : paragraphes, titres h2 à h4, listes, citations, tableaux, liens. Tout autre balisage et attribut est retiré à l'enregistrement.</p></div>
          <label class="check span-2"><input type="checkbox" name="is_restricted" value="1"<?= !empty($l['is_restricted']) ? ' checked' : '' ?>> Contenu opérationnel restreint, réservé aux participants admis</label>
          <div class="field"><label for="l-status">Statut</label><select id="l-status" name="status"><option value="published"<?= ($l['status'] ?? 'published') === 'published' ? ' selected' : '' ?>>Publié</option><option value="draft"<?= ($l['status'] ?? '') === 'draft' ? ' selected' : '' ?>>Brouillon</option></select></div>
        </div>
        <div class="row-actions" style="margin-top:20px"><button class="btn btn--small btn--solid" type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter le chapitre' ?></button></div>
      </form>
    </section>
  </div>
</div>
