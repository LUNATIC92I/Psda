<?php $o = $GLOBALS['_old'] ?? []; $v = fn (string $k, string $d = '') => e((string) ($o[$k] ?? $d)); ?>
<div class="dhead">
  <div><span class="label">Administration</span><h1>Attestations de fondateur</h1>
    <p>Attestation de la qualité de fondateur de l'académie. Elle n'atteste d'aucune formation suivie et ne remplace pas un certificat de formation ; elle est vérifiable sur la page publique de vérification.</p></div>
</div>
<div class="cols">
  <div class="c-8">
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Attestations délivrées</h2></div>
      <table class="table">
        <thead><tr><th>Numéro</th><th>Titulaire</th><th>Qualité</th><th>Délivrée le</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $a): ?>
          <tr>
            <td><?= e($a['number']) ?><br><a class="small" href="<?= e(url('/verification/' . $a['verification_code'])) ?>" target="_blank" rel="noopener" data-no-transition>Page de vérification</a></td>
            <td><strong><?= e($a['holder_name']) ?></strong></td>
            <td><?= e($a['quality']) ?></td>
            <td><?= e(fr_date($a['issued_at'])) ?></td>
            <td><?= badge($a['status']) ?><?= $a['revoked_reason'] ? '<br><span class="small muted">' . e($a['revoked_reason']) . '</span>' : '' ?></td>
            <td class="num"><span class="row-actions"><a class="btn btn--small" href="<?= e(url('/admin/attestations/' . $a['id'])) ?>" data-no-transition>Document</a><?php if ($a['status'] === 'issued'): ?><button class="btn btn--small" type="button" data-modal-open="revoke-a-<?= (int) $a['id'] ?>">Révoquer</button><?php endif; ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$items): ?><tr><td colspan="6"><div class="empty">Aucune attestation délivrée.</div></td></tr><?php endif; ?>
        </tbody>
      </table>
    </section>
  </div>
  <div class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Délivrer une attestation</h2></div>
      <form method="post" action="<?= e(url('/admin/attestations')) ?>" data-validate data-confirm="Délivrer cette attestation ? Elle sera immédiatement vérifiable en ligne.">
        <?= csrf_field() ?>
        <div class="field"><label for="fa-holder">Nom du titulaire</label><input id="fa-holder" name="holder_name" value="<?= $v('holder_name') ?>" minlength="3" maxlength="170" required><?= field_error('holder_name') ?></div>
        <div class="field"><label for="fa-quality">Qualité</label><select id="fa-quality" name="quality" required><?php foreach ($qualities as $q): ?><option<?= ($o['quality'] ?? 'Fondateur') === $q ? ' selected' : '' ?>><?= e($q) ?></option><?php endforeach; ?></select><?= field_error('quality') ?></div>
        <div class="field"><label for="fa-date">Date de fondation <span class="muted small">(facultatif)</span></label><input id="fa-date" name="founded_on" type="date" value="<?= $v('founded_on') ?>" max="<?= e(date('Y-m-d')) ?>"><?= field_error('founded_on') ?></div>
        <div class="field"><label for="fa-sname">Nom du signataire</label><input id="fa-sname" name="signatory_name" value="<?= $v('signatory_name') ?>" minlength="3" maxlength="160" required><?= field_error('signatory_name') ?></div>
        <div class="field"><label for="fa-srole">Fonction du signataire</label><input id="fa-srole" name="signatory_role" value="<?= $v('signatory_role') ?>" minlength="3" maxlength="160" required placeholder="Ex. Directeur général"><?= field_error('signatory_role') ?></div>
        <p class="small muted">Saisissez uniquement des informations exactes : l'attestation est publique sur la page de vérification.</p>
        <div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Délivrer</button></div>
      </form>
    </section>
  </div>
</div>
<?php foreach ($items as $a): if ($a['status'] !== 'issued') continue; ?>
<dialog class="modal" id="revoke-a-<?= (int) $a['id'] ?>" aria-labelledby="revoke-a-h-<?= (int) $a['id'] ?>">
  <form method="post" action="<?= e(url('/admin/attestations/' . $a['id'] . '/revoquer')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="revoke-a-h-<?= (int) $a['id'] ?>">Révoquer <?= e($a['number']) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><p>La page de vérification publique affichera l'attestation comme révoquée. Cette action est journalisée.</p><div class="field"><label for="ra-<?= (int) $a['id'] ?>">Motif</label><input id="ra-<?= (int) $a['id'] ?>" name="reason" minlength="5" maxlength="255" required></div></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Révoquer</button></div>
  </form>
</dialog>
<?php endforeach; ?>
