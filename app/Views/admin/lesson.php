<?php
$lid = (int) $l['id'];
$o = $GLOBALS['_old'] ?? [];
$val = fn (string $k) => (string) ($o[$k] ?? $l[$k] ?? '');
$dis = $canEdit ? '' : ' disabled';
?>
<div class="dhead">
  <div><span class="label">Module <?= (int) $l['module_number'] ?> · <?= e($l['module_title']) ?></span><h1><?= e($l['title']) ?></h1><p><?= e(LESSON_KINDS[$l['kind']] ?? $l['kind']) ?> · <?= (int) $l['duration_minutes'] ?> minutes<?= $l['updated_at'] ? ' · modifiée ' . e(fr_ago($l['updated_at'])) : '' ?></p></div>
  <div class="dhead__actions"><?= demo_badge((int) $l['is_demo']) ?><?= workflow_badge($l['status']) ?><a class="btn btn--small" href="<?= e(url('/admin/lecons/' . $lid . '/apercu')) ?>">Aperçu</a><a class="btn btn--small" href="<?= e(url('/admin/modules/' . $l['module_id'] . ($l['chapter_id'] ? '#chapitre-' . $l['chapter_id'] : ''))) ?>">Retour au module</a></div>
</div>

<div class="cols">
  <div class="c-8">
    <section class="panel">
      <form method="post" action="<?= e(url('/admin/lecons/' . $lid)) ?>" enctype="multipart/form-data" data-validate id="lesson-form">
        <?= csrf_field() ?>
        <fieldset class="fset"<?= $dis ?>>
        <div class="form-grid">
          <div class="field span-2"><label for="l-title">Titre</label><input id="l-title" name="title" value="<?= e($val('title')) ?>" maxlength="190" required><?= field_error('title') ?></div>
          <div class="field"><label for="l-chap">Chapitre</label><select id="l-chap" name="chapter_id"><option value="">Hors chapitre</option><?php foreach ($chapters as $ch): ?><option value="<?= (int) $ch['id'] ?>"<?= (int) $l['chapter_id'] === (int) $ch['id'] ? ' selected' : '' ?>><?= e($ch['title']) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="l-kind">Nature</label><select id="l-kind" name="kind"><?php foreach (LESSON_KINDS as $k => $label): ?><option value="<?= e($k) ?>"<?= $val('kind') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="l-type">Format principal</label><select id="l-type" name="type"><option value="text"<?= $val('type') === 'text' ? ' selected' : '' ?>>Texte</option><option value="video"<?= $val('type') === 'video' ? ' selected' : '' ?>>Vidéo</option></select></div>
          <div class="field"><label for="l-dur">Durée (minutes)</label><input id="l-dur" type="number" min="1" max="1440" name="duration_minutes" value="<?= (int) ($val('duration_minutes') ?: 45) ?>" required><?= field_error('duration_minutes') ?></div>
          <div class="field span-2"><label for="l-body">Contenu de la leçon</label>
            <div class="rte" data-rte data-upload="<?= e(url('/admin/medias')) ?>" data-owner-type="lesson" data-owner-id="<?= $lid ?>">
              <textarea id="l-body" name="body" rows="16"><?= e($val('body')) ?></textarea>
            </div>
            <p class="field-hint">Titres, listes, citations, tableaux, liens et images. Le contenu est nettoyé à l'enregistrement : scripts, styles et attributs non autorisés sont retirés.</p>
          </div>
          <div class="field span-2"><label for="l-video">Vidéo (adresse https)</label><input id="l-video" type="url" name="video_url" value="<?= e($val('video_url')) ?>" placeholder="https://"><?= field_error('video_url') ?></div>
          <div class="field span-2"><label for="l-pdf">Support PDF<?= $l['file_path'] ? ' (remplace le fichier actuel)' : '' ?></label><input id="l-pdf" type="file" name="pdf" accept="application/pdf"><?= field_error('pdf') ?>
            <?php if ($l['file_path']): ?><p class="small"><a href="<?= e(url('/admin/lecons/' . $lid . '/fichier')) ?>" data-no-transition>Consulter le PDF actuel</a> · <label class="check check--inline"><input type="checkbox" name="remove_pdf" value="1"> Retirer le PDF</label></p><?php endif; ?></div>
          <label class="check span-2"><input type="checkbox" name="is_restricted" value="1"<?= $l['is_restricted'] ? ' checked' : '' ?>> Contenu opérationnel restreint : réservé aux participants admis, en environnement pédagogique contrôlé</label>
        </div>
        </fieldset>
        <?php if ($canEdit): ?>
        <div class="row-actions form-foot">
          <button class="btn btn--small" type="submit" name="then" value="preview">Enregistrer et prévisualiser</button>
          <button class="btn btn--small btn--solid" type="submit">Enregistrer le brouillon</button>
        </div>
        <?php endif; ?>
      </form>
      <?php if ($canEdit): ?>
      <form class="form-danger" method="post" action="<?= e(url('/admin/lecons/' . $lid . '/supprimer')) ?>" data-confirm="Supprimer définitivement cette leçon, ses documents et la progression des étudiants associée ?"><?= csrf_field() ?><button class="btn btn--small btn--danger" type="submit">Supprimer la leçon</button></form>
      <?php endif; ?>
    </section>
    <?= App\Core\View::partial('admin/_resources', ['ownerType' => 'lesson', 'ownerId' => $lid, 'resources' => $resources, 'canEdit' => $canEdit]) ?>
  </div>
  <div class="c-4">
    <?= App\Core\View::partial('admin/_workflow', ['entity' => 'lesson', 'row' => $l, 'actions' => $actions, 'history' => $history]) ?>
  </div>
</div>
