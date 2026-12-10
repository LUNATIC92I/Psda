<?php
$pedCount = array_sum(array_map('count', $plan['pedagogy']));
$profCount = array_sum(array_map('count', $plan['profiles']));
$activeAccounts = count(array_filter($accounts, fn ($a) => $a['status'] === 'active'));
$pedLabels = ['resources' => 'ressource(s)', 'course_sessions' => 'séance(s)', 'assessments' => 'évaluation(s)', 'lessons' => 'leçon(s)', 'chapters' => 'chapitre(s)', 'modules' => 'module(s)', 'courses' => 'formation(s)'];
$summary = fn (array $part, array $labels) => implode(', ', array_filter(array_map(fn ($t) => count($part[$t]) ? count($part[$t]) . ' ' . $labels[$t] : '', array_keys($part))));
?>
<div class="dhead">
  <div><span class="label">Administration</span><h1>Données de démonstration</h1><p>Contenus et profils livrés pour illustrer la plateforme. Ils portent l'indicateur DÉMO dans l'administration et ne représentent ni un programme officiel ni des personnes réelles.</p></div>
</div>

<div class="cols">
  <div class="c-8">
    <section class="panel">
      <div class="panel__head"><h2>Contenus pédagogiques de démonstration</h2></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Type</th><th class="num">Éléments</th><th class="num">Archivés</th></tr></thead>
        <tbody><?php foreach ($counts as $c): ?><tr><td><?= e($c['label']) ?></td><td class="num"><?= (int) $c['total'] ?></td><td class="num"><?= $c['archived'] === null ? '<span class="muted">·</span>' : (int) $c['archived'] ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Profils fictifs et comptes de démonstration</h2></div>
      <h3 class="demo-sub">Comptes de connexion</h3>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Compte</th><th>Rôle</th><th class="num">Transactions</th><th>État</th></tr></thead>
        <tbody>
        <?php foreach ($accounts as $a): ?><tr><td><?= e($a['first_name'] . ' ' . $a['last_name']) ?> <?= demo_badge(1) ?><br><span class="small muted"><?= e($a['email']) ?></span></td><td><?= e($a['role_name']) ?></td><td class="num"><?= (int) $a['transactions'] ?></td><td><?= $a['status'] === 'active' ? '<span class="badge badge--ok">Actif</span>' : '<span class="badge badge--muted">Désactivé</span>' ?></td></tr><?php endforeach; ?>
        <?php if (!$accounts): ?><tr><td colspan="4"><div class="empty">Aucun compte de démonstration.</div></td></tr><?php endif; ?>
        </tbody>
      </table></div>
      <p class="field-hint">Les comptes ne sont jamais supprimés : leurs paiements de test et leurs historiques restent consultables. Ils sont seulement désactivés.</p>
      <h3 class="demo-sub">Formateurs et personnel fictifs</h3>
      <ul class="list">
        <?php foreach ($trainers as $t): ?><li><span><?= e($t['first_name'] . ' ' . $t['last_name']) ?> <?= demo_badge(1) ?> <span class="small muted">formateur · <?= e($t['title']) ?></span></span><?= person_badge($t['status']) ?></li><?php endforeach; ?>
        <?php foreach ($staff as $s): ?><li><span><?= e($s['first_name'] . ' ' . $s['last_name']) ?> <?= demo_badge(1) ?> <span class="small muted">personnel · <?= e($s['position']) ?></span></span><?= person_badge($s['status']) ?></li><?php endforeach; ?>
        <?php if (!$trainers && !$staff): ?><li class="muted">Aucun profil fictif.</li><?php endif; ?>
      </ul>
    </section>

    <?php if ($plan['blocked']): ?>
    <section class="panel">
      <div class="panel__head"><h2>Éléments protégés</h2></div>
      <p class="small">Ces éléments de démonstration sont liés à des données qui doivent être conservées. Ils ne seront pas supprimés ; ils peuvent être archivés.</p>
      <ul class="list"><?php foreach ($plan['blocked'] as [$type, $label, $why]): ?><li><span><strong><?= e($type) ?></strong> · <?= e($label) ?><br><span class="small muted"><?= e($why) ?></span></span></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
  </div>

  <div class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Visibilité publique</h2></div>
      <p class="small"><?= $demoPublic ? 'Le programme de démonstration est <strong>visible</strong> sur le site et dans le formulaire de candidature, avec la mention « Programme de démonstration ».' : 'Le programme de démonstration est <strong>masqué</strong> du site public et du formulaire de candidature.' ?></p>
      <form method="post" action="<?= e(url('/admin/demo/visibilite')) ?>" data-confirm="<?= $demoPublic ? 'Masquer le programme de démonstration du site public ? Les participants déjà inscrits gardent leur accès.' : 'Afficher le programme de démonstration sur le site public, avec la mention « démonstration » ?' ?>">
        <?= csrf_field() ?><input type="hidden" name="public" value="<?= $demoPublic ? '0' : '1' ?>">
        <button class="btn btn--small<?= $demoPublic ? ' btn--solid' : '' ?>" type="submit"><?= $demoPublic ? 'Masquer du site' : 'Afficher sur le site' ?></button>
      </form>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Adopter comme programme officiel</h2></div>
      <?php if ($adoptable): ?>
      <p class="small">Si la direction pédagogique a relu ce programme et décide d'en faire le programme de l'académie, l'indicateur DÉMO est retiré des formations, modules, chapitres, leçons, évaluations et documents :</p>
      <ul class="list small"><?php foreach ($adoptable as $c): ?><li><?= e($c['title']) ?> <?= workflow_badge($c['status']) ?></li><?php endforeach; ?></ul>
      <p class="field-hint">Les formateurs fictifs et la direction de démonstration sont détachés ; affectez ensuite vos formateurs réels. Les séances de démonstration et les comptes de test ne changent pas. Une sauvegarde est écrite au préalable.</p>
      <form method="post" action="<?= e(url('/admin/demo/adopter')) ?>" data-confirm="Adopter ce programme comme programme officiel de l'académie ? Il sera présenté sans la mention « démonstration » sur le site public.">
        <?= csrf_field() ?><input type="hidden" name="confirmed" value="1">
        <div class="field"><label for="dm-aw">Saisissez <?= e($adoptWord) ?> pour confirmer</label><input id="dm-aw" name="confirm_word" required autocomplete="off" pattern="<?= e($adoptWord) ?>"></div>
        <button class="btn btn--small btn--solid" type="submit">Adopter le programme</button>
      </form>
      <?php else: ?>
      <p class="small muted">Aucune formation de démonstration à adopter.</p>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Archiver</h2></div>
      <p class="small">Passe toutes les formations, modules, chapitres, leçons et évaluations de démonstration au statut « Archivé ». Opération réversible élément par élément, historisée.</p>
      <form method="post" action="<?= e(url('/admin/demo/archiver')) ?>" data-confirm="Archiver tous les contenus pédagogiques de démonstration ? Les étudiants n'y auront plus accès.">
        <?= csrf_field() ?><input type="hidden" name="confirmed" value="1">
        <button class="btn btn--small" type="submit">Archiver les contenus</button>
      </form>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Comptes de démonstration</h2></div>
      <p class="small"><?= $activeAccounts ?> compte(s) actif(s). La désactivation empêche la connexion sans rien effacer. Votre propre compte n'est jamais modifié.</p>
      <form method="post" action="<?= e(url('/admin/demo/comptes')) ?>" data-confirm="<?= $activeAccounts ? 'Désactiver les comptes de démonstration ? Ils ne pourront plus se connecter.' : 'Réactiver les comptes de démonstration ?' ?>">
        <?= csrf_field() ?><input type="hidden" name="confirmed" value="1"><input type="hidden" name="mode" value="<?= $activeAccounts ? 'disable' : 'enable' ?>">
        <button class="btn btn--small" type="submit"><?= $activeAccounts ? 'Désactiver les comptes' : 'Réactiver les comptes' ?></button>
      </form>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Supprimer définitivement</h2></div>
      <p class="small">Une sauvegarde complète au format JSON est écrite avant toute suppression ; l'opération se fait en une seule transaction. Les utilisateurs, inscriptions, paiements, factures et certificats ne sont jamais supprimés.</p>
      <form method="post" action="<?= e(url('/admin/demo/supprimer')) ?>" data-confirm="Supprimer définitivement les éléments de démonstration sélectionnés ? Une sauvegarde sera créée au préalable.">
        <?= csrf_field() ?><input type="hidden" name="confirmed" value="1">
        <fieldset class="fset"><legend>Catégorie</legend>
          <label class="check"><input type="radio" name="scope" value="pedagogy" checked<?= $pedCount ? '' : ' disabled' ?>> <span>Contenus pédagogiques<br><span class="small muted"><?= $pedCount ? e($summary($plan['pedagogy'], $pedLabels)) : 'rien de supprimable' ?></span></span></label>
          <label class="check"><input type="radio" name="scope" value="profiles"<?= $pedCount ? '' : ' checked' ?><?= $profCount ? '' : ' disabled' ?>> <span>Profils fictifs<br><span class="small muted"><?= $profCount ? count($plan['profiles']['trainers']) . ' formateur(s), ' . count($plan['profiles']['staff_members']) . ' fiche(s) du personnel' : 'rien de supprimable' ?></span></span></label>
        </fieldset>
        <div class="field"><label for="dm-cw">Saisissez <?= e($confirmWord) ?> pour confirmer</label><input id="dm-cw" name="confirm_word" required autocomplete="off" pattern="<?= e($confirmWord) ?>"></div>
        <button class="btn btn--small btn--danger" type="submit"<?= $pedCount + $profCount ? '' : ' disabled' ?>>Supprimer</button>
      </form>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Sauvegardes</h2></div>
      <ul class="list">
        <?php foreach ($backups as $b): ?><li><a href="<?= e(url('/admin/demo/sauvegardes/' . $b['name'])) ?>" data-no-transition><?= e($b['name']) ?></a><span class="small muted"><?= e(fr_date(date('Y-m-d H:i:s', $b['time']), true)) ?> · <?= e(number_format($b['size'] / 1024, 0, ',', ' ')) ?> Ko</span></li><?php endforeach; ?>
        <?php if (!$backups): ?><li class="muted small">Aucune sauvegarde pour l'instant.</li><?php endif; ?>
      </ul>
    </section>
  </div>
</div>
