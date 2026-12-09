<?php /** Vertical activity timeline. Expects $events from App\Services\ActivityFeed::recent(). */ ?>
<ol class="timeline<?= !empty($compact) ? ' timeline--compact' : '' ?>">
  <?php foreach ($events as $ev): ?>
  <li class="timeline__item timeline__item--<?= e($ev['kind']) ?>">
    <span class="timeline__dot" aria-hidden="true"><i class="<?= e($ev['icon']) ?>"></i></span>
    <a class="timeline__body" href="<?= e(url($ev['link'])) ?>">
      <span class="timeline__top"><strong><?= e($ev['title']) ?></strong><?= badge((string) $ev['status']) ?><?= !empty($ev['test']) ? ' <span class="badge badge--test">Test</span>' : '' ?></span>
      <span class="timeline__text"><?= e($ev['text']) ?></span>
      <time datetime="<?= e(str_replace(' ', 'T', (string) $ev['at'])) ?>Z" title="<?= e(fr_date($ev['at'], true)) ?>"><?= e(fr_ago($ev['at'])) ?></time>
    </a>
  </li>
  <?php endforeach; ?>
</ol>
