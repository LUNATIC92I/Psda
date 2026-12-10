<?php $video = video_embed($lesson['video_url']); ?>
<div class="dhead">
  <div><a class="small" href="<?= e(url('/espace/modules/' . $lesson['module_slug'])) ?>">Module <?= (int) $lesson['module_number'] ?> · <?= e($lesson['module_title']) ?></a><?php if ($lesson['chapter_title']): ?><span class="label label--block"><?= e($lesson['chapter_title']) ?></span><?php endif; ?><h1><?= e($lesson['title']) ?></h1><p><?= (int) $lesson['duration_minutes'] ?> minutes</p></div>
  <div style="min-width:220px"><span class="small muted">Module : <span data-progress-value><?= (int) $progress ?> %</span></span><div class="progress progress--lg" style="margin-top:8px"><span data-progress-bar="<?= (int) $progress ?>"></span></div></div>
</div>
<?php if ($lesson['module_demo']): ?><div class="alert alert--test demo-note"><strong>Contenu de démonstration.</strong> Il illustre la plateforme et ne constitue pas le programme officiel de l'académie.</div><?php endif; ?>
<div class="cols">
  <article class="panel c-8">
    <?php if ($lesson['is_restricted']): ?>
      <div class="restricted"><i class="fa-solid fa-building-columns"></i><span><strong>Contenu réservé à l'enseignement en présentiel.</strong> Les aspects opérationnels de ce chapitre sont traités uniquement en séance encadrée par un formateur habilité, dans un environnement pédagogique contrôlé. Consultez le calendrier pour la date de la séance.</span></div>
    <?php endif; ?>
    <div class="lesson-body"><?= $lesson['body'] /* Trusted HTML authored by pedagogical staff (sanitised on save). */ ?></div>
    <?php if (!$video && $lesson['video_url']): ?><p><a class="btn btn--small" href="<?= e($lesson['video_url']) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-play"></i> Ouvrir la vidéo</a></p><?php endif; ?>
    <?php if ($video): ?><div class="video-frame"><iframe src="<?= e($video) ?>" title="<?= e($lesson['title']) ?>" loading="lazy" allow="fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin"></iframe></div><?php endif; ?>
    <?php if ($lesson['file_path']): ?><p><a class="btn btn--small" href="<?= e(url('/espace/lecons/' . $lesson['id'] . '/fichier')) ?>" data-no-transition target="_blank" rel="noopener"><i class="fa-regular fa-file-pdf"></i> Ouvrir le support PDF</a></p><?php endif; ?>
    <div class="form-nav">
      <?php if ($prev): ?><a class="btn btn--small" href="<?= e(url('/espace/lecons/' . $prev['id'])) ?>">Leçon précédente</a><?php else: ?><span></span><?php endif; ?>
      <?php if ($done): ?><span class="badge badge--ok">Leçon terminée</span><?php else: ?><button class="btn btn--small btn--bronze" type="button" data-complete-lesson="<?= e(url('/espace/lecons/' . $lesson['id'] . '/terminer')) ?>">Marquer comme terminé</button><?php endif; ?>
      <?php if ($next): ?><a class="btn btn--small btn--solid" href="<?= e(url('/espace/lecons/' . $next['id'])) ?>">Leçon suivante</a><?php else: ?><a class="btn btn--small btn--solid" href="<?= e(url('/espace/modules/' . $lesson['module_slug'])) ?>">Retour au module</a><?php endif; ?>
    </div>
    <?= App\Core\View::partial('partials/student-resources', ['resources' => $resources]) ?>
  </article>
  <aside class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Sommaire</h2></div>
      <ol class="lesson-nav">
        <?php $chap = false; foreach ($siblings as $s): ?>
        <?php if ($s['chapter_id'] && $s['chapter_id'] !== $chap): $chap = $s['chapter_id']; ?><li class="lesson-nav__chap"><?= e($s['chapter_title']) ?></li><?php endif; ?>
        <li class="<?= $s['completed_at'] ? 'done' : '' ?>"><a class="<?= (int) $s['id'] === (int) $lesson['id'] ? 'is-current' : '' ?>" href="<?= e(url('/espace/lecons/' . $s['id'])) ?>"><i class="<?= $s['completed_at'] ? 'fa-solid fa-check' : 'fa-regular fa-circle' ?>"></i><?= e($s['title']) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </aside>
</div>
