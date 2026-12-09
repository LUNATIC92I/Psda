<?php ob_start(); ?>
<span class="label">Accès au compte</span>
<h1 class="h1" style="margin-top:14px">Mot de passe oublié</h1>
<p class="muted">Indiquez l'adresse e-mail de votre compte. Vous recevrez un lien valable une heure.</p>
<form method="post" action="<?= e(url('/mot-de-passe')) ?>" data-validate novalidate style="margin-top:24px">
  <?= csrf_field() ?>
  <div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" required autocomplete="email"></div>
  <div class="form-nav" style="border:0;padding-top:10px"><a class="small" href="<?= e(url('/connexion')) ?>">Retour à la connexion</a><button class="btn btn--solid" type="submit">Envoyer le lien</button></div>
</form>
<?php $inner = ob_get_clean(); include __DIR__ . '/_frame.php';
