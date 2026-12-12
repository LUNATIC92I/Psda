<?php
$of = ['Fondateur' => 'Fondateur de l\'académie', 'Fondatrice' => 'Fondatrice de l\'académie', 'Cofondateur' => 'Cofondateur de l\'académie', 'Cofondatrice' => 'Cofondatrice de l\'académie'][$a['quality']] ?? $a['quality'];
$ids = array_filter([legal('legal_form'), legal('legal_rccm') !== '' ? 'RCCM ' . legal('legal_rccm') : '', legal('legal_city')]);
?>
<style>@media print { @page { size: A4 landscape; margin: 0; } }</style>
<div class="sheet sheet--landscape">
  <div class="cert">
    <div class="cert__in">
      <?php if ($a['status'] === 'revoked'): ?><div class="watermark" style="color:rgba(142,59,46,.25);font-size:80px;transform:rotate(-18deg)">RÉVOQUÉE</div><?php endif; ?>
      <?= svg_inline('emblem', 'cert__seal') ?>
      <div class="cert__academy"><?= e(legal('legal_name')) ?></div>
      <div class="cert__kind">Attestation de qualité de fondateur</div>
      <div class="cert__intro">L'académie atteste que</div>
      <div class="cert__name"><?= e($a['holder_name']) ?></div>
      <div class="cert__intro">a la qualité de</div>
      <div class="cert__course"><?= e($of) ?></div>
      <p class="cert__text"><?= $a['founded_on'] ? 'Académie fondée le ' . e(fr_date($a['founded_on'])) . '. ' : '' ?>La présente attestation est délivrée pour servir et valoir ce que de droit.<?= $ids ? '<br>' . e(implode(' · ', $ids)) : '' ?></p>
      <div class="cert__foot">
        <div class="cert__meta"><span class="k">Numéro</span><?= e($a['number']) ?><br><span class="k" style="margin-top:2mm">Délivrée le</span><?= e(fr_date($a['issued_at'])) ?></div>
        <div class="cert__qr"><div data-qr="<?= e($url) ?>" data-size="92"></div><div style="margin-top:1.5mm">Vérification : <?= e(preg_replace('~^https?://~', '', $url)) ?></div></div>
        <div class="cert__sign"><div class="sig"><?= e($a['signatory_name']) ?></div><div class="line"><?= e($a['signatory_role']) ?>, pour l'académie</div></div>
      </div>
      <div class="cert__disclaimer">Cette attestation établit une qualité au sein de l'académie. Elle n'atteste d'aucune formation suivie et ne constitue ni un diplôme, ni une habilitation, ni une autorisation d'exercer.</div>
    </div>
  </div>
</div>
