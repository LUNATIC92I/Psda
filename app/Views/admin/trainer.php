<?php
$new = empty($t['id']);
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k) => e((string) ($o[$k] ?? ($t[$k] ?? '')));
$canAssign = App\Core\Auth::can('programmes.manage');
?>
<div class="dhead">
  <div><span class="label">Corps enseignant<?= $new ? '' : ' · ' . e($t['trainer_number']) ?></span><h1><?= $new ? 'Nouveau formateur' : e($t['first_name'] . ' ' . $t['last_name']) ?></h1>
    <p><?= $new ? 'Renseignez uniquement des informations fournies et vérifiées. Aucun diplôme ni aucune expérience ne doit être supposé.' : e($t['title'] . ' · ' . $t['specialty']) . ($t['last_login_at'] ? ' · dernière connexion ' . e(fr_ago($t['last_login_at'])) : ' · jamais connecté') ?></p></div>
  <div class="dhead__actions"><?php if (!$new): ?><?= demo_badge((int) $t['is_demo']) ?><?= person_badge($t['status']) ?><?php if ($t['is_public'] && $t['slug']): ?><a class="btn btn--small" href="<?= e(url('/formateurs/' . $t['slug'])) ?>" target="_blank" rel="noopener" data-no-transition>Profil public</a><?php endif; ?><?php endif; ?><a class="btn btn--small" href="<?= e(url('/admin/formateurs')) ?>">Retour</a></div>
</div>
<?php if (!$new && $t['is_demo']): ?><div class="alert alert--test demo-note"><strong>Profil de démonstration.</strong> Cette personne n'existe pas. Le profil ne peut pas être publié et doit être remplacé par un formateur réel ou archivé.</div><?php endif; ?>
<form method="post" action="<?= e(url($new ? '/admin/formateurs' : '/admin/formateurs/' . $t['id'])) ?>" enctype="multipart/form-data" data-validate>
  <?= csrf_field() ?>
  <div class="cols">
    <div class="c-8">
      <section class="panel">
        <fieldset class="fset"><legend>Identité et compte</legend>
          <div class="form-grid">
            <div class="field"><label for="tr-fn">Prénom</label><input id="tr-fn" name="first_name" value="<?= $v('first_name') ?>" required maxlength="80"><?= field_error('first_name') ?></div>
            <div class="field"><label for="tr-ln">Nom</label><input id="tr-ln" name="last_name" value="<?= $v('last_name') ?>" required maxlength="80"><?= field_error('last_name') ?></div>
            <?php if ($new): ?><div class="field span-2"><label for="tr-em">E-mail de connexion</label><input id="tr-em" type="email" name="email" value="<?= $v('email') ?>" required><p class="field-hint">Un mot de passe provisoire est envoyé à cette adresse.</p><?= field_error('email') ?></div>
            <?php else: ?><div class="field span-2"><span class="field-label">E-mail de connexion</span><p><?= e($t['email']) ?></p></div><?php endif; ?>
            <div class="field"><label for="tr-ti">Fonction</label><input id="tr-ti" name="title" value="<?= $v('title') ?>" required maxlength="120"><?= field_error('title') ?></div>
            <div class="field"><label for="tr-sp">Spécialité</label><input id="tr-sp" name="specialty" value="<?= $v('specialty') ?>" required maxlength="160"><?= field_error('specialty') ?></div>
            <div class="field"><label for="tr-co">Pays</label><input id="tr-co" name="country" value="<?= $v('country') ?>" maxlength="80"></div>
            <div class="field"><label for="tr-la">Langues parlées</label><input id="tr-la" name="languages" value="<?= $v('languages') ?>" maxlength="190" placeholder="Français, anglais"></div>
            <div class="field"><label for="tr-pe">E-mail professionnel</label><input id="tr-pe" type="email" name="pro_email" value="<?= $v('pro_email') ?>" maxlength="190"><?= field_error('pro_email') ?></div>
            <div class="field"><label for="tr-pp">Téléphone professionnel</label><input id="tr-pp" type="tel" name="pro_phone" value="<?= $v('pro_phone') ?>" maxlength="30"><?= field_error('pro_phone') ?></div>
          </div>
        </fieldset>
        <fieldset class="fset"><legend>Parcours professionnel</legend>
          <div class="form-grid">
            <div class="field span-2"><label for="tr-bio">Présentation</label><textarea id="tr-bio" name="bio" rows="4" maxlength="4000"><?= $v('bio') ?></textarea><?= field_error('bio') ?></div>
            <div class="field"><label for="tr-di">Diplômes (un par ligne)</label><textarea id="tr-di" name="diplomas" rows="4" maxlength="4000"><?= $v('diplomas') ?></textarea></div>
            <div class="field"><label for="tr-ce">Certifications (une par ligne)</label><textarea id="tr-ce" name="certifications" rows="4" maxlength="4000"><?= $v('certifications') ?></textarea></div>
            <div class="field span-2"><label for="tr-ex">Expérience professionnelle</label><textarea id="tr-ex" name="experience" rows="5" maxlength="6000"><?= $v('experience') ?></textarea></div>
            <div class="field span-2"><label for="tr-av">Disponibilités</label><textarea id="tr-av" name="availability" rows="2" maxlength="2000" placeholder="Jours et périodes d'intervention"><?= $v('availability') ?></textarea></div>
          </div>
        </fieldset>
        <fieldset class="fset"><legend>Pièces</legend>
          <div class="form-grid">
            <div class="field"><label for="tr-ph">Photo (JPEG, PNG ou WebP, 3 Mo)</label><input id="tr-ph" type="file" name="photo" accept="image/jpeg,image/png,image/webp"><?= field_error('photo') ?>
              <?php if (!$new && $t['photo_path']): ?><img class="person__preview" src="<?= e(url('/admin/formateurs/' . $t['id'] . '/photo')) ?>" alt="Photo actuelle"><?php endif; ?></div>
            <div class="field"><label for="tr-cv">CV (PDF, 8 Mo)</label><input id="tr-cv" type="file" name="cv" accept="application/pdf"><?= field_error('cv') ?>
              <?php if (!$new && $t['cv_path']): ?><p class="small"><a href="<?= e(url('/admin/formateurs/' . $t['id'] . '/cv')) ?>" data-no-transition>Consulter le CV actuel</a></p><?php endif; ?></div>
          </div>
        </fieldset>
      </section>
      <?php if (!$new && $canAssign): ?>
      <section class="panel">
        <div class="panel__head"><h2>Affectations</h2></div>
        <fieldset class="checks"><legend>Formations</legend>
          <?php foreach ($courses as $c): ?><label class="check"><input type="checkbox" name="courses[]" value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $assignCourses, true) ? ' checked' : '' ?>> <span><?= e($c['title']) ?> <?= demo_badge((int) $c['is_demo']) ?></span></label><?php endforeach; ?>
          <?php if (!$courses): ?><p class="small muted">Aucune formation.</p><?php endif; ?>
        </fieldset>
        <fieldset class="checks"><legend>Modules (en tant que formateur associé)</legend>
          <?php foreach ($modules as $m): $ref = (int) $m['trainer_id'] === (int) $t['id']; ?><label class="check"><input type="checkbox" name="modules[]" value="<?= (int) $m['id'] ?>"<?= $ref || in_array((int) $m['id'], $assignModules, true) ? ' checked' : '' ?><?= $ref ? ' disabled' : '' ?>> <span>Module <?= (int) $m['number'] ?> · <?= e($m['title']) ?><?= $ref ? ' <span class="small muted">(référent)</span>' : '' ?></span></label><?php endforeach; ?>
        </fieldset>
        <p class="field-hint">Le formateur référent d'un module se choisit depuis la fiche du module.</p>
      </section>
      <?php endif; ?>
    </div>
    <div class="c-4">
      <section class="panel">
        <div class="panel__head"><h2>Statut et publication</h2></div>
        <div class="field"><label for="tr-st">Statut du compte</label><select id="tr-st" name="status"><?php foreach (PERSON_STATUSES as $k => $label): ?><option value="<?= e($k) ?>"<?= ($o['status'] ?? $t['status'] ?? 'pending') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
          <p class="field-hint">Seul un formateur actif peut se connecter. Suspendu ou ancien collaborateur : l'accès est fermé, l'historique est conservé.</p></div>
        <label class="check"><input type="checkbox" name="can_certify" value="1"<?= !empty($o['can_certify'] ?? $t['can_certify'] ?? 0) ? ' checked' : '' ?>> <span>Habilité à signer les certifications de l'académie</span></label>
        <hr class="rule">
        <label class="check"><input type="checkbox" name="is_public" value="1"<?= !empty($o['is_public'] ?? $t['is_public'] ?? 0) ? ' checked' : '' ?><?= !empty($t['is_demo']) ? ' disabled' : '' ?>> <span>Afficher un profil public sur le site</span></label><?= field_error('is_public') ?>
        <label class="check"><input type="checkbox" name="public_consent" value="1"<?= !empty($t['is_public']) ? ' checked' : '' ?><?= !empty($t['is_demo']) ? ' disabled' : '' ?>> <span>Le formateur a autorisé par écrit la publication de son nom, de sa photo et de son parcours</span></label><?= field_error('public_consent') ?>
        <p class="field-hint">Le profil public ne montre jamais l'e-mail, le téléphone, le CV ni les disponibilités.</p>
        <div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit"><?= $new ? 'Créer le formateur' : 'Enregistrer la fiche' ?></button></div>
      </section>
      <?php if (!$new && $sessions): ?>
      <section class="panel"><div class="panel__head"><h2>Prochaines séances</h2></div>
        <ul class="list"><?php foreach ($sessions as $s): ?><li><a href="<?= e(url('/admin/calendrier/' . $s['id'])) ?>"><?= e($s['title']) ?></a><span class="small muted"><?= e(fr_date($s['starts_at'], true)) ?></span></li><?php endforeach; ?></ul>
      </section>
      <?php endif; ?>
    </div>
  </div>
</form>
