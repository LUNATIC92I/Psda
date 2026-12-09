<?php ob_start(); ?>
<span class="label">Accès au compte</span>
<h1 class="h1" style="margin-top:14px">Nouveau mot de passe</h1>
<form method="post" action="<?= e(url('/mot-de-passe/' . $token)) ?>" data-validate novalidate style="margin-top:24px">
  <?= csrf_field() ?>
  <div class="field"><label for="password">Nouveau mot de passe</label><input id="password" type="password" name="password" required minlength="10" data-strength="1" autocomplete="new-password"><?= field_error('password') ?><p class="field-hint">Au moins 10 caractères, avec une majuscule, une minuscule et un chiffre.</p></div>
  <div class="field" style="margin-top:22px"><label for="password_confirmation">Confirmation</label><input id="password_confirmation" type="password" name="password_confirmation" required data-match="password" autocomplete="new-password"></div>
  <div class="form-nav" style="border:0;padding-top:10px"><span></span><button class="btn btn--solid" type="submit">Enregistrer</button></div>
</form>
<?php $inner = ob_get_clean(); include __DIR__ . '/_frame.php';
