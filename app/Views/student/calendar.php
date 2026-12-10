<?php
$months = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$first = (int) $start->format('N');
$days = (int) $start->format('t');
$byDay = [];
$tz = new DateTimeZone((string) App\Core\Env::get('APP_TIMEZONE', 'Africa/Abidjan'));
foreach ($events as $ev) { $d = (new DateTime($ev['starts_at'] . ' UTC'))->setTimezone($tz); $byDay[(int) $d->format('j')][] = $ev + ['time' => $d->format('H\hi')]; }
$today = (new DateTime('now', $tz));
$isThisMonth = $today->format('Y-m') === $start->format('Y-m');
$kinds = SESSION_KINDS;
$state = ['postponed' => '<span class="badge badge--wait">Reportée</span>', 'cancelled' => '<span class="badge badge--alert">Annulée</span>'];
?>
<div class="dhead">
  <div><span class="label">Planning</span><h1><?= e(ucfirst($months[(int) $start->format('n') - 1]) . ' ' . $start->format('Y')) ?></h1></div>
  <div class="dhead__actions">
    <a class="btn btn--small" href="?mois=<?= e($start->modify('-1 month')->format('Y-m')) ?>" aria-label="Mois précédent"><i class="fa-solid fa-chevron-left"></i></a>
    <a class="btn btn--small" href="?mois=<?= e(gmdate('Y-m')) ?>">Aujourd'hui</a>
    <a class="btn btn--small" href="?mois=<?= e($start->modify('+1 month')->format('Y-m')) ?>" aria-label="Mois suivant"><i class="fa-solid fa-chevron-right"></i></a>
  </div>
</div>
<div class="cols">
  <section class="panel c-8">
    <div class="calendar" role="grid">
      <?php foreach (['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $h): ?><div class="calendar__h" role="columnheader"><?= $h ?></div><?php endforeach; ?>
      <?php for ($i = 1; $i < $first; $i++): ?><div class="calendar__d is-out is-empty"></div><?php endfor; ?>
      <?php for ($d = 1; $d <= $days; $d++): ?>
        <div class="calendar__d <?= $isThisMonth && (int) $today->format('j') === $d ? 'is-today' : '' ?> <?= empty($byDay[$d]) ? 'is-empty' : '' ?>" role="gridcell">
          <span class="calendar__n"><?= $d ?></span>
          <?php foreach ($byDay[$d] ?? [] as $ev): ?><span class="calendar__e calendar__e--<?= e($ev['kind']) ?><?= $ev['status'] !== 'scheduled' ? ' is-' . e($ev['status']) : '' ?>" title="<?= e(($kinds[$ev['kind']] ?? '') . ($ev['status'] === 'cancelled' ? ' · annulée' : ($ev['status'] === 'postponed' ? ' · reportée' : ''))) ?>"><?= e($ev['time']) ?> · <?= e($ev['title']) ?></span><?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  </section>
  <section class="panel c-4">
    <div class="panel__head"><h2>À venir</h2></div>
    <?php if ($upcoming): ?><ul class="list sess-list"><?php foreach ($upcoming as $s): ?>
      <li><div>
        <strong<?= $s['status'] === 'cancelled' ? ' class="is-struck"' : '' ?>><?= e($s['title']) ?></strong> <?= $state[$s['status']] ?? '' ?>
        <span class="meta"><?= e(fr_date($s['starts_at'], true)) ?> à <?= e(substr($s['ends_at'], 11, 5)) ?> · <?= e($kinds[$s['kind']] ?? '') ?><?= $s['location'] ? ' · ' . e($s['location']) : '' ?></span>
        <?php if ($s['status_note']): ?><span class="small"><?= e($s['status_note']) ?></span><?php endif; ?>
        <?php if ($s['instructions'] && $s['status'] !== 'cancelled'): ?><span class="small muted"><?= nl2br(e($s['instructions'])) ?></span><?php endif; ?>
        <?php if ($s['status'] !== 'cancelled' && ($s['video_url'] || $s['resources'])): ?><span class="sess-links">
          <?php if ($s['video_url']): ?><a class="btn btn--small" href="<?= e($s['video_url']) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-video"></i> Rejoindre en ligne</a><?php endif; ?>
          <?php foreach ($s['resources'] as $r): ?><a class="small" href="<?= e($r['url'] ?: url('/espace/ressources/' . $r['id'])) ?>"<?= $r['url'] ? ' target="_blank" rel="noopener noreferrer"' : ' data-no-transition' ?>><i class="fa-regular fa-file"></i> <?= e($r['title']) ?></a><?php endforeach; ?>
        </span><?php endif; ?>
      </div></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Aucune séance programmée.</p><?php endif; ?>
  </section>
</div>
