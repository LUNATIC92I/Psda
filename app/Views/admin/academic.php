<?php $can = fn (string $p) => App\Core\Auth::can($p); ?>
<div class="dhead">
  <div><span class="label">Pilotage</span><h1>Pilotage académique</h1><p>Chiffres calculés à partir des données enregistrées, hors éléments archivés.<?= $k['demo'] ? ' Les contenus de démonstration sont inclus et signalés par l\'indicateur DÉMO.' : '' ?></p></div>
  <div class="dhead__actions"><?php if ($k['demo'] && $can('demo.manage')): ?><a class="btn btn--small" href="<?= e(url('/admin/demo')) ?>">Données de démonstration</a><?php endif; ?></div>
</div>

<div class="kpis" data-stagger>
  <a class="kpi kpi--link" href="<?= e(url('/admin/formations')) ?>"><i class="kpi__i fa-solid fa-layer-group" aria-hidden="true"></i><span class="kpi__v"><span data-count="<?= $k['courses'] ?>"><?= $k['courses'] ?></span><small class="kpi__s"> · <?= $k['courses_published'] ?> publiée(s)</small></span><span class="kpi__l">Formations</span></a>
  <a class="kpi kpi--link" href="<?= e(url('/admin/formations')) ?>"><i class="kpi__i fa-solid fa-book" aria-hidden="true"></i><span class="kpi__v" data-count="<?= $k['modules'] ?>"><?= $k['modules'] ?></span><span class="kpi__l">Modules · <?= $k['chapters'] ?> chapitre(s)</span></a>
  <div class="kpi"><i class="kpi__i fa-regular fa-file-lines" aria-hidden="true"></i><span class="kpi__v"><span data-count="<?= $k['lessons'] ?>"><?= $k['lessons'] ?></span><?php if ($k['lessons_empty']): ?><small class="kpi__s"> · <?= $k['lessons_empty'] ?> sans contenu</small><?php endif; ?></span><span class="kpi__l">Leçons</span></div>
  <a class="kpi kpi--link" href="<?= e(url('/admin/evaluations')) ?>"><i class="kpi__i fa-solid fa-list-check" aria-hidden="true"></i><span class="kpi__v" data-count="<?= $k['assessments'] ?>"><?= $k['assessments'] ?></span><span class="kpi__l">Évaluations</span></a>
  <?php if ($can('sessions.manage')): ?><a class="kpi kpi--link" href="<?= e(url('/admin/calendrier')) ?>"><?php else: ?><div class="kpi"><?php endif; ?><i class="kpi__i fa-regular fa-calendar" aria-hidden="true"></i><span class="kpi__v" data-count="<?= $k['sessions'] ?>"><?= $k['sessions'] ?></span><span class="kpi__l">Séances planifiées à venir</span><?= $can('sessions.manage') ? '</a>' : '</div>' ?>
  <?php if ($can('trainers.manage')): ?><a class="kpi kpi--link" href="<?= e(url('/admin/formateurs')) ?>"><?php else: ?><div class="kpi"><?php endif; ?><i class="kpi__i fa-solid fa-chalkboard-user" aria-hidden="true"></i><span class="kpi__v"><span data-count="<?= $k['trainers'] ?>"><?= $k['trainers'] ?></span><?php if ($k['trainers_pending']): ?><small class="kpi__s"> · <?= $k['trainers_pending'] ?> en attente</small><?php endif; ?></span><span class="kpi__l">Formateurs actifs</span><?= $can('trainers.manage') ? '</a>' : '</div>' ?>
  <?php if ($can('students.view')): ?><a class="kpi kpi--link" href="<?= e(url('/admin/etudiants')) ?>"><?php else: ?><div class="kpi"><?php endif; ?><i class="kpi__i fa-solid fa-user-graduate" aria-hidden="true"></i><span class="kpi__v" data-count="<?= $k['students'] ?>"><?= $k['students'] ?></span><span class="kpi__l">Étudiants inscrits</span><?= $can('students.view') ? '</a>' : '</div>' ?>
  <?php if ($can('content.review')): ?><a class="kpi kpi--link" href="<?= e(url('/admin/validation')) ?>"><?php else: ?><div class="kpi"><?php endif; ?><i class="kpi__i fa-solid fa-stamp" aria-hidden="true"></i><span class="kpi__v" data-count="<?= $k['pending'] ?>"><?= $k['pending'] ?></span><span class="kpi__l">Contenus en attente de validation</span><?= $can('content.review') ? '</a>' : '</div>' ?>
  <?php if ($can('grading.manage')): ?><a class="kpi kpi--link" href="<?= e(url('/admin/corrections')) ?>"><?php else: ?><div class="kpi"><?php endif; ?><i class="kpi__i fa-solid fa-pen-nib" aria-hidden="true"></i><span class="kpi__v" data-count="<?= $k['grading'] ?>"><?= $k['grading'] ?></span><span class="kpi__l">Copies à corriger</span><?= $can('grading.manage') ? '</a>' : '</div>' ?>
</div>

<div class="cols">
  <div class="c-8">
    <section class="panel">
      <div class="panel__head"><h2>Complétude des formations</h2></div>
      <?php foreach ($courses as $c): $comp = $c['completeness']; ?>
        <article class="acad-course">
          <header class="acad-course__head"><h3><a href="<?= e(url('/admin/formations/' . $c['id'])) ?>"><?= e($c['title']) ?></a></h3><span><?= demo_badge((int) $c['is_demo']) ?><?= workflow_badge($c['status']) ?></span></header>
          <?= App\Core\View::partial('admin/_completeness', ['comp' => $comp]) ?>
          <?php if ($comp['missing_fields']): ?><p class="small muted">À renseigner : <?= e(implode(', ', $comp['missing_fields'])) ?>.</p><?php endif; ?>
        </article>
      <?php endforeach; ?>
      <?php if (!$courses): ?><div class="empty">Aucune formation enregistrée. <a href="<?= e(url('/admin/formations')) ?>">Créer une formation</a>.</div><?php endif; ?>
    </section>
  </div>
  <div class="c-4">
    <section class="panel">
      <div class="panel__head"><h2>Prochaines séances</h2></div>
      <ul class="list">
        <?php foreach ($upcoming as $s): ?><li><span><?php if ($can('sessions.manage')): ?><a href="<?= e(url('/admin/calendrier/' . $s['id'])) ?>"><?= e($s['title']) ?></a><?php else: ?><?= e($s['title']) ?><?php endif; ?> <?= demo_badge((int) $s['is_demo']) ?><br><span class="small muted"><?= e(SESSION_KINDS[$s['kind']] ?? $s['kind']) ?><?= $s['course'] ? ' · ' . e($s['course']) : '' ?></span></span><span class="small"><?= e(fr_date($s['starts_at'], true)) ?></span></li><?php endforeach; ?>
        <?php if (!$upcoming): ?><li class="muted small">Aucune séance programmée.</li><?php endif; ?>
      </ul>
    </section>
  </div>
</div>
