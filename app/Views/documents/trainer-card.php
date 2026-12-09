<div class="cards">
  <div class="card card--trainer">
    <div class="card__top"><?= svg_inline('emblem') ?><div><strong>PSDA</strong><small>Presidential Security &amp; Diplomatic Academy</small></div><span class="card__type">Formateur</span></div>
    <div class="card__body">
      <div class="card__photo"><?= e(mb_substr($t['first_name'], 0, 1) . mb_substr($t['last_name'], 0, 1)) ?></div>
      <div><div class="card__name"><?= e($t['first_name']) ?><br><?= e($t['last_name']) ?></div><div class="card__meta"><?= e($t['title']) ?><br>N° <?= e($t['trainer_number']) ?><br><?= $t['can_certify'] ? 'Habilité à viser les certifications' : '' ?></div></div>
    </div>
  </div>
  <div class="card card--back">
    <div class="card__top"><span style="font-size:7px;letter-spacing:.2em;text-transform:uppercase;color:#A98752">Carte professionnelle de formateur</span></div>
    <div class="card__back-seal" aria-hidden="true"><?= svg_inline('emblem') ?></div>
    <div class="card__body"><div class="card__meta">Spécialité : <?= e($t['specialty']) ?><br><br>Carte délivrée par la PSDA pour l'exercice de missions pédagogiques. Elle ne confère aucune qualité officielle.</div></div>
  </div>
</div>
