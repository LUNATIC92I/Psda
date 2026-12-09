<?php
$months = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$first = (int) $start->format('N');
$days = (int) $start->format('t');
$byDay = [];
$tz = new DateTimeZone((string) App\Core\Env::get('APP_TIMEZONE', 'Africa/Abidjan'));
foreach ($events as $ev) { $d = (new DateTime($ev['starts_at'] . ' UTC'))->setTimezone($tz); $byDay[(int) $d->format('j')][] = $ev + ['time' => $d->format('H\hi')]; }
$today = (new DateTime('now', $tz));
$isThisMonth = $today->format('Y-m') === $start->format('Y-m');
$kinds = ['lecture' => 'Cours', 'workshop' => 'Atelier', 'exercise' => 'Exercice', 'exam' => 'Examen', 'ceremony' => 'Cérémonie'];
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
          <?php foreach ($byDay[$d] ?? [] as $ev): ?><span class="calendar__e <?= $ev['kind'] === 'exam' ? 'calendar__e--exam' : '' ?>"><?= e($ev['time']) ?> · <?= e($ev['title']) ?></span><?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  </section>
  <section class="panel c-4">
    <div class="panel__head"><h2>À venir</h2></div>
    <?php if ($upcoming): ?><ul class="list"><?php foreach ($upcoming as $s): ?><li><span><?= e($s['title']) ?><br><span class="meta"><?= e(fr_date($s['starts_at'], true)) ?> · <?= e($s['location']) ?> · <?= e($kinds[$s['kind']] ?? '') ?></span></span></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Aucune séance programmée.</p><?php endif; ?>
  </section>
</div>
