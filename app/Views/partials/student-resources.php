<?php /** Documents attached to a module or lesson, for students. Expects $resources. */ if (!$resources) return; ?>
<section class="panel" id="documents">
  <div class="panel__head"><h2>Documents et ressources</h2></div>
  <ul class="list res-list">
    <?php foreach ($resources as $r): ?>
      <li><span><i class="fa-solid <?= $r['url'] ? 'fa-link' : ($r['mime'] === 'application/pdf' ? 'fa-file-pdf' : 'fa-file') ?>" aria-hidden="true"></i>
        <?php if ($r['url']): ?><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['title']) ?></a><?php else: ?><a href="<?= e(url('/espace/ressources/' . $r['id'])) ?>" data-no-transition<?= $r['is_downloadable'] ? ' download' : ' target="_blank" rel="noopener"' ?>><?= e($r['title']) ?></a><?php endif; ?>
        <?php if ($r['description']): ?><br><span class="small muted"><?= e($r['description']) ?></span><?php endif; ?></span>
        <span class="small muted"><?= $r['url'] ? 'Lien externe' : ($r['is_downloadable'] ? 'Téléchargeable' : 'Consultation en ligne') ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>
