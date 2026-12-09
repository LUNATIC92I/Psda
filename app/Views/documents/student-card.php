<?php $url = absolute_url('/verification'); ?>
<div class="cards">
  <div class="card">
    <div class="card__top"><?= svg_inline('emblem') ?><div><strong>PSDA</strong><small>Presidential Security &amp; Diplomatic Academy</small></div><span class="card__type">Étudiant</span></div>
    <div class="card__body">
      <div class="card__photo"><?= e(mb_substr($p['first_name'], 0, 1) . mb_substr($p['last_name'], 0, 1)) ?></div>
      <div><div class="card__name"><?= e($p['first_name']) ?><br><?= e($p['last_name']) ?></div><div class="card__meta">N° <?= e($p['student_number']) ?><br><?= e($p['course_title']) ?><br>Valable jusqu'au <?= e(fr_date($p['current_period_end'])) ?></div></div>
    </div>
  </div>
  <div class="card card--back">
    <div class="card__top"><span style="font-size:7px;letter-spacing:.2em;text-transform:uppercase;color:#A98752">Carte d'étudiant</span></div>
    <div class="card__body">
      <div class="card__meta">Cette carte est personnelle. Elle atteste de l'inscription de son titulaire à une formation de la PSDA et ne confère aucune qualité officielle, aucun droit d'accès à des sites institutionnels et aucune habilitation.<br><br>Validité liée au règlement des échéances trimestrielles.</div>
      <div class="card__qr" data-qr="<?= e(absolute_url('/connexion')) ?>" data-size="56"></div>
    </div>
  </div>
</div>
