<?php
$video = null;
if ($lesson['type'] === 'video' && $lesson['video_url']) {
    if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/)([A-Za-z0-9_-]{11})~', $lesson['video_url'], $mm)) {
        $video = 'https://www.youtube-nocookie.com/embed/' . $mm[1];
    } elseif (preg_match('~vimeo\.com/(\d+)~', $lesson['video_url'], $mm)) {
        $video = 'https://player.vimeo.com/video/' . $mm[1];
    }
}
?>
<div class="dhead">
  <div><a class="small" href="<?= e(url('/espace/modules/' . $lesson['module_slug'])) ?>">Module <?= (int) $lesson['module_number'] ?> · <?= e($lesson['module_title']) ?></a><h1><?= e($lesson['title']) ?></h1><p><?= (int) $lesson['duration_minutes'] ?> minutes</p></div>
  <div style="min-width:220px"><span class="small muted">Module : <span data-progress-value><?= (int) $progress ?> %</span></span><div class="progress progress--lg" style="margin-top:8px"><span data-progress-bar="<?= (int) $progress ?>"></span></div></div>
</div>
<div class="cols">
  <article class="panel c-8">
    <?php if ($lesson['is_restricted']): ?>
      <div class="restricted"><i class="fa-solid fa-building-columns"></i><span><strong>Contenu réservé à l'enseignement en présentiel.</strong> Les aspects opérationnels de ce chapitre sont traités uniquement en séance encadrée par un formateur habilité, dans un environnement pédagogique contrôlé. Consultez le calendrier pour la date de la séance.</span></div>
    <?php endif; ?>
    <div class="lesson-body"><?= $lesson['body'] /* Trusted HTML authored by pedagogical staff (sanitised on save). */ ?></div>
    <?php if ($video): ?><div class="video-frame"><iframe src="<?= e($video) ?>" title="<?= e($lesson['title']) ?>" loading="lazy" allow="fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"></iframe></div><?php endif; ?>
    <?php if ($lesson['file_path']): ?><p><a class="btn btn--small" href="<?= e(url('/espace/lecons/' . $lesson['id'] . '/fichier')) ?>" data-no-transition target="_blank" rel="noopener"><i class="fa-regular fa-file-pdf"></i> Ouvrir le support PDF</a></p><?php endif; ?>
    <div class="form-nav">
      <?php if ($prev): ?><a class="btn btn--small" href="<?= e(url('/espace/lecons/' . $prev['id'])) ?>">Chapitre précédent</a><?php else: ?><span></span><?php endif; ?>
      <?php if ($done): ?><span class="badge badge--ok">Chapitre terminé</span><?php else: ?><button class="btn btn--small btn--bronze" type="button" data-complete-lesson="<?= e(url('/espace/lecons/' . $lesson['id'] . '/terminer')) ?>">Marquer comme terminé</button><?php endif; ?>
      <?php if ($next): ?><a class="btn btn--small btn--solid" href="<?= e(url('/espace/lecons/' . $next['id'])) ?>">Chapitre suivant</a><?php else: ?><a class="btn btn--small btn--solid" href="<?= e(url('/espace/modules/' . $lesson['module_slug'])) ?>">Retour au module</a><?php endif; ?>
    </div>
  </article>
  <aside class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Sommaire</h2></div>
      <ol class="lesson-nav">
        <?php foreach ($siblings as $s): ?>
        <li class="<?= $s['completed_at'] ? 'done' : '' ?>"><a class="<?= (int) $s['id'] === (int) $lesson['id'] ? 'is-current' : '' ?>" href="<?= e(url('/espace/lecons/' . $s['id'])) ?>"><i class="<?= $s['completed_at'] ? 'fa-solid fa-check' : 'fa-regular fa-circle' ?>"></i><?= e($s['title']) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </aside>
</div>
