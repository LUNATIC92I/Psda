<style>@media print { @page { size: A4 landscape; margin: 0; } }</style>
<div class="sheet sheet--landscape">
  <div class="cert">
    <div class="cert__in">
      <?php if ($cert['status'] === 'revoked'): ?><div class="watermark" style="color:rgba(142,59,46,.25);font-size:80px;transform:rotate(-18deg)">RÉVOQUÉ</div><?php endif; ?>
      <?= svg_inline('emblem', 'cert__seal') ?>
      <div class="cert__academy">Presidential Security &amp; Diplomatic Academy</div>
      <div class="cert__kind"><?= $cert['kind'] === 'attendance' ? 'Attestation de participation' : 'Certificat de formation' ?></div>
      <div class="cert__intro">La Direction des études certifie que</div>
      <div class="cert__name"><?= e($cert['holder_name']) ?></div>
      <div class="cert__intro">a suivi avec assiduité et validé l'ensemble des enseignements du</div>
      <div class="cert__course"><?= e($cert['course_title']) ?></div>
      <p class="cert__text">après réussite aux évaluations de chaque module obligatoire<?= $cert['final_score'] !== null ? ', avec une moyenne de ' . e(number_format((float) $cert['final_score'], 1, ',', '')) . ' %' : '' ?>, et validation finale du parcours par un formateur habilité de l'académie.</p>
      <div class="cert__foot">
        <div class="cert__meta"><span class="k">Numéro</span><?= e($cert['number']) ?><br><span class="k" style="margin-top:2mm">Délivré le</span><?= e(fr_date($cert['issued_at'])) ?></div>
        <div class="cert__qr"><div data-qr="<?= e($url) ?>" data-size="92"></div><div style="margin-top:1.5mm">Vérification : <?= e(preg_replace('~^https?://~', '', $url)) ?></div></div>
        <div class="cert__sign"><div class="sig"><?= e($cert['signatory_name']) ?></div><div class="line">Formateur habilité, pour la Direction des études</div></div>
      </div>
      <div class="cert__disclaimer">Ce certificat atteste d'un parcours de formation professionnelle continue dispensé par la PSDA. Il ne constitue ni un diplôme d'État, ni une habilitation, ni une autorisation d'exercer.</div>
    </div>
  </div>
</div>
