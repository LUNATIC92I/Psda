<?php $sid = (int) $s['id']; $past = $s['ends_at'] < now(); ?>
<div class="dhead">
  <div><span class="label"><?= e(SESSION_KINDS[$s['kind']] ?? $s['kind']) ?> · <?= e($s['course_code']) ?></span><h1><?= e($s['title']) ?></h1>
    <p><?= e(fr_date($s['starts_at'])) ?> · <?= e(substr($s['starts_at'], 11, 5) . ' à ' . substr($s['ends_at'], 11, 5)) ?> · <?= e($s['location'] ?? 'En ligne') ?> · <?= e($s['trainer'] ?? 'formateur non attribué') ?></p></div>
  <div class="dhead__actions"><?= demo_badge((int) $s['is_demo']) ?><?= ['scheduled' => '<span class="badge badge--ok">Programmée</span>', 'postponed' => '<span class="badge badge--wait">Reportée</span>', 'cancelled' => '<span class="badge badge--alert">Annulée</span>'][$s['status']] ?><a class="btn btn--small" href="<?= e(url('/admin/calendrier?mois=' . substr($s['starts_at'], 0, 7))) ?>">Retour au calendrier</a></div>
</div>
<?php if ($s['status_note']): ?><div class="note note--warn"><strong><?= $s['status'] === 'cancelled' ? 'Motif de l\'annulation' : 'Motif du report' ?> :</strong> <?= e($s['status_note']) ?></div><?php endif; ?>
<div class="cols">
  <div class="c-8">
    <section class="panel">
      <div class="panel__head"><h2>Modifier ou déplacer la séance</h2></div>
      <form method="post" action="<?= e(url('/admin/calendrier/' . $sid)) ?>" data-validate>
        <?= csrf_field() ?>
        <?= App\Core\View::partial('admin/_session-fields', ['s' => $s, 'courses' => $courses, 'modules' => $modules, 'trainers' => $trainers, 'p' => 'es']) ?>
        <p class="field-hint">Un changement d'horaire, de lieu, de lien, de formateur ou de consignes est notifié aux <?= (int) $students ?> étudiant(s) inscrit(s) et au formateur.</p>
        <div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Enregistrer</button></div>
      </form>
    </section>
    <?= App\Core\View::partial('admin/_resources', ['ownerType' => 'session', 'ownerId' => $sid, 'resources' => $resources, 'canEdit' => true]) ?>
  </div>
  <div class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Statut de la séance</h2></div>
      <?php if ($s['status'] !== 'cancelled'): ?>
      <details class="disclosure"><summary>Reporter la séance</summary>
        <form method="post" action="<?= e(url('/admin/calendrier/' . $sid . '/reporter')) ?>"><?= csrf_field() ?>
          <div class="field"><label for="pp-note">Motif communiqué aux participants</label><textarea id="pp-note" name="status_note" rows="2" maxlength="500" required></textarea></div>
          <p class="field-hint">Nouvelle date facultative : sans date, la séance est indiquée comme reportée à une date ultérieure.</p>
          <div class="field"><label for="pp-date">Nouvelle date</label><input id="pp-date" type="date" name="date"></div>
          <div class="field field--pair"><div><label for="pp-s">Début</label><input id="pp-s" type="time" name="start" value="<?= e(substr($s['starts_at'], 11, 5)) ?>"></div><div><label for="pp-e">Fin</label><input id="pp-e" type="time" name="end" value="<?= e(substr($s['ends_at'], 11, 5)) ?>"></div></div>
          <button class="btn btn--small" type="submit">Reporter et notifier</button>
        </form>
      </details>
      <details class="disclosure"><summary>Annuler la séance</summary>
        <form method="post" action="<?= e(url('/admin/calendrier/' . $sid . '/annuler')) ?>" data-confirm="Annuler cette séance et prévenir les participants ?"><?= csrf_field() ?>
          <div class="field"><label for="cc-note">Motif communiqué aux participants</label><textarea id="cc-note" name="status_note" rows="2" maxlength="500" required></textarea></div>
          <button class="btn btn--small btn--danger" type="submit">Annuler la séance</button>
        </form>
      </details>
      <?php endif; ?>
      <?php if ($s['status'] !== 'scheduled'): ?>
        <form method="post" action="<?= e(url('/admin/calendrier/' . $sid . '/maintenir')) ?>"><?= csrf_field() ?><button class="btn btn--small btn--solid" type="submit">Rétablir comme programmée</button></form>
      <?php endif; ?>
      <form class="form-danger" method="post" action="<?= e(url('/admin/calendrier/' . $sid . '/supprimer')) ?>" data-confirm="Supprimer définitivement cette séance du calendrier ? Préférez l'annulation pour en garder la trace."><?= csrf_field() ?><button class="btn btn--small" type="submit">Supprimer</button></form>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Participants</h2></div>
      <p class="small"><?= (int) $students ?> étudiant(s) inscrit(s) à « <?= e($s['course']) ?> » voient cette séance dans leur calendrier<?= $past ? '' : ' et reçoivent les notifications' ?>.</p>
    </section>
  </div>
</div>
