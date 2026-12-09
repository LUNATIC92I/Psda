<?php use App\Core\Auth; ?>
<div class="dhead">
  <div><span class="label">N° <?= e($u['student_number']) ?></span><h1><?= e($u['first_name'] . ' ' . $u['last_name']) ?></h1><p><?= e($u['email']) ?><?= $u['phone'] ? ' · ' . e($u['phone']) : '' ?></p></div>
  <div class="dhead__actions">
    <?= badge($u['status']) ?>
    <?php if (Auth::can('students.manage')): ?>
    <form class="inline-form" method="post" action="<?= e(url('/admin/etudiants/' . $u['id'] . '/statut')) ?>" data-confirm="<?= $u['status'] === 'active' ? 'Suspendre ce compte ? La connexion sera bloquée.' : 'Réactiver ce compte ?' ?>"><?= csrf_field() ?><button class="btn btn--small" type="submit"><?= $u['status'] === 'active' ? 'Suspendre le compte' : 'Réactiver le compte' ?></button></form>
    <?php endif; ?>
    <a class="btn btn--small" href="<?= e(url('/admin/etudiants')) ?>">Retour</a>
  </div>
</div>
<div class="cols">
  <div class="c-5">
    <section class="panel">
      <div class="panel__head"><h2>Profil</h2></div>
      <dl class="dl">
        <dt>Naissance</dt><dd><?= $u['birth_date'] ? e(fr_date($u['birth_date'])) : '' ?></dd>
        <dt>Nationalité</dt><dd><?= e($u['nationality'] ?? '') ?></dd>
        <dt>Résidence</dt><dd><?= e($u['country_of_residence'] ?? '') ?></dd>
        <dt>Profession</dt><dd><?= e($u['profession'] ?? '') ?><?= $u['organization'] ? ' · ' . e($u['organization']) : '' ?></dd>
        <dt>Études</dt><dd><?= e($u['education_level'] ?? '') ?></dd>
        <dt>Dernière connexion</dt><dd><?= $u['last_login_at'] ? e(fr_date($u['last_login_at'], true)) : 'Jamais' ?></dd>
      </dl>
      <?php if (Auth::can('applications.manage')): foreach ($apps as $a): ?>
        <p class="small"><a href="<?= e(url('/admin/candidatures/' . $a['id'])) ?>">Candidature <?= e($a['number']) ?></a> · <?= badge($a['status']) ?></p>
      <?php endforeach; endif; ?>
    </section>
  </div>
  <div class="c-7">
    <?php foreach ($enrollments as $en): $st = $en['stats']; ?>
    <section class="panel panel--green">
      <div class="panel__head"><h2><?= e($en['title']) ?></h2><?= badge($en['status']) ?></div>
      <div class="progress"><span style="width:<?= (int) $st['percent'] ?>%"></span></div>
      <p class="small"><?= (int) $st['percent'] ?> % · <?= (int) $st['lessons_done'] ?> / <?= (int) $st['lessons'] ?> chapitres · <?= (int) $st['assessments_passed'] ?> / <?= (int) $st['assessments'] ?> évaluations validées</p>
    </section>
    <?php endforeach; ?>
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Résultats</h2></div>
      <table class="table">
        <thead><tr><th>Évaluation</th><th>Tentative</th><th class="num">Note</th><th>Résultat</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= (int) $r['attempt'] ?></td><td class="num"><?= e(number_format((float) $r['percent'], 1, ',', ' ')) ?> %</td><td><?= $r['passed'] ? '<span class="badge badge--ok">Validée</span>' : '<span class="badge badge--alert">Non validée</span>' ?></td><td><?= e(fr_date($r['submitted_at'], true)) ?></td></tr><?php endforeach; ?>
        <?php if (!$results): ?><tr><td colspan="5" class="muted">Aucun résultat.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </section>
    <?php if (Auth::can('billing.view')): ?>
    <section class="panel table-wrap">
      <div class="panel__head"><h2>Transactions</h2></div>
      <table class="table">
        <thead><tr><th>Référence</th><th>Date</th><th>Moyen</th><th class="num">Montant</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($txns as $t): ?><tr><td><?= e($t['reference']) ?><?= $t['is_test'] ? ' <span class="badge badge--test">Test</span>' : '' ?></td><td><?= e(fr_date($t['created_at'], true)) ?></td><td><?= e(str_replace('_', ' ', (string) $t['channel'])) ?></td><td class="num"><?= e(money($t['amount'])) ?></td><td><?= badge($t['status']) ?></td></tr><?php endforeach; ?>
        <?php if (!$txns): ?><tr><td colspan="5" class="muted">Aucune transaction.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </section>
    <?php endif; ?>
  </div>
</div>
