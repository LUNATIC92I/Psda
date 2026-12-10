<?php
$perms = ['/admin/etablissement' => 'institution.manage', '/admin/demo' => 'demo.manage', '/admin/utilisateurs' => 'users.manage',
    '/admin/formations' => 'courses.manage', '/admin/modules' => 'courses.manage', '/admin/calendrier' => 'sessions.manage'];
$allowed = function (?string $link) use ($perms): bool {
    if ($link === null) {
        return false;
    }
    foreach ($perms as $prefix => $perm) {
        if (str_starts_with($link, $prefix)) {
            return App\Core\Auth::can($perm);
        }
    }
    return false;
};
$levels = [
    'blocker' => ['À régler avant l\'ouverture', 'badge--alert', 'fa-solid fa-circle-xmark'],
    'warning' => ['À vérifier', 'badge--wait', 'fa-solid fa-triangle-exclamation'],
    'ok' => ['Prêt', 'badge--ok', 'fa-solid fa-circle-check'],
];
?>
<div class="dhead">
  <div><span class="label">Administration</span><h1>Mise en service</h1>
    <p>Liste de contrôle avant l'ouverture au public, établie à partir de la configuration réelle du serveur et des données enregistrées. Les clés et mots de passe ne sont jamais affichés.</p></div>
</div>
<div class="kpis">
  <div class="kpi"><i class="kpi__i fa-solid fa-circle-xmark" aria-hidden="true"></i><span class="kpi__v"><?= (int) $counts['blocker'] ?></span><span class="kpi__l">À régler avant l'ouverture</span></div>
  <div class="kpi"><i class="kpi__i fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span class="kpi__v"><?= (int) $counts['warning'] ?></span><span class="kpi__l">À vérifier</span></div>
  <div class="kpi"><i class="kpi__i fa-solid fa-circle-check" aria-hidden="true"></i><span class="kpi__v"><?= (int) $counts['ok'] ?></span><span class="kpi__l">Points prêts</span></div>
</div>
<?php if ($counts['blocker'] === 0): ?>
<div class="alert demo-note">Aucun point bloquant. Relisez les points à vérifier avant d'ouvrir les inscriptions.</div>
<?php endif; ?>
<?php foreach ($groups as $title => $items): ?>
<section class="panel">
  <div class="panel__head"><h2><?= e($title) ?></h2></div>
  <ul class="list readiness">
    <?php foreach ($items as $i): [$label, $badge, $icon] = $levels[$i['level']]; ?>
    <li class="readiness__item readiness__item--<?= e($i['level']) ?>">
      <div class="readiness__text">
        <strong><i class="<?= e($icon) ?> <?= e($badge) ?>" aria-hidden="true"></i> <?= e($i['title']) ?></strong>
        <span class="small muted"><?= e($i['detail']) ?></span>
      </div>
      <div class="readiness__side">
        <span class="badge <?= e($badge) ?>"><?= e($label) ?></span>
        <?php if ($allowed($i['link'])): ?>
        <a class="btn btn--small" href="<?= e(url($i['link'])) ?>"><?= e($i['action'] ?? 'Ouvrir') ?></a>
        <?php elseif ($i['action'] && $i['link'] === null): ?>
        <span class="small muted"><?= e($i['action']) ?></span>
        <?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endforeach; ?>
