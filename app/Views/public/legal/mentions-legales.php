<?php
$val = fn (string $k) => legal($k);
$rows = fn (array $keys) => array_filter(array_map(fn ($k) => [legal_fields()[$k][0], $val($k)], $keys), fn ($r) => $r[1] !== '');
$editor = $rows(['legal_name', 'legal_form', 'legal_capital', 'legal_rccm', 'legal_nif', 'legal_approval']);
$seat = trim(implode(', ', array_filter([$val('legal_address'), $val('legal_city'), $val('legal_country')])));
$missing = legal_missing();
?>
<?php if ($missing): ?><p class="small muted">Certaines informations légales de l'établissement sont en cours de publication.</p><?php endif; ?>
<h2>Éditeur</h2>
<dl class="legal-id">
  <?php foreach ($editor as [$label, $value]): ?><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd><?php endforeach; ?>
  <?php if ($seat !== ''): ?><dt>Siège social</dt><dd><?= e($seat) ?></dd><?php endif; ?>
  <?php if ($val('legal_phone') !== ''): ?><dt>Téléphone</dt><dd><?= e($val('legal_phone')) ?></dd><?php endif; ?>
  <?php if ($val('legal_email') !== ''): ?><dt>Contact</dt><dd><a href="mailto:<?= e($val('legal_email')) ?>"><?= e($val('legal_email')) ?></a></dd><?php endif; ?>
  <?php if ($val('legal_director') !== ''): ?><dt>Directeur de la publication</dt><dd><?= e($val('legal_director')) ?></dd><?php endif; ?>
</dl>
<p>La PSDA est un établissement privé de formation professionnelle continue.</p>
<h2>Hébergement</h2>
<?php if ($val('legal_host_name') !== ''): ?>
<p><?= e($val('legal_host_name')) ?><?= $val('legal_host_address') !== '' ? '<br>' . e($val('legal_host_address')) : '' ?></p>
<?php else: ?>
<p class="muted">Coordonnées de l'hébergeur en cours de publication.</p>
<?php endif; ?>
<h2>Propriété intellectuelle</h2>
<p>L'emblème, le monogramme, les textes et supports pédagogiques de la PSDA sont protégés. Toute reproduction sans autorisation est interdite.</p>
<h2>Nature des certificats</h2>
<p>Les certificats délivrés par la PSDA attestent d'un parcours de formation professionnelle continue. Ils ne constituent ni un diplôme d'État, ni une certification officielle, ni une habilitation, et ne donnent aucun droit d'intégrer un service de l'État.</p>
<h2>Absence de lien institutionnel</h2>
<p>La PSDA n'est rattachée à aucune présidence, aucun gouvernement ni aucune organisation internationale. Les illustrations du site ne représentent aucun lieu ni aucune autorité réels.</p>
