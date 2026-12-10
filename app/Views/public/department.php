<?php
$romans = ['I','II','III','IV','V','VI','VII','VIII'];
$isSec = $dept === 'security';
?>
<header class="page-head <?= $isSec ? 'page-head--ink' : 'page-head--green' ?>" style="padding-bottom:0;overflow:hidden">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><span>Départements</span></nav>
    <div class="grid" style="align-items:end;margin-top:30px">
      <div style="grid-column:1 / span 7">
        <span class="label" style="color:var(--bronze-soft)">Département</span>
        <h1 class="display" style="margin-top:14px"><?= $isSec ? 'Presidential<br><em>Security</em>' : 'Diplomatic<br><em>Protocol</em>' ?></h1>
        <p class="lede" style="margin-bottom:60px"><?= $isSec
          ? 'Un département consacré à la protection des hautes personnalités et à la sécurité des institutions. Rigueur de l\'analyse, sens de l\'organisation, maîtrise de soi : nos enseignements forment des cadres capables de préparer, coordonner et rendre compte.'
          : 'Un département consacré à l\'art du cérémonial et des relations entre États. Préséance, étiquette, visites officielles et sommets : nos enseignements transmettent la précision et l\'élégance qu\'exige la représentation institutionnelle.' ?></p>
      </div>
      <div style="grid-column:8 / span 5;align-self:stretch;min-height:360px;position:relative" class="dept-visual">
        <div style="position:absolute;inset:0 calc(var(--gutter) * -1) 0 0"><?= photo($isSec ? 'briefing' : 'delegation', $isSec ? 'Exercice de coordination sur table' : 'Cour d\'honneur et mâts', 'cover-img') ?></div>
      </div>
    </div>
  </div>
</header>
<?= App\Core\View::partial('partials/demo-notice', ['items' => array_merge($modules, $course ? [$course] : [])]) ?>

<section class="sec">
  <div class="wrap">
    <div class="sec-head"><div class="sec-head__k"><span class="label">Enseignements</span></div><div class="sec-head__t"><h2 class="h1">Les modules du département</h2></div></div>
    <div class="index">
      <?php foreach ($modules as $m): ?>
      <a class="index__row" href="<?= e(url('/formations/' . $m['slug'])) ?>" data-aos="fade-up">
        <span class="index__num"><?= e($romans[$m['number'] - 1]) ?></span>
        <span class="index__title"><?= e($m['title']) ?></span>
        <span class="index__desc"><?= e($m['summary']) ?></span>
        <span class="index__meta"><?= (int) $m['duration_hours'] ?> heures</span>
        <span class="index__go" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($course): ?>
<section class="sec sec--paper">
  <div class="wrap pricing">
    <div class="pricing__main">
      <span class="label">Le cycle</span>
      <h2 class="h1" style="margin-top:14px"><?= e($course['title']) ?></h2>
      <p class="lede"><?= e($course['summary']) ?></p>
    </div>
    <div class="pricing__table">
      <dl class="facts" style="position:static">
        <dt>Durée</dt><dd><?= (int) $course['duration_months'] ?> mois, soit <?= (int) ceil($course['duration_months'] / 3) ?> trimestres</dd>
        <dt>Frais de formation</dt><dd><?= e(money($course['price_per_quarter'])) ?> par trimestre</dd>
        <dt>Format</dt><dd>Enseignements en ligne, ateliers et exercices en présentiel</dd>
      </dl>
      <a class="btn btn--solid" style="margin-top:24px" href="<?= e(url('/inscription?course=' . (int) $course['id'])) ?>">Candidater à ce cycle <span class="arrow"></span></a>
    </div>
  </div>
</section>
<?php endif; ?>
