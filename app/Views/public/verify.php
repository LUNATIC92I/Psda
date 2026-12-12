<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><span>Vérification</span></nav>
    <h1 class="h1">Vérifier l'authenticité d'un certificat.</h1>
    <p class="lede">Saisissez le code de vérification ou le numéro figurant sur le certificat, ou scannez son QR code.</p>
  </div>
</header>
<section class="sec sec--tight">
  <div class="wrap">
    <form class="verify-card" method="get" action="<?= e(url('/verification')) ?>" style="margin-bottom:40px">
      <div class="field" style="text-align:left"><label for="code">Code de vérification ou numéro de certificat</label><input id="code" name="code" value="<?= e($code ?? '') ?>" required autocomplete="off" placeholder="Ex. 7KQ2M9PXA4TB"></div>
      <button class="btn btn--solid" type="submit" style="margin-top:24px">Vérifier</button>
    </form>
    <?php if ($searched): ?>
      <?php $att = $att ?? null; if ($att && $att['status'] === 'issued'): ?>
      <div class="verify-card" data-aos="fade-up">
        <div class="seal-ok"><i class="fa-solid fa-check"></i></div>
        <span class="label">Attestation authentique</span>
        <h2 class="h2" style="margin-top:14px"><?= e($att['holder_name']) ?></h2>
        <p class="muted">a la qualité de</p>
        <p class="h3"><?= e($att['quality']) ?> de l'académie</p>
        <dl>
          <dt>Numéro</dt><dd><?= e($att['number']) ?></dd>
          <dt>Date de délivrance</dt><dd><?= e(fr_date($att['issued_at'])) ?></dd>
          <dt>Signataire</dt><dd><?= e($att['signatory_name'] . ', ' . $att['signatory_role']) ?></dd>
          <dt>Nature</dt><dd>Attestation de qualité de fondateur</dd>
        </dl>
        <p class="small muted" style="margin-top:24px">Cette attestation établit une qualité au sein de l'académie. Elle n'atteste d'aucune formation suivie et ne constitue ni un diplôme, ni une habilitation.</p>
      </div>
      <?php elseif ($att): ?>
      <div class="verify-card"><div class="seal-ok seal-ko"><i class="fa-solid fa-xmark"></i></div><span class="label">Attestation révoquée</span><h2 class="h2" style="margin-top:14px">Cette attestation n'est plus valide.</h2><p class="muted">Révoquée le <?= e(fr_date($att['revoked_at'])) ?>. Pour toute question, contactez le secrétariat académique.</p></div>
      <?php elseif ($cert && $cert['status'] === 'issued'): ?>
      <div class="verify-card" data-aos="fade-up">
        <div class="seal-ok"><i class="fa-solid fa-check"></i></div>
        <span class="label">Certificat authentique</span>
        <h2 class="h2" style="margin-top:14px"><?= e($cert['holder_name']) ?></h2>
        <p class="muted">a suivi et validé la formation</p>
        <p class="h3"><?= e($cert['course_title']) ?></p>
        <dl>
          <dt>Numéro</dt><dd><?= e($cert['number']) ?></dd>
          <dt>Date de délivrance</dt><dd><?= e(fr_date($cert['issued_at'])) ?></dd>
          <dt>Visé par</dt><dd><?= e($cert['signatory_name']) ?></dd>
          <dt>Nature</dt><dd>Certificat de formation professionnelle continue</dd>
        </dl>
        <p class="small muted" style="margin-top:24px">Ce certificat atteste d'un parcours de formation à la PSDA. Il ne constitue ni un diplôme d'État ni une habilitation.</p>
      </div>
      <?php elseif ($cert && $cert['status'] === 'revoked'): ?>
      <div class="verify-card"><div class="seal-ok seal-ko"><i class="fa-solid fa-xmark"></i></div><span class="label">Certificat révoqué</span><h2 class="h2" style="margin-top:14px">Ce certificat n'est plus valide.</h2><p class="muted">Révoqué le <?= e(fr_date($cert['revoked_at'])) ?>. Pour toute question, contactez le secrétariat académique.</p></div>
      <?php else: ?>
      <div class="verify-card"><div class="seal-ok seal-ko"><i class="fa-solid fa-question"></i></div><span class="label">Aucun résultat</span><h2 class="h2" style="margin-top:14px">Aucun certificat ni aucune attestation ne correspond à ce code.</h2><p class="muted">Vérifiez la saisie. Un certificat introuvable ne doit pas être considéré comme authentique.</p></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
