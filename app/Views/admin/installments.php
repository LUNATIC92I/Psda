<?php $tabs = ['a-venir' => 'À venir', 'retard' => 'En retard', 'echecs' => 'Échecs de paiement', 'reglees' => 'Réglées']; ?>
<div class="dhead">
  <div><span class="label">Facturation</span><h1>Échéancier</h1><p>Rappel envoyé <?= (int) App\Core\Env::get('BILLING_REMINDER_DAYS', 7) ?> jours avant chaque échéance ; suspension après <?= (int) App\Core\Env::get('BILLING_GRACE_DAYS', 10) ?> jours de retard.</p></div>
  <?php if (App\Core\Auth::can('exports.run')): ?><div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/export/echeances?format=xlsx')) ?>" data-no-transition>Exporter</a></div><?php endif; ?>
</div>
<nav class="tabs" aria-label="Filtrer les échéances">
  <?php foreach ($tabs as $k => $lbl): ?><a href="<?= e(url('/admin/echeances?vue=' . $k)) ?>" class="<?= $filter === $k ? 'is-active' : '' ?>"><?= e($lbl) ?></a><?php endforeach; ?>
</nav>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Échéance</th><th>Participant</th><th>Trimestre</th><th>Mode</th><th class="num">Montant</th><th>Tentatives</th><th>Rappel</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i): ?>
      <tr>
        <td><?= e(fr_date($i['due_date'])) ?></td>
        <td><strong><?= e($i['last_name'] . ' ' . $i['first_name']) ?></strong><br><span class="small muted"><?= e($i['sub_ref']) ?></span></td>
        <td>N° <?= (int) $i['sequence'] ?><br><span class="small muted"><?= e(fr_date($i['period_start']) . ' au ' . fr_date($i['period_end'])) ?></span></td>
        <td><?= $i['renewal_mode'] === 'automatic' ? 'Prélèvement autorisé' : 'Paiement manuel' ?></td>
        <td class="num"><?= e(money($i['amount'])) ?></td>
        <td><?= (int) $i['attempts'] ?><?= $i['next_retry_at'] ? '<br><span class="small muted">nouvel essai ' . e(fr_date($i['next_retry_at'])) . '</span>' : '' ?></td>
        <td><?= $i['reminder_sent_at'] ? e(fr_date($i['reminder_sent_at'])) : '' ?></td>
        <td><?= badge($i['status']) ?><?= $i['paid_at'] ? '<br><span class="small muted">' . e(fr_date($i['paid_at'])) . '</span>' : '' ?></td>
        <td class="num"><?php if (!in_array($i['status'], ['paid', 'cancelled'], true) && App\Core\Auth::can('billing.manage')): ?><form class="inline-form" method="post" action="<?= e(url('/admin/echeances/' . $i['id'] . '/relance')) ?>"><?= csrf_field() ?><input type="hidden" name="vue" value="<?= e($filter) ?>"><button class="btn btn--small" type="submit">Relancer</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9"><div class="empty">Aucune échéance dans cette vue.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
