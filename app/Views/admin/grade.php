<?php $pending = $r['status'] === 'pending_review'; $types = ['single' => 'Choix unique', 'multiple' => 'Choix multiples', 'open' => 'Réponse rédigée', 'practical' => 'Exercice pratique']; ?>
<div class="dhead">
  <div><span class="label"><?= e($r['title']) ?> · Module <?= (int) $r['number'] ?></span><h1><?= e($r['first_name'] . ' ' . $r['last_name']) ?></h1>
    <p>Tentative <?= (int) $r['attempt'] ?> · remise le <?= e(fr_date($r['submitted_at'], true)) ?> · seuil <?= (int) $r['pass_mark'] ?> % · noté sur <?= (int) $r['grading_scale'] ?><?= $r['grader'] ? ' · corrigée par ' . e($r['grader']) . ' le ' . e(fr_date($r['graded_at'], true)) : '' ?></p></div>
  <div class="dhead__actions"><?= $pending ? '<span class="badge badge--wait">À corriger</span>' : ($r['passed'] ? badge('approved') : badge('failed')) ?><a class="btn btn--small" href="<?= e(url('/admin/corrections')) ?>">Retour</a></div>
</div>
<form method="post" action="<?= e(url('/admin/corrections/' . $r['id'])) ?>" data-validate<?= $pending ? '' : ' data-confirm="Modifier la note déjà communiquée à l\'étudiant ?"' ?>>
  <?= csrf_field() ?>
  <section class="panel">
    <?php foreach ($questions as $i => $q): $resp = $q['response'] ?? []; $written = in_array($q['type'], ['open', 'practical'], true); ?>
      <div class="q-card<?= $written ? ' q-card--written' : '' ?>">
        <div class="q-card__head"><strong><?= $i + 1 ?>. <?= nl2br(e($q['body'])) ?></strong><span class="small muted"><?= e($types[$q['type']] ?? '') ?> · <?= (int) $q['points'] ?> pt</span></div>
        <?php if ($written): ?>
          <div class="answer-text"><?= ($resp['text'] ?? '') !== '' ? nl2br(e($resp['text'])) : '<span class="muted">Aucune réponse.</span>' ?></div>
          <?php if ($q['guidance']): ?><p class="small"><strong>Guide de correction :</strong> <?= nl2br(e($q['guidance'])) ?></p><?php endif; ?>
          <?php if ($canGrade): ?>
          <div class="form-grid grade-grid">
            <div class="field"><label for="pt-<?= (int) $q['id'] ?>">Note (sur <?= (int) $q['points'] ?>)</label><input id="pt-<?= (int) $q['id'] ?>" type="number" step="0.5" min="0" max="<?= (int) $q['points'] ?>" name="points[<?= (int) $q['id'] ?>]" value="<?= e((string) ($GLOBALS['_old']['points'][$q['id']] ?? ($resp['points'] ?? ''))) ?>" required><?= field_error('points_' . $q['id']) ?></div>
            <div class="field"><label for="cm-<?= (int) $q['id'] ?>">Commentaire pour l'étudiant</label><input id="cm-<?= (int) $q['id'] ?>" name="comment[<?= (int) $q['id'] ?>]" maxlength="2000" value="<?= e((string) ($resp['comment'] ?? '')) ?>"></div>
          </div>
          <?php else: ?><p class="small">Note : <?= isset($resp['points']) ? e((string) $resp['points']) . ' / ' . (int) $q['points'] : 'en attente' ?></p><?php endif; ?>
        <?php else: ?>
          <ul class="answer-list"><?php foreach ($q['answers'] as $an): $chosen = in_array((int) $an['id'], array_map('intval', $resp['given'] ?? []), true); ?>
            <li class="<?= $an['is_correct'] ? 'is-correct' : '' ?><?= $chosen ? ' is-chosen' : '' ?>"><i class="<?= $chosen ? 'fa-solid fa-square-check' : 'fa-regular fa-square' ?>" aria-hidden="true"></i> <?= e($an['body']) ?><?= $an['is_correct'] ? ' <span class="small">(attendue)</span>' : '' ?></li>
          <?php endforeach; ?></ul>
          <p class="small"><?= !empty($resp['correct']) ? '<span class="badge badge--ok">Correcte · ' . (int) $q['points'] . ' pt</span>' : '<span class="badge badge--muted">Incorrecte · 0 pt</span>' ?> <span class="muted">correction automatique</span></p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if ($canGrade): ?>
    <div class="field"><label for="fb">Appréciation générale</label><textarea id="fb" name="feedback" rows="3" maxlength="5000"><?= e((string) $r['feedback']) ?></textarea></div>
    <div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit"><?= $pending ? 'Enregistrer la correction' : 'Modifier la correction' ?></button></div>
    <?php endif; ?>
  </section>
</form>
