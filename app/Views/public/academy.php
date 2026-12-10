<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><span>L'Académie</span></nav>
    <h1 class="h1">Une institution de formation au service des institutions.</h1>
    <p class="lede">Notre mission, nos principes et notre engagement envers les participants et leurs employeurs.</p>
  </div>
</header>
<section class="sec">
  <div class="wrap intro">
    <div class="intro__aside"><span class="numeral">I</span><hr class="rule--bronze"><span class="label label--plain">Mission</span></div>
    <div class="intro__body">
      <p class="lede">La PSDA forme des cadres capables d'assurer, dans le respect du droit, la sécurité des hautes personnalités et la qualité de la représentation institutionnelle.</p>
      <p>Nous réunissons des praticiens expérimentés et des pédagogues pour transmettre des méthodes éprouvées : analyse, préparation, coordination, compte rendu. L'enseignement privilégie les cas concrets, les ateliers et le travail en équipe.</p>
      <h2 class="h2" style="margin-top:60px">Nos principes</h2>
      <ol class="objectives__list">
        <li><h3>Légalité</h3><p>Aucun enseignement ne sort du cadre légal. Les méthodes de collecte d'information sont limitées aux sources ouvertes et licites.</p></li>
        <li><h3>Contrôle</h3><p>Les contenus opérationnels sensibles sont réservés aux participants admis et dispensés en présentiel, sous la responsabilité de formateurs habilités.</p></li>
        <li><h3>Transparence</h3><p>Nos certificats attestent d'un parcours de formation. Ils ne valent ni diplôme d'État, ni habilitation, ni promesse d'emploi.</p></li>
        <li><h3>Indépendance</h3><p>La PSDA est un établissement privé. Elle ne représente aucun gouvernement et n'affiche aucun partenariat institutionnel sans autorisation écrite.</p></li>
      </ol>
    </div>
  </div>
</section>
<?php if ($trainers): ?>
<section class="sec sec--green">
  <div class="wrap">
    <div class="sec-head"><div class="sec-head__k"><span class="label" style="color:var(--bronze-soft)">Corps enseignant</span></div><div class="sec-head__t"><h2 class="h1">Les formateurs</h2></div></div>
    <div class="skills">
      <?php foreach ($trainers as $t): ?>
      <a class="skill skill--link" href="<?= e(url('/formateurs/' . $t['slug'])) ?>"><span class="label"><?= e($t['title']) ?></span><h3><?= e($t['name']) ?></h3><p><?= e($t['specialty']) ?></p></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
