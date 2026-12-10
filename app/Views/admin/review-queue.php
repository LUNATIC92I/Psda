<?php
$types = ['course' => 'Formation', 'module' => 'Module', 'chapter' => 'Chapitre', 'lesson' => 'Leçon', 'assessment' => 'Évaluation'];
$reviewer = App\Core\Auth::can('content.review');
?>
<div class="dhead">
  <div><span class="label">Validation</span><h1><?= $reviewer ? 'Contenus à valider' : 'Mes contenus en cours' ?></h1>
    <p><?= $reviewer ? 'Contenus soumis par les formateurs et contenus validés en attente de publication. Ouvrez un élément pour le valider, demander des corrections ou le refuser.' : 'Contenus en préparation ou soumis à la direction académique. Les demandes de correction apparaissent avec leur motif.' ?></p></div>
</div>
<section class="panel table-wrap">
  <table class="table">
    <thead><tr><th>Type</th><th>Contenu</th><th>Module</th><th>Statut</th><th>Dernière note</th><th>Mis à jour</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e($types[$r['entity']]) ?></td>
          <td><strong><?= e($r['title']) ?></strong> <?= demo_badge((int) $r['is_demo']) ?></td>
          <td><?= e($r['module_title'] ?? '') ?></td>
          <td><?= workflow_badge($r['status']) ?></td>
          <td class="small"><?= e(mb_strimwidth((string) $r['comment'], 0, 120, '…')) ?></td>
          <td class="small"><?= $r['updated_at'] ? e(fr_ago($r['updated_at'])) : '' ?></td>
          <td class="num"><a class="btn btn--small<?= $r['status'] === 'pending' && $reviewer ? ' btn--solid' : '' ?>" href="<?= e(url($r['link'])) ?>"><?= $r['status'] === 'pending' && $reviewer ? 'Examiner' : 'Ouvrir' ?></a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7"><div class="empty">Aucun contenu en attente.</div></td></tr><?php endif; ?>
    </tbody>
  </table>
</section>
