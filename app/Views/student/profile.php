<div class="dhead"><div><span class="label">Compte</span><h1>Informations personnelles</h1><p>Inscrit depuis le <?= e(fr_date($profile['created_at'])) ?></p></div></div>
<div class="cols">
  <section class="panel c-7">
    <div class="panel__head"><h2>Coordonnées et situation</h2></div>
    <form method="post" action="<?= e(url('/espace/profil')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field"><span class="field-label">Nom</span><p><?= e($profile['last_name']) ?></p></div>
        <div class="field"><span class="field-label">Prénom</span><p><?= e($profile['first_name']) ?></p></div>
        <div class="field"><span class="field-label">Date de naissance</span><p><?= e(fr_date($profile['birth_date'])) ?></p></div>
        <div class="field"><span class="field-label">Nationalité</span><p><?= e($profile['nationality']) ?></p></div>
        <div class="field span-2"><span class="field-label">Adresse e-mail</span><p><?= e($profile['email']) ?></p></div>
        <div class="field"><label for="phone">Téléphone</label><input id="phone" name="phone" type="tel" required pattern="\+?[0-9 ]{8,20}" value="<?= e($GLOBALS['_old']['phone'] ?? $profile['phone']) ?>"><?= field_error('phone') ?></div>
        <div class="field"><label for="country">Pays de résidence</label><input id="country" name="country_of_residence" required value="<?= e($GLOBALS['_old']['country_of_residence'] ?? $profile['country_of_residence']) ?>"></div>
        <div class="field span-2"><label for="address">Adresse postale</label><input id="address" name="address" value="<?= e($GLOBALS['_old']['address'] ?? $profile['address']) ?>"></div>
        <div class="field"><label for="profession">Profession</label><input id="profession" name="profession" required value="<?= e($GLOBALS['_old']['profession'] ?? $profile['profession']) ?>"></div>
        <div class="field"><label for="organization">Organisme</label><input id="organization" name="organization" value="<?= e($GLOBALS['_old']['organization'] ?? $profile['organization']) ?>"></div>
      </div>
      <p class="field-hint" style="margin-top:16px">Pour modifier votre identité ou votre adresse e-mail, adressez une demande au secrétariat académique avec un justificatif.</p>
      <div class="form-nav"><span></span><button class="btn btn--solid" type="submit">Enregistrer</button></div>
    </form>
  </section>
  <section class="panel c-5">
    <div class="panel__head"><h2>Mot de passe</h2></div>
    <form method="post" action="<?= e(url('/espace/profil/mot-de-passe')) ?>" data-validate novalidate>
      <?= csrf_field() ?>
      <div class="field"><label for="cp">Mot de passe actuel</label><input id="cp" type="password" name="current_password" required autocomplete="current-password"><?= field_error('current_password') ?></div>
      <div class="field" style="margin-top:18px"><label for="np">Nouveau mot de passe</label><input id="np" type="password" name="password" required data-strength="1" autocomplete="new-password"><?= field_error('password') ?></div>
      <div class="field" style="margin-top:18px"><label for="npc">Confirmation</label><input id="npc" type="password" name="password_confirmation" required data-match="np" autocomplete="new-password"></div>
      <div class="form-nav"><span></span><button class="btn btn--solid" type="submit">Modifier</button></div>
    </form>
  </section>
</div>
