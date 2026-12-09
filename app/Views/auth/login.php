<?php ob_start(); ?>
<span class="label">Espace participant et personnel</span>
<h1 class="h1" style="margin-top:14px">Connexion</h1>
<form method="post" action="<?= e(url('/connexion')) ?>" data-validate novalidate style="margin-top:30px">
  <?= csrf_field() ?>
  <div class="field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" value="<?= old('email') ?>" required autocomplete="username"></div>
  <div class="field" style="margin-top:22px"><label for="password">Mot de passe</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
  <div class="form-nav" style="border:0;padding-top:10px;align-items:center">
    <a class="small" href="<?= e(url('/mot-de-passe')) ?>">Mot de passe oublié</a>
    <button class="btn btn--solid" type="submit">Se connecter <span class="arrow"></span></button>
  </div>
</form>
<hr class="rule" style="margin:30px 0">
<p class="small muted">Pas encore de compte ? Le compte est créé lors du <a href="<?= e(url('/inscription')) ?>">dépôt de candidature</a>.</p>
<?php $inner = ob_get_clean(); include __DIR__ . '/_frame.php';
