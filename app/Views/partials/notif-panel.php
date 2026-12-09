<?php
/** Sliding notification panel of the connected areas. Participants see their notifications, staff members what is waiting for them. */
use App\Services\ActivityFeed;
$isStudent = $isStudent ?? false;
?>
<aside class="npanel" id="npanel" role="dialog" aria-modal="true" aria-labelledby="npanel-title" hidden>
  <div class="npanel__head">
    <div>
      <span class="label"><?= $isStudent ? 'Espace participant' : 'Centre d\'activité' ?></span>
      <h2 id="npanel-title"><?= $isStudent ? 'Notifications' : 'À traiter' ?></h2>
    </div>
    <button class="icon-btn" type="button" data-npanel-close aria-label="Fermer le panneau"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
  </div>
  <div class="npanel__body">
  <?php if ($isStudent): $items = ActivityFeed::notifications((int) $u['id'], 8); ?>
    <?php if (!$items): ?>
      <p class="npanel__empty"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i>Aucune notification pour le moment.</p>
    <?php endif; ?>
    <ul class="nlist">
      <?php foreach ($items as $n): ?>
      <li class="nitem<?= $n['read_at'] ? '' : ' is-unread' ?>" data-notification>
        <span class="nitem__icon" aria-hidden="true"><i class="<?= e(match ($n['type']) { 'billing' => 'fa-regular fa-credit-card', 'certificate' => 'fa-solid fa-award', 'application' => 'fa-regular fa-folder-open', default => 'fa-regular fa-bell' }) ?>"></i></span>
        <div class="nitem__text">
          <strong><?= e($n['title']) ?></strong>
          <span><?= e(mb_strimwidth((string) $n['body'], 0, 120, '…')) ?></span>
          <small><?= e(fr_ago($n['created_at'])) ?><?php if ($n['link']): ?> · <a href="<?= e(url($n['link'])) ?>">Ouvrir</a><?php endif; ?></small>
        </div>
        <?php if (!$n['read_at']): ?><button class="nitem__read" type="button" data-mark-read="<?= e(url('/espace/notifications/' . $n['id'] . '/lue')) ?>" aria-label="Marquer comme lue" title="Marquer comme lue"><i class="fa-solid fa-check" aria-hidden="true"></i></button><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  <?php else: $todo = $todo ?? ActivityFeed::todo(); $recent = ActivityFeed::recent(6); ?>
    <?php if (!$todo): ?>
      <p class="npanel__empty"><i class="fa-regular fa-circle-check" aria-hidden="true"></i>Rien n'attend votre intervention.</p>
    <?php else: ?>
    <ul class="ntodo">
      <?php foreach ($todo as $t): ?>
      <li><a href="<?= e(url($t['link'])) ?>" class="ntodo__item ntodo__item--<?= e($t['tone']) ?>"><i class="<?= e($t['icon']) ?>" aria-hidden="true"></i><span><?= e($t['label']) ?></span><em><?= (int) $t['count'] ?></em></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($recent): ?>
    <h3 class="npanel__sub">Activité récente</h3>
    <?= App\Core\View::partial('partials/timeline', ['events' => $recent, 'compact' => true]) ?>
    <?php endif; ?>
  <?php endif; ?>
  </div>
  <div class="npanel__foot">
    <?php if ($isStudent): ?>
      <a class="btn btn--small" href="<?= e(url('/espace/notifications')) ?>">Toutes les notifications</a>
      <?php if (!empty($unread)): ?><button class="btn btn--small btn--solid" type="button" data-read-all="<?= e(url('/espace/notifications/tout-lire')) ?>">Tout marquer comme lu</button><?php endif; ?>
    <?php else: ?>
      <a class="btn btn--small" href="<?= e(url('/admin')) ?>">Tableau de bord</a>
    <?php endif; ?>
  </div>
</aside>
<div class="npanel__scrim" data-npanel-close hidden></div>
