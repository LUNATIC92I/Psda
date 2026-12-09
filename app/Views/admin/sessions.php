<?php $kinds = ['lecture' => 'Cours magistral', 'workshop' => 'Atelier', 'exercise' => 'Mise en situation', 'exam' => 'Examen', 'ceremony' => 'Cérémonie']; ?>
<div class="dhead">
  <div><span class="label">Planification</span><h1>Calendrier des séances</h1><p>Les séances apparaissent dans le calendrier des participants inscrits à la formation.</p></div>
  <div class="dhead__actions"><button class="btn btn--small btn--solid" type="button" data-modal-open="new-session">Nouvelle séance</button></div>
</div>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Date</th><th>Horaire</th><th>Séance</th><th>Formation</th><th>Formateur</th><th>Lieu</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr<?= $s['starts_at'] < now() ? ' class="muted"' : '' ?>>
        <td><?= e(fr_date($s['starts_at'])) ?></td>
        <td><?= e(substr($s['starts_at'], 11, 5) . ' à ' . substr($s['ends_at'], 11, 5)) ?></td>
        <td><strong><?= e($s['title']) ?></strong><br><span class="small muted"><?= e($kinds[$s['kind']] ?? $s['kind']) ?><?= $s['module'] ? ' · ' . e($s['module']) : '' ?></span></td>
        <td><?= e($s['course']) ?></td>
        <td><?= e($s['trainer'] ?? '') ?></td>
        <td><?= e($s['location']) ?></td>
        <td class="num"><form class="inline-form" method="post" action="<?= e(url('/admin/calendrier/' . $s['id'] . '/supprimer')) ?>" data-confirm="Retirer cette séance du calendrier ?"><?= csrf_field() ?><button class="btn btn--small" type="submit">Retirer</button></form></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucune séance programmée.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<dialog class="modal" id="new-session" aria-labelledby="new-session-h">
  <form method="post" action="<?= e(url('/admin/calendrier')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="new-session-h">Nouvelle séance</h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body form-grid">
      <div class="field span-2"><label for="s-title">Intitulé</label><input id="s-title" name="title" value="<?= old('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
      <div class="field"><label for="s-course">Formation</label><select id="s-course" name="course_id" required><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="s-kind">Nature</label><select id="s-kind" name="kind"><?php foreach ($kinds as $k => $lbl): ?><option value="<?= e($k) ?>"><?= e($lbl) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="s-mod">Module</label><select id="s-mod" name="module_id"><option value="">Aucun</option><?php foreach ($modules as $md): ?><option value="<?= (int) $md['id'] ?>">Module <?= (int) $md['number'] ?> · <?= e($md['title']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="s-tr">Formateur</label><select id="s-tr" name="trainer_id"><option value="">Non attribué</option><?php foreach ($trainers as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="s-date">Date</label><input id="s-date" type="date" name="date" value="<?= old('date') ?>" required><?= field_error('date') ?></div>
      <div class="field"><label for="s-loc">Lieu</label><input id="s-loc" name="location" value="<?= old('location') ?>" maxlength="190" required><?= field_error('location') ?></div>
      <div class="field"><label for="s-start">Début</label><input id="s-start" type="time" name="start" value="<?= old('start', '09:00') ?>" required></div>
      <div class="field"><label for="s-end">Fin</label><input id="s-end" type="time" name="end" value="<?= old('end', '12:00') ?>" required><?= field_error('end') ?></div>
    </div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Programmer</button></div>
  </form>
</dialog>
