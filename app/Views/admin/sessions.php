<?php
$months = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$first = (int) $start->format('N');
$days = (int) $start->format('t');
$byDay = [];
foreach ($monthRows as $ev) { $byDay[(int) substr($ev['starts_at'], 8, 2)][] = $ev; }
$isThisMonth = date('Y-m') === $start->format('Y-m');
$q = fn (string $m) => '?mois=' . $m . ($course ? '&formation=' . $course : '');
$st = ['scheduled' => '', 'postponed' => '<span class="badge badge--wait">Reportée</span>', 'cancelled' => '<span class="badge badge--alert">Annulée</span>'];
?>
<div class="dhead">
  <div><span class="label">Planification</span><h1>Calendrier des séances</h1><p>Les séances apparaissent dans le calendrier des étudiants inscrits à la formation. Toute programmation, modification, report ou annulation leur est notifiée.</p></div>
  <div class="dhead__actions"><button class="btn btn--small btn--solid" type="button" data-modal-open="new-session">Nouvelle séance</button></div>
</div>
<section class="panel">
  <div class="panel__head cal-head">
    <h2><?= e(ucfirst($months[(int) $start->format('n') - 1]) . ' ' . $start->format('Y')) ?></h2>
    <div class="row-actions">
      <form class="inline-form" method="get"><input type="hidden" name="mois" value="<?= e($start->format('Y-m')) ?>"><label class="sr-only" for="cal-f">Formation</label><select id="cal-f" name="formation" data-autosubmit><option value="">Toutes les formations</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $course === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select><noscript><button class="btn btn--small" type="submit">Filtrer</button></noscript></form>
      <a class="icon-btn" href="<?= e($q($start->modify('-1 month')->format('Y-m'))) ?>" aria-label="Mois précédent" title="Mois précédent"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
      <a class="btn btn--small" href="<?= e($q(date('Y-m'))) ?>">Aujourd'hui</a>
      <a class="icon-btn" href="<?= e($q($start->modify('+1 month')->format('Y-m'))) ?>" aria-label="Mois suivant" title="Mois suivant"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
    </div>
  </div>
  <div class="calendar calendar--admin" role="grid" aria-label="Séances du mois">
    <?php foreach (['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $h): ?><div class="calendar__h" role="columnheader"><?= $h ?></div><?php endforeach; ?>
    <?php for ($i = 1; $i < $first; $i++): ?><div class="calendar__d is-out is-empty"></div><?php endfor; ?>
    <?php for ($d = 1; $d <= $days; $d++): ?>
      <div class="calendar__d <?= $isThisMonth && (int) date('j') === $d ? 'is-today' : '' ?> <?= empty($byDay[$d]) ? 'is-empty' : '' ?>" role="gridcell">
        <span class="calendar__n"><?= $d ?></span>
        <?php foreach ($byDay[$d] ?? [] as $ev): ?><a class="calendar__e calendar__e--<?= e($ev['kind']) ?><?= $ev['status'] !== 'scheduled' ? ' is-' . e($ev['status']) : '' ?>" href="<?= e(url('/admin/calendrier/' . $ev['id'])) ?>" title="<?= e($ev['title'] . ' · ' . (SESSION_KINDS[$ev['kind']] ?? '')) ?>"><?= e(substr($ev['starts_at'], 11, 5)) ?> · <?= e($ev['title']) ?></a><?php endforeach; ?>
      </div>
    <?php endfor; ?>
  </div>
</section>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Séances à venir</h2><span class="small muted"><?= count($rows) ?> séance(s)</span></div>
  <table class="table">
    <thead><tr><th>Date</th><th>Horaire</th><th>Séance</th><th>Formation</th><th>Formateur</th><th>Lieu</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><?= e(fr_date($s['starts_at'])) ?></td>
        <td><?= e(substr($s['starts_at'], 11, 5) . ' à ' . substr($s['ends_at'], 11, 5)) ?></td>
        <td><strong><?= e($s['title']) ?></strong> <?= demo_badge((int) $s['is_demo']) ?><br><span class="small muted"><?= e(SESSION_KINDS[$s['kind']] ?? $s['kind']) ?><?= $s['module'] ? ' · ' . e($s['module']) : '' ?></span></td>
        <td><?= e($s['course_code']) ?></td>
        <td><?= e($s['trainer'] ?? 'Non attribué') ?></td>
        <td><?= e($s['location'] ?? ($s['video_url'] ? 'En ligne' : '')) ?></td>
        <td><?= $st[$s['status']] ?: '<span class="badge badge--ok">Programmée</span>' ?></td>
        <td class="num"><a class="btn btn--small" href="<?= e(url('/admin/calendrier/' . $s['id'])) ?>">Gérer</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8"><div class="empty">Aucune séance programmée.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<dialog class="modal modal--wide" id="new-session" aria-labelledby="new-session-h"<?= !empty($GLOBALS['_errors']) ? ' data-open' : '' ?>>
  <form method="post" action="<?= e(url('/admin/calendrier')) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-session-h">Nouvelle séance</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><?= App\Core\View::partial('admin/_session-fields', ['s' => [], 'courses' => $courses, 'modules' => $modules, 'trainers' => $trainers, 'p' => 'ns']) ?></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Programmer et notifier</button></div>
  </form>
</dialog>
