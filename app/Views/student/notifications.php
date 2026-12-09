<div class="dhead"><div><span class="label">Messages</span><h1>Notifications</h1></div>
<div class="dhead__actions"><form method="post" action="<?= e(url('/espace/notifications/tout-lire')) ?>"><?= csrf_field() ?><button class="btn btn--small" type="submit">Tout marquer comme lu</button></form></div></div>
<section class="panel">
<?php if (!$items): ?><p class="empty">Aucune notification.</p><?php endif; ?>
<?php foreach ($items as $n): ?>
  <article class="notif <?= $n['read_at'] ? '' : 'is-unread' ?>" data-notification>
    <div><h3><?= e($n['title']) ?></h3><p><?= nl2br(e($n['body'])) ?></p><span class="small muted"><?= e(fr_date($n['created_at'], true)) ?><?php if ($n['link']): ?> · <a href="<?= e(url($n['link'])) ?>">Ouvrir</a><?php endif; ?></span></div>
    <?php if (!$n['read_at']): ?><button class="btn btn--small" type="button" data-mark-read="<?= e(url('/espace/notifications/' . $n['id'] . '/lue')) ?>">Marquer comme lue</button><?php endif; ?>
  </article>
<?php endforeach; ?>
</section>
