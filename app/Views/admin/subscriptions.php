<?php $tabs = ['' => 'Tous', 'active' => 'Actifs', 'past_due' => 'Impayés', 'suspended' => 'Suspendus', 'pending' => 'En attente', 'cancelled' => 'Résiliés']; ?>
<div class="dhead">
  <div><span class="label">Facturation</span><h1>Abonnements trimestriels</h1><p>Le prélèvement automatique n'est actif qu'avec un consentement enregistré et un mandat accepté par le prestataire.</p></div>
</div>
<nav class="tabs" aria-label="Filtrer par statut">
  <?php foreach ($tabs as $k => $lbl): $n = $k === '' ? array_sum($counts) : (int) ($counts[$k] ?? 0); ?>
  <a href="<?= e(url('/admin/abonnements' . ($k ? '?statut=' . $k : ''))) ?>" class="<?= $status === $k ? 'is-active' : '' ?>"><?= e($lbl) ?><em><?= $n ?></em></a>
  <?php endforeach; ?>
</nav>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Référence</th><th>Participant</th><th>Formation</th><th>Renouvellement</th><th>Trimestres</th><th>Période en cours</th><th>Prochaine échéance</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><?= e($s['reference']) ?></td>
        <td><strong><?= e($s['last_name'] . ' ' . $s['first_name']) ?></strong><br><span class="small muted"><?= e($s['email']) ?></span></td>
        <td><?= e($s['course']) ?></td>
        <td><?php if ($s['renewal_mode'] === 'automatic'): ?>Automatique<br><span class="small muted">consenti le <?= e(fr_date($s['auto_renew_consent_at'])) ?> · mandat <?= e(status_label((string) $s['mandate_status'])) ?></span><?php else: ?>Manuel<?php endif; ?><?= $s['cancel_at_period_end'] ? '<br><span class="small muted">résilié en fin de période</span>' : '' ?></td>
        <td><?= (int) $s['paid_count'] ?> / <?= (int) $s['total_count'] ?> réglé(s)</td>
        <td><?= $s['current_period_start'] ? e(fr_date($s['current_period_start']) . ' au ' . fr_date($s['current_period_end'])) : '' ?></td>
        <td><?= $s['next_due_date'] ? e(fr_date($s['next_due_date'])) : '' ?></td>
        <td><?= badge($s['status']) ?></td>
        <td class="num"><?php if (!$s['cancel_at_period_end'] && in_array($s['status'], ['active', 'past_due', 'pending', 'suspended'], true) && App\Core\Auth::can('billing.manage')): ?><button class="btn btn--small" type="button" data-modal-open="cancel-<?= (int) $s['id'] ?>">Résilier</button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9"><div class="empty">Aucun abonnement.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
<?php foreach ($rows as $s): if ($s['cancel_at_period_end'] || !in_array($s['status'], ['active', 'past_due', 'pending', 'suspended'], true)) continue; ?>
<dialog class="modal" id="cancel-<?= (int) $s['id'] ?>" aria-labelledby="cancel-h-<?= (int) $s['id'] ?>">
  <form method="post" action="<?= e(url('/admin/abonnements/' . $s['id'] . '/resilier')) ?>">
    <?= csrf_field() ?>
    <div class="modal__head"><h2 class="h3" id="cancel-h-<?= (int) $s['id'] ?>">Résilier <?= e($s['reference']) ?></h2><button class="icon-btn" type="button" data-modal-close aria-label="Fermer">&times;</button></div>
    <div class="modal__body"><p>Les échéances à venir sont annulées et tout mandat de prélèvement est révoqué. L'accès reste ouvert jusqu'à la fin du trimestre réglé. Le participant est notifié.</p><div class="field"><label for="cr-<?= (int) $s['id'] ?>">Motif</label><input id="cr-<?= (int) $s['id'] ?>" name="reason" minlength="5" maxlength="255" required></div></div>
    <div class="modal__foot"><button class="btn" type="button" data-modal-close>Annuler</button><button class="btn btn--solid" type="submit">Résilier</button></div>
  </form>
</dialog>
<?php endforeach; ?>
