<?php use App\Core\Auth; ?>
<div class="dhead">
  <div><span class="label">Jury</span><h1>Certifications</h1><p>Certificats d'établissement délivrés par l'académie. Ils ne constituent ni un diplôme d'État ni une habilitation officielle.</p></div>
  <?php if (Auth::can('exports.run')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/export/certificats?format=xlsx')) ?>" data-no-transition>Exporter</a></div><?php endif; ?>
</div>
<?php if (Auth::can('certificates.issue') && !$canSign): ?>
<div class="alert">Votre compte n'est pas celui d'un formateur habilité : la signature d'une certification est réservée aux formateurs désignés signataires (rubrique Formateurs).</div>
<?php endif; ?>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Parcours en cours</h2><span class="small muted">Conditions : modules obligatoires terminés, évaluations validées, échéances à jour</span></div>
  <table class="table">
    <thead><tr><th>Participant</th><th>Formation</th><th>Progression</th><th>Éligibilité</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($candidates as $c): ?>
      <tr>
        <td><strong><?= e($c['last_name'] . ' ' . $c['first_name']) ?></strong><br><span class="small muted"><?= e($c['student_number'] ?? '') ?></span></td>
        <td><?= e($c['course']) ?></td>
        <td><?= (int) $c['progress'] ?> %</td>
        <td><?php if ($c['elig']['eligible']): ?><span class="badge badge--ok">Éligible</span><?= $c['elig']['average'] !== null ? ' <span class="small">moyenne ' . e(number_format((float) $c['elig']['average'], 1, ',', ' ')) . ' %</span>' : '' ?>
          <?php else: ?><span class="badge badge--muted">Incomplet</span>
            <details class="disclosure"><summary class="small"><?= count($c['elig']['missing']) ?> condition(s) manquante(s)</summary><ul class="missing"><?php foreach (array_slice($c['elig']['missing'], 0, 12) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></details>
          <?php endif; ?></td>
        <td class="num"><?php if ($c['elig']['eligible'] && $canSign && Auth::can('certificates.issue')): ?>
          <form class="inline-form" method="post" action="<?= e(url('/admin/certifications/' . $c['id'] . '/delivrer')) ?>" data-confirm="Délivrer le certificat ? Vous en serez le signataire."><?= csrf_field() ?><button class="btn btn--small btn--solid" type="submit">Délivrer</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$candidates): ?><tr><td colspan="5"><div class="empty">Aucun parcours en attente de certification.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<section class="panel table-wrap">
  <div class="panel__head"><h2>Certificats délivrés</h2></div>
  <table class="table">
    <thead><tr><th>Numéro</th><th>Titulaire</th><th>Formation</th><th>Signataire</th><th>Délivré le</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($issued as $ce): ?>
      <tr>
        <td><?= e($ce['number']) ?><br><a class="small" href="<?= e(url('/verification/' . $ce['verification_code'])) ?>" target="_blank" rel="noopener" data-no-transition>Page de vérification</a></td>
        <td><?= e($ce['holder_name']) ?></td><td><?= e($ce['course_title']) ?></td><td><?= e($ce['signatory_name']) ?></td><td><?= e(fr_date($ce['issued_at'])) ?></td>
        <td><?= badge($ce['status']) ?><?= $ce['revoked_reason'] ? '<br><span class="small muted">' . e($ce['revoked_reason']) . '</span>' : '' ?></td>
        <td class="num"><?php if ($ce['status'] === 'issued' && Auth::can('certificates.revoke')): ?><button class="btn btn--small" type="button" data-modal-open="revoke-<?= (int) $ce['id'] ?>">Révoquer</button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$issued): ?><tr><td colspan="7"><div class="empty">Aucun certificat délivré.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php foreach ($issued as $ce): ?>
      <?php if ($ce['status'] === 'issued' && Auth::can('certificates.revoke')): ?>
      <dialog class="modal" id="revoke-<?= (int) $ce['id'] ?>" aria-labelledby="revoke-h-<?= (int) $ce['id'] ?>">
        <form method="post" action="<?= e(url('/admin/certifications/' . $ce['id'] . '/revoquer')) ?>">
          <?= csrf_field() ?>
          <div class="modal__head"><h2 class="h3" id="revoke-h-<?= (int) $ce['id'] ?>">Révoquer <?= e($ce['number']) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
          <div class="modal__body"><p>La page de vérification publique affichera le certificat comme révoqué. Cette action est journalisée.</p><div class="field"><label for="rr-<?= (int) $ce['id'] ?>">Motif</label><input id="rr-<?= (int) $ce['id'] ?>" name="reason" minlength="5" maxlength="255" required></div></div>
          <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Révoquer</button></div>
        </form>
      </dialog>
      <?php endif; ?>
<?php endforeach; ?>
