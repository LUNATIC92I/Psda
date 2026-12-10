<?php /** Public notice shown whenever demonstration content is visible on the site ($items: rows carrying is_demo). */
$hasDemo = false;
foreach ($items ?? [] as $row) { if (!empty($row['is_demo'])) { $hasDemo = true; break; } }
if (!$hasDemo) { return; } ?>
<div class="wrap"><div class="alert alert--test demo-public" role="note"><strong>Programme de démonstration.</strong> Les formations et modules marqués comme tels illustrent le fonctionnement de la plateforme. Ils ne constituent pas l'offre officielle de l'académie, dont le programme définitif sera publié après validation.</div></div>
