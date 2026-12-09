<section class="sec">
  <div class="wrap intro">
    <div class="intro__aside"><span class="numeral"><?= (int) $status ?></span></div>
    <div class="intro__body">
      <h1 class="h1"><?= e($title) ?></h1>
      <p class="lede"><?= e($message ?: match ((int) $status) {
        403 => 'Cette page est réservée à des profils disposant des autorisations nécessaires.',
        404 => 'La page demandée n\'existe pas ou a été déplacée.',
        419 => 'Votre session a expiré. Rechargez la page puis recommencez.',
        default => 'Un incident technique est survenu. Nos équipes en ont été informées.',
      }) ?></p>
      <a class="btn btn--solid" href="<?= e(url('/')) ?>">Retour à l'accueil</a>
    </div>
  </div>
</section>
