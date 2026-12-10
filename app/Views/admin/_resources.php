<?php
/**
 * Pedagogical documents and complementary resources attached to a content item.
 * Expects $ownerType, $ownerId, $resources, $canEdit.
 */
$kinds = ['document' => 'Document pédagogique', 'resource' => 'Ressource complémentaire', 'link' => 'Lien externe'];
$back = $_SERVER['REQUEST_URI'] ?? '/admin';
?>
<section class="panel" id="ressources">
  <div class="panel__head"><h2>Documents et ressources</h2><span class="small muted"><?= count($resources) ?> élément(s)</span></div>
  <?php if ($resources): ?>
  <ul class="list res-list">
    <?php foreach ($resources as $r): ?>
      <li>
        <span><i class="fa-solid <?= $r['url'] ? 'fa-link' : ($r['mime'] === 'application/pdf' ? 'fa-file-pdf' : 'fa-file') ?>" aria-hidden="true"></i>
          <?php if ($r['url']): ?><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['title']) ?></a><?php else: ?><a href="<?= e(url('/admin/ressources/' . $r['id'])) ?>" data-no-transition><?= e($r['title']) ?></a><?php endif; ?>
          <span class="small muted"> · <?= e($kinds[$r['kind']] ?? $r['kind']) ?><?= $r['size'] ? ' · ' . number_format($r['size'] / 1024, 0, ',', ' ') . ' Ko' : '' ?><?= $r['is_downloadable'] ? '' : ' · consultation seule' ?></span><?= demo_badge((int) $r['is_demo']) ?>
          <?php if ($r['description']): ?><br><span class="small"><?= e($r['description']) ?></span><?php endif; ?>
        </span>
        <?php if ($canEdit): ?>
        <form class="inline-form" method="post" action="<?= e(url('/admin/ressources/' . $r['id'] . '/supprimer')) ?>" data-confirm="Retirer « <?= e($r['title']) ?> » ? Le fichier sera supprimé du serveur."><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>"><button class="icon-btn" type="submit" aria-label="Retirer <?= e($r['title']) ?>" title="Retirer"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button></form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?><p class="small muted">Aucun document rattaché.</p><?php endif; ?>
  <?php if ($canEdit): ?>
  <details class="disclosure">
    <summary>Ajouter un document ou un lien</summary>
    <form method="post" action="<?= e(url('/admin/ressources')) ?>" enctype="multipart/form-data" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="owner_type" value="<?= e($ownerType) ?>"><input type="hidden" name="owner_id" value="<?= (int) $ownerId ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
      <div class="form-grid">
        <div class="field span-2"><label for="rs-t-<?= e($ownerType . $ownerId) ?>">Titre</label><input id="rs-t-<?= e($ownerType . $ownerId) ?>" name="title" maxlength="190" required></div>
        <div class="field"><label for="rs-k-<?= e($ownerType . $ownerId) ?>">Nature</label><select id="rs-k-<?= e($ownerType . $ownerId) ?>" name="kind"><option value="document">Document pédagogique</option><option value="resource">Ressource complémentaire</option><option value="link">Lien externe</option></select></div>
        <label class="check"><input type="checkbox" name="is_downloadable" value="1" checked> Téléchargeable par les étudiants</label>
        <div class="field span-2"><label for="rs-f-<?= e($ownerType . $ownerId) ?>">Fichier (PDF, Word, Excel, PowerPoint, image ; 20 Mo maximum)</label><input id="rs-f-<?= e($ownerType . $ownerId) ?>" type="file" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp"></div>
        <div class="field span-2"><label for="rs-u-<?= e($ownerType . $ownerId) ?>">Ou adresse du lien (https)</label><input id="rs-u-<?= e($ownerType . $ownerId) ?>" type="url" name="url" placeholder="https://"></div>
        <div class="field span-2"><label for="rs-d-<?= e($ownerType . $ownerId) ?>">Description (facultatif)</label><input id="rs-d-<?= e($ownerType . $ownerId) ?>" name="description" maxlength="500"></div>
      </div>
      <div class="row-actions" style="margin-top:14px"><button class="btn btn--small btn--solid" type="submit">Ajouter</button></div>
    </form>
  </details>
  <?php endif; ?>
</section>
