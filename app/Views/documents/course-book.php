<?php
$chapterOf = fn (array $l) => $l['chapter_id'] ? (int) $l['chapter_id'] : 0;
$printed = fr_date(now());
?>
<div class="sheet book">
  <section class="book-cover">
    <div class="doc-brand"><?= svg_inline('emblem') ?><div><strong>PSDA</strong><small>Presidential Security &amp; Diplomatic Academy</small></div></div>
    <p class="k">Recueil de cours · Module <?= (int) $m['number'] ?></p>
    <h1><?= e($m['title']) ?></h1>
    <p class="book-lede"><?= e($m['summary']) ?></p>
    <?php if ($m['is_demo']): ?><p class="book-demo">Contenu de démonstration. Il illustre la plateforme et ne constitue pas le programme officiel de l'académie.</p><?php endif; ?>
    <p class="book-meta">Exemplaire personnel de <?= e($reader) ?> · édité le <?= e($printed) ?></p>
  </section>

  <?php if (lines($m['objectives'])): ?>
  <section class="book-sec">
    <h2>Objectifs du module</h2>
    <ul><?php foreach (lines($m['objectives']) as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul>
  </section>
  <?php endif; ?>

  <section class="book-sec book-toc">
    <h2>Sommaire</h2>
    <ol>
      <?php $chap = -1; foreach ($lessons as $i => $l): ?>
        <?php if ($chapterOf($l) !== $chap): $chap = $chapterOf($l); if ($chap): ?><li class="toc-chap"><?= e($l['chapter_title']) ?></li><?php endif; endif; ?>
        <li><a href="#l<?= (int) $l['id'] ?>"><?= $i + 1 ?>. <?= e($l['title']) ?></a> <span><?= e(LESSON_KINDS[$l['kind']] ?? '') ?> · <?= (int) $l['duration_minutes'] ?> min</span></li>
      <?php endforeach; ?>
    </ol>
  </section>

  <?php $chap = -1; foreach ($lessons as $i => $l): ?>
    <?php if ($chapterOf($l) !== $chap): $chap = $chapterOf($l); if ($chap): ?>
      <header class="book-chap"><span class="k">Chapitre</span><h2><?= e($l['chapter_title']) ?></h2><?php if ($l['chapter_summary']): ?><p><?= e($l['chapter_summary']) ?></p><?php endif; ?></header>
    <?php endif; endif; ?>
    <article class="book-lesson" id="l<?= (int) $l['id'] ?>">
      <p class="k"><?= $i + 1 ?> · <?= e(LESSON_KINDS[$l['kind']] ?? 'Leçon') ?> · <?= (int) $l['duration_minutes'] ?> min</p>
      <h3><?= e($l['title']) ?></h3>
      <?php if ($l['is_restricted']): ?><p class="book-note">Séance dispensée en présentiel, dans un cadre pédagogique contrôlé.<?= $m['restricted_note'] ? ' ' . e($m['restricted_note']) : '' ?></p><?php endif; ?>
      <div class="book-body"><?= $l['body'] /* Sanitised on save, as in the lesson view. */ ?></div>
      <?php if ($l['video_url'] || $l['file_path']): ?><p class="book-note">Cette leçon comporte <?= $l['video_url'] ? 'une vidéo' : '' ?><?= $l['video_url'] && $l['file_path'] ? ' et ' : '' ?><?= $l['file_path'] ? 'un document PDF' : '' ?> à consulter dans l'espace participant.</p><?php endif; ?>
    </article>
  <?php endforeach; ?>

  <p class="book-end">Exemplaire personnel de <?= e($reader) ?>, édité le <?= e($printed) ?>. Document strictement personnel, réservé à la formation de son destinataire. Toute diffusion est interdite. Les certificats PSDA attestent d'un parcours de formation ; ils ne constituent ni un diplôme d'État ni une habilitation.</p>
</div>
