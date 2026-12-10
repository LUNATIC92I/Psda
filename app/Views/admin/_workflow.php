<?php
/**
 * Workflow panel: current state, allowed transitions, history.
 * Expects $entity, $row, $actions (from Workflow::available) and $history (from Workflow::history).
 */
$id = (int) $row['id'];
$needs = array_keys(array_filter(App\Services\Workflow::ACTIONS, fn ($a) => $a[3]));
$missing = in_array($row['status'], ['draft', 'preparing', 'validated'], true) ? App\Services\Workflow::missing($entity, $row) : [];
$verbs = ['created' => 'Création', 'updated' => 'Modification', 'prepare' => 'Mise en préparation', 'draft' => 'Retour en brouillon', 'submit' => 'Soumission à validation', 'changes' => 'Corrections demandées', 'reject' => 'Refus', 'validate' => 'Validation', 'reopen' => 'Réouverture', 'publish' => 'Publication', 'unpublish' => 'Dépublication', 'archive' => 'Archivage', 'restore' => 'Restauration', 'trainers' => 'Formateurs associés', 'module.attached' => 'Module rattaché', 'module.detached' => 'Module retiré', 'module.unit' => 'Unité du module', 'track.created' => 'Parcours ajouté', 'track.deleted' => 'Parcours supprimé', 'unit.created' => 'Unité ajoutée', 'unit.deleted' => 'Unité supprimée', 'moved' => 'Déplacement', 'adopt' => 'Adoption comme programme officiel', 'resource.added' => 'Ressource ajoutée', 'resource.deleted' => 'Ressource retirée', 'deleted' => 'Suppression'];
$fieldNames = ['title' => 'titre', 'summary' => 'présentation', 'description' => 'description', 'body' => 'contenu', 'objectives' => 'objectifs', 'programme' => 'programme', 'status' => 'statut', 'video_url' => 'vidéo', 'instructions' => 'consignes', 'chapter_id' => 'chapitre'];
?>
<section class="panel wf" id="validation">
  <div class="panel__head"><h2>Validation et publication</h2><?= workflow_badge($row['status']) ?></div>
  <ol class="wf-steps" aria-label="Étapes de validation">
    <?php foreach (['draft', 'preparing', 'pending', 'validated', 'published'] as $i => $st): $pos = array_search($row['status'], ['draft', 'preparing', 'pending', 'validated', 'published'], true); ?>
      <li class="<?= $pos !== false && $i < $pos ? 'is-done' : ($row['status'] === $st ? 'is-current' : '') ?>"><?= e(workflow_label($st)) ?></li>
    <?php endforeach; ?>
  </ol>
  <?php if ($row['status'] === 'archived'): ?><p class="small muted">Contenu archivé : il n'est plus proposé aux étudiants et reste consultable ici.</p><?php endif; ?>
  <?php if ($missing): ?><div class="note note--warn"><strong>Avant soumission ou publication :</strong> <?= e(implode(' ; ', $missing)) ?>.</div><?php endif; ?>
  <?php if (App\Services\Workflow::isLocked($row) && $row['status'] !== 'archived'): ?><p class="small muted">Contenu verrouillé pendant la validation et après publication. La direction académique peut le rouvrir pour modification.</p><?php endif; ?>
  <?php if ($actions): ?>
  <div class="wf-actions">
    <?php foreach ($actions as $action => $label): if (in_array($action, $needs, true)) continue; ?>
      <form method="post" action="<?= e(url('/admin/contenus/' . $entity . '/' . $id . '/' . $action)) ?>"<?= in_array($action, ['archive', 'unpublish'], true) ? ' data-confirm="' . e($label . ' : confirmer ?') . '"' : '' ?>>
        <?= csrf_field() ?><button class="btn btn--small<?= in_array($action, ['submit', 'validate', 'publish'], true) ? ' btn--solid' : '' ?>" type="submit"><?= e($label) ?></button>
      </form>
    <?php endforeach; ?>
  </div>
  <?php foreach ($actions as $action => $label): if (!in_array($action, $needs, true)) continue; ?>
    <details class="disclosure wf-comment">
      <summary><?= e($label) ?></summary>
      <form method="post" action="<?= e(url('/admin/contenus/' . $entity . '/' . $id . '/' . $action)) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="wf-<?= e($action) ?>-<?= $id ?>">Motif transmis à l'auteur</label><textarea id="wf-<?= e($action) ?>-<?= $id ?>" name="comment" rows="3" maxlength="2000" required></textarea></div>
        <button class="btn btn--small<?= $action === 'reject' ? ' btn--danger' : '' ?>" type="submit"><?= e($label) ?></button>
      </form>
    </details>
  <?php endforeach; ?>
  <?php endif; ?>
  <details class="disclosure wf-history">
    <summary>Historique des modifications <span class="small muted">(<?= count($history) ?>)</span></summary>
    <?php if (!$history): ?><p class="small muted">Aucun événement enregistré.</p><?php endif; ?>
    <ol class="wf-log">
      <?php foreach ($history as $h): $snap = $h['snapshot'] ? json_decode($h['snapshot'], true) : null; ?>
        <li>
          <span class="wf-log__when"><?= e(fr_date($h['created_at'], true)) ?></span>
          <span><strong><?= e($verbs[$h['action']] ?? $h['action']) ?></strong><?php if ($h['from_status'] !== $h['to_status'] && $h['to_status']): ?> · <?= e(workflow_label((string) $h['from_status'])) ?> vers <?= e(workflow_label($h['to_status'])) ?><?php endif; ?> · <?= e($h['who'] ?? 'Système') ?></span>
          <?php if ($h['comment']): ?><span class="wf-log__note"><?= e($h['comment']) ?></span><?php endif; ?>
          <?php if (!empty($snap['fields'])): ?><span class="small muted">Champs modifiés : <?= e(implode(', ', array_map(fn ($f) => $fieldNames[$f] ?? $f, $snap['fields']))) ?>. La version précédente est conservée.</span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </details>
</section>
