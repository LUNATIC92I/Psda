<div class="dhead"><div><span class="label">Documents</span><h1>Certificats</h1><p>Le certificat est délivré après validation des modules obligatoires, réussite aux évaluations et visa d'un formateur habilité.</p></div></div>
<?php foreach ($certs as $c): ?>
<section class="panel panel--ink">
  <div class="panel__head"><h2><?= e($c['course_title']) ?></h2><?= badge($c['status']) ?></div>
  <p>N° <?= e($c['number']) ?> · délivré le <?= e(fr_date($c['issued_at'])) ?> · visé par <?= e($c['signatory_name']) ?></p>
  <?php if ($c['status'] === 'issued'): ?><a class="btn btn--small" href="<?= e(url('/espace/certificats/' . $c['number'])) ?>" target="_blank" rel="noopener" data-no-transition><i class="fa-regular fa-file-pdf"></i> Télécharger le certificat</a> <a class="btn btn--small" href="<?= e(url('/verification/' . $c['verification_code'])) ?>" target="_blank" rel="noopener">Page de vérification</a><?php endif; ?>
</section>
<?php endforeach; ?>
<?php foreach ($enrollments as $en): if ($en['status'] === 'completed') continue; ?>
<section class="panel">
  <div class="panel__head"><h2><?= e($en['title']) ?></h2><?= $en['eligibility']['eligible'] ? '<span class="badge badge--ok">Éligible : en attente du visa</span>' : '<span class="badge badge--wait">En cours</span>' ?></div>
  <?php if ($en['eligibility']['missing']): ?><p class="muted">Conditions restant à remplir :</p><ul class="list"><?php foreach (array_slice($en['eligibility']['missing'], 0, 8) as $mi): ?><li><?= e($mi) ?></li><?php endforeach; ?></ul>
  <?php else: ?><p>Toutes les conditions pédagogiques sont remplies. Votre dossier est transmis au formateur habilité pour validation finale.</p><?php endif; ?>
</section>
<?php endforeach; ?>
<?php if (!$certs && !$enrollments): ?><p class="empty">Aucun certificat pour le moment.</p><?php endif; ?>
