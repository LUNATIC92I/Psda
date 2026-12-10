<?php $err = $GLOBALS['_errors'] ?? []; ?>
<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><span>Candidature</span></nav>
    <h1 class="h1">Dossier de candidature</h1>
    <p class="lede">Quatre volets à compléter. Les informations sont enregistrées de manière sécurisée et examinées par la direction pédagogique.</p>
  </div>
</header>
<?= App\Core\View::partial('partials/demo-notice', ['items' => $courses]) ?>
<section class="sec sec--tight">
  <div class="wrap module-layout">
    <form class="module-layout__main" method="post" action="<?= e(url('/inscription')) ?>" enctype="multipart/form-data" data-validate data-steps novalidate>
      <?= csrf_field() ?>
      <?php if ($err): ?><div class="alert alert--error" role="alert">Le dossier comporte <?= count($err) ?> erreur<?= count($err) > 1 ? 's' : '' ?>. <?= isset($err['documents']) ? e($err['documents']) : 'Les champs concernés sont signalés.' ?></div><?php endif; ?>
      <div class="stepper" role="tablist" aria-label="Étapes du dossier">
        <button type="button"><span>i.</span>Identité</button>
        <button type="button"><span>ii.</span>Parcours</button>
        <button type="button"><span>iii.</span>Formation et pièces</button>
        <button type="button"><span>iv.</span>Compte et engagements</button>
      </div>

      <fieldset class="form-step" style="border:0;padding:0;margin:0">
        <legend class="sr-only">Identité</legend>
        <div class="form-grid">
          <div class="field"><label for="last_name">Nom</label><input id="last_name" name="last_name" value="<?= old('last_name') ?>" required maxlength="80" autocomplete="family-name"><?= field_error('last_name') ?></div>
          <div class="field"><label for="first_name">Prénom</label><input id="first_name" name="first_name" value="<?= old('first_name') ?>" required maxlength="80" autocomplete="given-name"><?= field_error('first_name') ?></div>
          <div class="field"><label for="birth_date">Date de naissance</label><input id="birth_date" type="date" name="birth_date" value="<?= old('birth_date') ?>" required max="<?= e(date('Y-m-d', strtotime('-18 years'))) ?>" data-message="Vous devez être majeur et indiquer une date valide."><?= field_error('birth_date') ?></div>
          <div class="field"><label for="nationality">Nationalité</label><input id="nationality" name="nationality" value="<?= old('nationality') ?>" required maxlength="80"><?= field_error('nationality') ?></div>
          <div class="field"><label for="country_of_residence">Pays de résidence</label><input id="country_of_residence" name="country_of_residence" value="<?= old('country_of_residence') ?>" required maxlength="80" autocomplete="country-name"><?= field_error('country_of_residence') ?></div>
          <div class="field"><label for="phone">Téléphone</label><input id="phone" type="tel" name="phone" value="<?= old('phone') ?>" required pattern="\+?[0-9 ]{8,20}" placeholder="+225 07 00 00 00 00" autocomplete="tel" data-message="Format international attendu, par exemple +225 07 00 00 00 00."><?= field_error('phone') ?></div>
          <div class="field span-2"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" value="<?= old('email') ?>" required maxlength="190" autocomplete="email"><?= field_error('email') ?></div>
        </div>
      </fieldset>

      <fieldset class="form-step" style="border:0;padding:0;margin:0">
        <legend class="sr-only">Parcours professionnel</legend>
        <div class="form-grid">
          <div class="field"><label for="profession">Profession actuelle</label><input id="profession" name="profession" value="<?= old('profession') ?>" required maxlength="120"><?= field_error('profession') ?></div>
          <div class="field"><label for="organization">Organisme d'appartenance</label><input id="organization" name="organization" value="<?= old('organization') ?>" maxlength="160" placeholder="Facultatif"><?= field_error('organization') ?></div>
          <div class="field"><label for="education_level">Niveau d'études</label>
            <select id="education_level" name="education_level" required><option value="">Choisir</option><?php foreach ($levels as $l): ?><option <?= old('education_level') === e($l) ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= field_error('education_level') ?></div>
          <div class="field"><label for="experience_years">Années d'expérience professionnelle</label><input id="experience_years" type="number" min="0" max="60" name="experience_years" value="<?= old('experience_years') ?>" required><?= field_error('experience_years') ?></div>
          <div class="field span-2"><label for="experience_summary">Expérience professionnelle</label><textarea id="experience_summary" name="experience_summary" maxlength="2000" placeholder="Fonctions occupées, responsabilités, motivations pour la formation."><?= old('experience_summary') ?></textarea></div>
        </div>
      </fieldset>

      <fieldset class="form-step" style="border:0;padding:0;margin:0">
        <legend class="sr-only">Formation et pièces justificatives</legend>
        <div class="field"><span class="field-label">Formation souhaitée</span>
          <div class="radio-cards">
            <?php foreach ($courses as $c): ?>
            <label class="radio-card"><input type="radio" name="course_id" value="<?= (int) $c['id'] ?>" required <?= $selected === (int) $c['id'] ? 'checked' : '' ?>><strong><?= e($c['title']) ?></strong><small><?= (int) $c['duration_months'] ?> mois · <?= (int) ceil($c['duration_months'] / 3) ?> × <?= e(money($c['price_per_quarter'])) ?></small></label>
            <?php endforeach; ?>
          </div><?= field_error('course_id') ?>
        </div>
        <h2 class="h3" style="margin-top:40px">Pièces justificatives</h2>
        <p class="field-hint">Formats acceptés : PDF, JPG, PNG. 5 Mo maximum par fichier. Les documents sont stockés hors de l'espace public et consultés uniquement par la direction pédagogique.</p>
        <div class="form-grid" style="margin-top:20px">
          <?php foreach ($documents as $kind => $d): ?>
          <div class="field"><label for="doc_<?= e($kind) ?>"><?= e($d['label']) ?><?= $d['required'] ? '' : ' (facultatif)' ?></label><input id="doc_<?= e($kind) ?>" type="file" name="doc_<?= e($kind) ?>" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-max-size="5242880" <?= $d['required'] ? 'required' : '' ?>><?= field_error('doc_' . $kind) ?></div>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <fieldset class="form-step" style="border:0;padding:0;margin:0">
        <legend class="sr-only">Compte et engagements</legend>
        <div class="form-grid">
          <div class="field"><label for="password">Mot de passe de votre espace</label><input id="password" type="password" name="password" required minlength="10" data-strength="1" autocomplete="new-password"><?= field_error('password') ?><p class="field-hint">10 caractères minimum, avec une majuscule, une minuscule et un chiffre.</p></div>
          <div class="field"><label for="password_confirmation">Confirmation du mot de passe</label><input id="password_confirmation" type="password" name="password_confirmation" required data-match="password" autocomplete="new-password"></div>
        </div>
        <div style="margin-top:36px">
          <div class="consent-box"><label class="check"><input type="checkbox" name="accept_terms" value="1" required <?= old('accept_terms') ? 'checked' : '' ?>><span>J'ai lu et j'accepte les <a href="<?= e(url('/informations/conditions-generales')) ?>" target="_blank" rel="noopener">conditions générales</a>, y compris la nature des certificats délivrés, qui ne constituent ni un diplôme d'État ni une habilitation.</span></label><?= field_error('accept_terms') ?></div>
          <div class="consent-box"><label class="check"><input type="checkbox" name="accept_privacy" value="1" required <?= old('accept_privacy') ? 'checked' : '' ?>><span>J'ai pris connaissance de la <a href="<?= e(url('/informations/confidentialite')) ?>" target="_blank" rel="noopener">politique de confidentialité</a> et consens au traitement de mes données pour l'examen de ma candidature.</span></label><?= field_error('accept_privacy') ?></div>
          <div class="consent-box"><label class="check"><input type="checkbox" name="auto_renew" value="1" <?= old('auto_renew') ? 'checked' : '' ?>><span><strong>Facultatif.</strong> <?= e($consent) ?></span></label><p class="field-hint" style="margin:10px 0 0 34px">Sans ce consentement, vous réglerez chaque trimestre en ligne à partir du lien reçu avant l'échéance. Le prélèvement automatique n'est mis en place que si votre moyen de paiement le permet.</p></div>
        </div>
      </fieldset>

      <div class="form-nav">
        <button class="btn" type="button" data-prev>Étape précédente</button>
        <span></span>
        <button class="btn btn--solid" type="button" data-next>Étape suivante <span class="arrow"></span></button>
        <button class="btn btn--solid" type="submit" data-submit hidden>Enregistrer et passer au règlement <span class="arrow"></span></button>
      </div>
    </form>
    <aside class="module-layout__side">
      <dl class="facts">
        <dt>Frais de formation</dt><dd><?= e(money(360000)) ?> par trimestre</dd>
        <dt>À l'inscription</dt><dd>Premier trimestre, réglé après l'enregistrement du dossier</dd>
        <dt>Moyens de paiement</dt><dd>Orange Money, MTN MoMo, Moov Money, Wave, Visa, Mastercard</dd>
        <dt>Décision</dt><dd>Examen du dossier après le premier règlement. Remboursement intégral en cas de refus.</dd>
      </dl>
    </aside>
  </div>
</section>
