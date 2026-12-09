<?php $pages = max(1, (int) ceil($total / $per)); ?>
<div class="dhead">
  <div><span class="label">Traçabilité</span><h1>Journal d'audit</h1><p><?= (int) $total ?> entrée(s). Les actions sensibles du personnel sont enregistrées avec leur auteur, leur date et leur origine.</p></div>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/journal')) ?>">
  <div class="field"><label for="q">Recherche</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Action, objet ou e-mail"></div>
  <button class="btn btn--small" type="submit">Rechercher</button>
</form>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Date</th><th>Auteur</th><th>Action</th><th>Objet</th><th>Détails</th><th>Adresse IP</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $l): ?>
      <tr>
        <td><?= e(fr_date($l['created_at'], true)) ?></td>
        <td><?= $l['who'] ? e($l['who']) . '<br><span class="small muted">' . e($l['email']) . '</span>' : '<span class="muted">Système</span>' ?></td>
        <td><span class="code"><?= e($l['action']) ?></span></td>
        <td><?= e(trim(($l['entity_type'] ?? '') . ' ' . ($l['entity_id'] ?? ''))) ?></td>
        <td><?= $l['meta'] && $l['meta'] !== '[]' && $l['meta'] !== 'null' ? '<span class="code">' . e(mb_substr((string) $l['meta'], 0, 160)) . '</span>' : '' ?></td>
        <td><span class="code"><?= e($l['ip_address'] ?? '') ?></span></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6"><div class="empty">Aucune entrée.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="Pagination">
    <?php if ($page > 1): ?><a class="btn btn--small" href="<?= e(url('/admin/journal?' . http_build_query(['q' => $q, 'page' => $page - 1]))) ?>">Précédent</a><?php endif; ?>
    <span>Page <?= (int) $page ?> sur <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="btn btn--small" href="<?= e(url('/admin/journal?' . http_build_query(['q' => $q, 'page' => $page + 1]))) ?>">Suivant</a><?php endif; ?>
  </nav>
  <?php endif; ?>
</section>
