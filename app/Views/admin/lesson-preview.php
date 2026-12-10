<?php $embed = $l['video_url'] ? video_embed($l['video_url']) : null; ?>
<div class="preview-bar" role="status"><span><i class="fa-regular fa-eye" aria-hidden="true"></i> Aperçu : présentation telle que les étudiants la verront une fois publiée. Statut actuel : <?= e(workflow_label($l['status'])) ?>.</span><a class="btn btn--small" href="<?= e(url('/admin/lecons/' . $l['id'])) ?>">Retour à l'éditeur</a></div>
<div class="dhead">
  <div><span class="label">Module <?= (int) $l['module_number'] ?><?= $l['chapter_title'] ? ' · ' . e($l['chapter_title']) : '' ?></span><h1><?= e($l['title']) ?></h1><p><?= e(LESSON_KINDS[$l['kind']] ?? $l['kind']) ?> · <?= (int) $l['duration_minutes'] ?> minutes</p></div>
</div>
<section class="panel">
  <?php if ($l['is_restricted']): ?><div class="restricted"><strong>Diffusion restreinte.</strong> <?= e($l['restricted_note'] ?: 'Contenu réservé aux participants admis, consulté en environnement pédagogique contrôlé.') ?></div><?php endif; ?>
  <?php if ($embed): ?><div class="video-frame"><iframe src="<?= e($embed) ?>" title="<?= e($l['title']) ?>" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
  <?php elseif ($l['video_url']): ?><p><a class="btn btn--small" href="<?= e($l['video_url']) ?>" target="_blank" rel="noopener noreferrer">Ouvrir la vidéo</a></p><?php endif; ?>
  <div class="lesson-body prose"><?= $l['body'] ?: '<p class="muted">Aucun texte rédigé.</p>' ?></div>
  <?php if ($l['file_path']): ?><p><a class="btn btn--small" href="<?= e(url('/admin/lecons/' . $l['id'] . '/fichier')) ?>" data-no-transition><i class="fa-regular fa-file-pdf" aria-hidden="true"></i> Support PDF</a></p><?php endif; ?>
  <?php if ($resources): ?><h2 class="h4">Documents</h2><ul class="list"><?php foreach ($resources as $r): ?><li><span><?= e($r['title']) ?></span><span class="small muted"><?= $r['url'] ? 'Lien externe' : ($r['is_downloadable'] ? 'Téléchargeable' : 'Consultation seule') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</section>
