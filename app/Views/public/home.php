<?php
$romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
$deptLabel = ['security' => 'Presidential Security', 'protocol' => 'Diplomatic Protocol'];
?>
<!-- I. Hero ----------------------------------------------------------- -->
<section class="hero" aria-labelledby="hero-title">
  <div class="wrap">
    <div class="hero__grid">
      <div class="hero__text">
        <span class="label" data-hero>Académie internationale de formation des cadres</span>
        <h1 class="display" id="hero-title">
          <span class="reveal-line"><span>Former ceux</span></span>
          <span class="reveal-line"><span>qui protègent,</span></span>
          <span class="reveal-line"><span><em>et ceux qui reçoivent.</em></span></span>
        </h1>
        <p class="lede" data-hero>La PSDA prépare les professionnels de la sécurité institutionnelle et du protocole aux exigences des hautes fonctions : rigueur de la protection, maîtrise du cérémonial, sens de l'État et discrétion.</p>
        <div class="hero__actions" data-hero>
          <a class="btn btn--solid" href="<?= e(url('/inscription')) ?>">Déposer une candidature <span class="arrow"></span></a>
          <a class="btn" href="<?= e(url('/formations')) ?>">Les formations</a>
        </div>
      </div>
      <div class="hero__visual">
        <div class="hero__frame" data-hero-frame><?= photo('hero', 'Façade d\'une institution aux colonnes classiques') ?></div>
        <p class="hero__caption"><b>Planche I.</b> L'architecture institutionnelle, cadre de l'action publique et des grandes cérémonies.</p>
      </div>
    </div>
    <div class="ledger" role="list">
      <div class="ledger__item" role="listitem"><span class="ledger__value" data-count="<?= (int) $stats['modules'] ?>"><?= (int) $stats['modules'] ?></span><span class="ledger__label">Modules d'enseignement</span></div>
      <div class="ledger__item" role="listitem"><span class="ledger__value" data-count="2">2</span><span class="ledger__label">Départements</span></div>
      <div class="ledger__item" role="listitem"><span class="ledger__value" data-count="<?= (int) $stats['hours'] ?>"><?= (int) $stats['hours'] ?></span><span class="ledger__label">Heures de formation</span></div>
      <div class="ledger__item" role="listitem"><span class="ledger__value"><span data-count="<?= (int) ($price / 1000) ?>"><?= (int) ($price / 1000) ?></span><small> 000 FCFA</small></span><span class="ledger__label">Par trimestre</span></div>
    </div>
  </div>
</section>

<!-- II. L'Académie ---------------------------------------------------- -->
<section class="sec sec--ivory" id="academie" aria-labelledby="academy-title">
  <div class="wrap intro">
    <div class="intro__aside" data-aos="fade-up">
      <span class="numeral">II</span>
      <hr class="rule--bronze">
      <span class="label label--plain">L'Académie</span>
    </div>
    <div class="intro__body">
      <h2 class="h1" id="academy-title" data-aos="fade-up">Une école de la tenue, de la méthode et du discernement.</h2>
      <p class="lede" data-aos="fade-up">La Presidential Security &amp; Diplomatic Academy réunit dans une même institution deux savoirs qui se rencontrent à chaque déplacement officiel : la sécurité des personnalités et le protocole.</p>
      <div class="intro__columns" data-aos="fade-up">
        <p>Nos formations s'adressent aux professionnels en poste et aux candidats à des fonctions de sécurité institutionnelle, de cabinet ou de protocole. Elles conjuguent apports doctrinaux, études de cas, ateliers de mise en situation et accompagnement individuel.</p>
        <p>Les enseignements opérationnels sensibles sont dispensés uniquement en présentiel, à des participants admis, dans un environnement pédagogique contrôlé. La PSDA forme ; elle ne délivre aucune habilitation et ne donne accès à aucun service de l'État.</p>
      </div>
      <div class="signature-block" data-aos="fade-up">
        <?= svg_inline('monogram', '', 'Monogramme PSDA') ?>
        <span>La Direction des études</span>
      </div>
    </div>
  </div>
</section>

<!-- III. Départements ---------------------------------------------------- -->
<section class="departments" aria-label="Les deux départements">
  <article class="dept dept--security">
    <div class="dept__plate"><?= photo('briefing', 'Exercice de coordination sur table') ?></div>
    <span class="label" style="color:var(--bronze-soft)">Département</span>
    <h2 class="h1">Presidential Security</h2>
    <p class="lede" style="color:#C2C9D2">Protection des hautes personnalités, sécurité des institutions, analyse des menaces et conduite des opérations.</p>
    <ul class="dept__list">
      <?php foreach ($modules as $m): if ($m['department'] !== 'security') continue; ?>
        <li><span><?= e($romans[$m['number'] - 1]) ?>.</span><a href="<?= e(url('/formations/' . $m['slug'])) ?>" style="text-decoration:none"><?= e($m['title']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <a class="btn" href="<?= e(url('/departements/presidential-security')) ?>">Le département <span class="arrow"></span></a>
  </article>
  <article class="dept dept--protocol">
    <div class="dept__plate"><?= photo('ceremony', 'Galerie de cérémonie') ?></div>
    <span class="label" style="color:var(--bronze-soft)">Département</span>
    <h2 class="h1">Diplomatic Protocol</h2>
    <p class="lede" style="color:#C7D1CB">Cérémonial présidentiel, préséance, visites d'État, relations diplomatiques et organisation des sommets.</p>
    <ul class="dept__list">
      <?php foreach ($modules as $m): if ($m['department'] !== 'protocol') continue; ?>
        <li><span><?= e($romans[$m['number'] - 1]) ?>.</span><a href="<?= e(url('/formations/' . $m['slug'])) ?>" style="text-decoration:none"><?= e($m['title']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <a class="btn" href="<?= e(url('/departements/diplomatic-protocol')) ?>">Le département <span class="arrow"></span></a>
  </article>
</section>

<!-- IV. Formations ----------------------------------------------------- -->
<section class="sec sec--paper" id="formations" aria-labelledby="formations-title">
<?= App\Core\View::partial('partials/demo-notice', ['items' => array_merge($courses, $modules)]) ?>
  <div class="wrap">
    <div class="sec-head">
      <div class="sec-head__k"><span class="label">Catalogue</span></div>
      <div class="sec-head__t"><h2 class="h1" id="formations-title" data-aos="fade-up">Six modules, trois cycles.</h2></div>
      <div class="sec-head__aside"><a class="link-arrow" href="<?= e(url('/formations')) ?>">Tout le catalogue</a></div>
    </div>
    <div class="index">
      <?php foreach ($modules as $m): ?>
      <a class="index__row" href="<?= e(url('/formations/' . $m['slug'])) ?>" data-aos="fade-up">
        <span class="index__num"><?= e($romans[$m['number'] - 1]) ?></span>
        <span>
          <span class="index__title"><?= e($m['title']) ?></span><br>
          <span class="dept-tag dept-tag--<?= e($m['department']) ?>"><?= e($deptLabel[$m['department']]) ?></span>
        </span>
        <span class="index__desc"><?= e($m['summary']) ?></span>
        <span class="index__meta"><?= (int) $m['duration_hours'] ?> heures<br><?= (int) $m['lesson_count'] ?> chapitres</span>
        <span class="index__go" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- V. Objectifs -------------------------------------------------------- -->
<section class="sec sec--ivory" aria-labelledby="objectives-title">
  <div class="wrap objectives">
    <div class="objectives__visual" data-aos="fade-up">
      <figure>
        <?= photo('conference', 'Salle de conférence institutionnelle') ?>
        <figcaption>Planche II. La salle de conférence, lieu de la préparation et de la décision.</figcaption>
      </figure>
    </div>
    <div class="objectives__text">
      <span class="label">Objectifs pédagogiques</span>
      <h2 class="h1" id="objectives-title" style="margin-top:16px" data-aos="fade-up">Ce que nos participants savent faire à l'issue du cycle.</h2>
      <ol class="objectives__list">
        <li data-aos="fade-up"><h3>Analyser avant d'agir</h3><p>Évaluer un contexte, une menace et une vulnérabilité, puis proposer des mesures proportionnées et argumentées.</p></li>
        <li data-aos="fade-up"><h3>Organiser et coordonner</h3><p>Planifier un déplacement, une cérémonie ou un événement officiel en associant chaque service à sa juste place.</p></li>
        <li data-aos="fade-up"><h3>Tenir son rang</h3><p>Appliquer la préséance, l'étiquette et les usages diplomatiques avec naturel et exactitude.</p></li>
        <li data-aos="fade-up"><h3>Décider dans l'incertitude</h3><p>Contribuer à une cellule de crise, rendre compte avec précision et conduire un retour d'expérience.</p></li>
        <li data-aos="fade-up"><h3>Agir dans le droit</h3><p>Inscrire chaque action dans le cadre juridique, la déontologie et le respect des personnes.</p></li>
      </ol>
    </div>
  </div>
</section>

<!-- VI. Compétences ---------------------------------------------------- -->
<section class="sec sec--green" aria-labelledby="skills-title">
  <div class="wrap">
    <div class="sec-head">
      <div class="sec-head__k"><span class="label" style="color:var(--bronze-soft)">Compétences développées</span></div>
      <div class="sec-head__t"><h2 class="h1" id="skills-title" data-aos="fade-up">Des savoir-faire reconnus par les institutions qui recrutent.</h2></div>
    </div>
    <div class="skills">
      <?php
      $skills = [
        ['Analyse', 'Évaluation des risques', 'Matrices, scénarios et notes de sûreté rédigées pour la décision.'],
        ['Protection', 'Préparation des déplacements', 'Reconnaissances, itinéraires, coordination avec les organisateurs.'],
        ['Gouvernance', 'Sécurité institutionnelle', 'Politiques de sécurité, comités, plans de continuité.'],
        ['Cérémonial', 'Protocole présidentiel', 'Conducteurs, préséance, plans de table, honneurs.'],
        ['Diplomatie', 'Relations internationales', 'Usages diplomatiques, correspondance, organisation de sommets.'],
        ['Commandement', 'Conduite des opérations', 'Ordres d\'opération, postes de commandement, comptes rendus.'],
      ];
      foreach ($skills as $i => [$k, $t, $d]): ?>
      <div class="skill" data-aos="fade-up" data-aos-delay="<?= ($i % 3) * 80 ?>">
        <span class="label"><?= e($k) ?></span>
        <h3><?= e($t) ?></h3>
        <p><?= e($d) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- VII. Admission ------------------------------------------------------ -->
<section class="sec sec--ivory" id="admission" aria-labelledby="admission-title">
  <div class="wrap">
    <div class="sec-head">
      <div class="sec-head__k"><span class="label">Modalités d'inscription</span></div>
      <div class="sec-head__t"><h2 class="h1" id="admission-title" data-aos="fade-up">Quatre étapes, un dossier examiné avec attention.</h2></div>
    </div>
    <div class="steps">
      <div class="step" data-aos="fade-up"><span class="step__n">i</span><h3>Candidature en ligne</h3><p>Formulaire, pièces justificatives et choix du cycle. Un numéro de candidature vous est attribué immédiatement.</p></div>
      <div class="step" data-aos="fade-up" data-aos-delay="80"><span class="step__n">ii</span><h3>Premier règlement</h3><p>Le premier trimestre est réglé à l'inscription, par Mobile Money ou carte bancaire, sur la page sécurisée du prestataire.</p></div>
      <div class="step" data-aos="fade-up" data-aos-delay="160"><span class="step__n">iii</span><h3>Examen du dossier</h3><p>La direction pédagogique étudie votre parcours. En cas de refus, les sommes versées sont intégralement remboursées.</p></div>
      <div class="step" data-aos="fade-up" data-aos-delay="240"><span class="step__n">iv</span><h3>Ouverture des cours</h3><p>Votre espace participant donne accès aux cours, aux évaluations, au calendrier et à vos documents.</p></div>
    </div>
  </div>
</section>

<!-- VIII. Tarifs -------------------------------------------------------- -->
<section class="sec sec--ink" id="tarifs" aria-labelledby="pricing-title">
  <div class="wrap pricing">
    <div class="pricing__main">
      <span class="label" style="color:var(--bronze-soft)">Tarifs et modalités de paiement</span>
      <p class="price" id="pricing-title" data-aos="fade-up"><?= e(number_format($price, 0, ',', ' ')) ?><small>FCFA par trimestre</small></p>
      <p class="lede">Un tarif unique pour tous les cycles. Le premier trimestre est réglé à l'inscription, les suivants tous les trois mois, jusqu'au terme de la formation.</p>
      <div class="channels" aria-label="Moyens de paiement acceptés">
        <span class="channel">Orange Money</span><span class="channel">MTN Mobile Money</span><span class="channel">Moov Money</span><span class="channel">Wave</span><span class="channel">Visa</span><span class="channel">Mastercard</span>
      </div>
      <p class="note">Le renouvellement automatique n'est activé qu'avec votre consentement explicite et seulement lorsque le moyen de paiement le permet chez notre prestataire. À défaut, un lien de paiement vous est adressé avant chaque échéance. Vous êtes prévenu sept jours avant chaque échéance et pouvez résilier à tout moment.</p>
    </div>
    <div class="pricing__table" data-aos="fade-up">
      <table class="schedule">
        <caption class="sr-only">Exemple d'échéancier du cycle intégré de douze mois</caption>
        <thead><tr><th>Échéance</th><th>Période couverte</th><th>Montant</th></tr></thead>
        <tbody>
          <tr><td>À l'inscription</td><td>Trimestre 1</td><td><?= e(money($price)) ?></td></tr>
          <tr><td>Après 3 mois</td><td>Trimestre 2</td><td><?= e(money($price)) ?></td></tr>
          <tr><td>Après 6 mois</td><td>Trimestre 3</td><td><?= e(money($price)) ?></td></tr>
          <tr><td>Après 9 mois</td><td>Trimestre 4</td><td><?= e(money($price)) ?></td></tr>
        </tbody>
      </table>
      <p class="small muted" style="margin-top:16px">Cycle intégré : 4 trimestres. Cycle Presidential Security : 3 trimestres. Cycle Diplomatic Protocol : 2 trimestres. Reçus et factures téléchargeables dans votre espace.</p>
      <a class="btn btn--solid" style="margin-top:20px" href="<?= e(url('/informations/paiements')) ?>">Conditions de paiement</a>
    </div>
  </div>
</section>

<!-- IX. Certification -------------------------------------------------- -->
<section class="sec sec--paper" aria-labelledby="cert-title">
  <div class="wrap cert">
    <div class="cert__doc" data-aos="fade-up">
      <div class="cert-sheet" aria-hidden="true">
        <?= svg_inline('emblem', '') ?>
        <span class="cs-k">Presidential Security &amp; Diplomatic Academy</span>
        <span class="cs-t">Certificat de formation</span>
        <span class="cs-n">Prénom NOM</span>
        <span class="cs-k" style="margin-top:2%">Cycle intégré Sécurité et Protocole</span>
        <span class="cs-f"><span>N° PSDA-CERT-0000-XXXXXX</span><span class="cs-qr"></span><span>Le formateur habilité</span></span>
      </div>
    </div>
    <div class="cert__text">
      <span class="label">Certification</span>
      <h2 class="h1" id="cert-title" style="margin-top:16px" data-aos="fade-up">Un certificat vérifiable, délivré par un jury.</h2>
      <ul class="benefits">
        <li>Délivré après validation de tous les modules obligatoires et réussite aux évaluations.</li>
        <li>Visé par un formateur habilité, après examen du parcours complet.</li>
        <li>Numéro unique et QR code renvoyant à une page publique de vérification.</li>
        <li>Authenticité contrôlable à tout moment par un employeur.</li>
      </ul>
      <p class="small muted">Les certificats PSDA attestent d'un parcours de formation professionnelle continue. Ils ne constituent ni un diplôme d'État, ni une certification officielle, ni une habilitation, et ne confèrent aucun droit d'accès à un service présidentiel ou gouvernemental.</p>
      <a class="link-arrow" href="<?= e(url('/verification')) ?>">Vérifier un certificat</a>
    </div>
  </div>
</section>

<!-- X. FAQ ------------------------------------------------------------- -->
<section class="sec sec--ivory" id="faq" aria-labelledby="faq-title">
  <div class="wrap faq">
    <div class="faq__head">
      <span class="label">Questions fréquentes</span>
      <h2 class="h1" id="faq-title" style="margin-top:16px">Ce que l'on nous demande le plus souvent.</h2>
    </div>
    <div class="faq__list">
      <?php
      $faq = [
        ['Qui peut candidater ?', 'Les professionnels majeurs de la sécurité, de la défense, de l\'administration, des cabinets, de l\'événementiel institutionnel ou des relations publiques, ainsi que les candidats motivés justifiant d\'un parcours cohérent. Chaque dossier est examiné individuellement par la direction pédagogique.'],
        ['La formation donne-t-elle accès à un service présidentiel ?', 'Non. La PSDA est un établissement de formation. Ses certificats attestent d\'un parcours pédagogique ; ils ne valent ni habilitation, ni recrutement, ni agrément d\'exercer. Ces décisions relèvent exclusivement des autorités compétentes de chaque État.'],
        ['Comment fonctionne le paiement trimestriel ?', 'Le premier trimestre de 360 000 FCFA est réglé à l\'inscription. Les trimestres suivants sont dus tous les trois mois. Vous êtes prévenu sept jours avant chaque échéance. Si vous avez consenti au renouvellement automatique et que votre moyen de paiement le permet, le prélèvement est effectué à la date prévue ; sinon, vous réglez en ligne depuis votre espace.'],
        ['Puis-je arrêter le renouvellement ?', 'Oui, à tout moment et sans frais, depuis la rubrique Abonnement de votre espace. Aucun nouveau prélèvement n\'est effectué et votre accès est maintenu jusqu\'à la fin du trimestre réglé.'],
        ['Mes données de paiement sont-elles conservées ?', 'Non. Les numéros de carte et les codes secrets Mobile Money sont saisis exclusivement sur la page sécurisée du prestataire de paiement. La PSDA ne les reçoit ni ne les conserve.'],
        ['Les cours sont-ils en ligne ou en présentiel ?', 'Les apports théoriques, documents et évaluations sont accessibles en ligne. Les ateliers, exercices de mise en situation et contenus opérationnels sensibles ont lieu en présentiel, sous la responsabilité de formateurs habilités.'],
        ['Que se passe-t-il si ma candidature n\'est pas retenue ?', 'Vous en êtes informé par écrit et les sommes versées vous sont intégralement remboursées sur le moyen de paiement utilisé.'],
      ];
      foreach ($faq as $i => [$q, $a]): ?>
      <div class="faq__item">
        <button class="faq__q" type="button" aria-expanded="false" aria-controls="faq-<?= $i ?>" id="faq-q-<?= $i ?>"><?= e($q) ?></button>
        <div class="faq__a" id="faq-<?= $i ?>" role="region" aria-labelledby="faq-q-<?= $i ?>"><div><p><?= e($a) ?></p></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- XI. Candidature ----------------------------------------------------- -->
<section class="sec sec--paper" id="candidature" aria-labelledby="apply-title">
  <div class="wrap apply">
    <div class="apply__text">
      <span class="label">Candidature</span>
      <h2 class="h1" id="apply-title" style="margin-top:16px" data-aos="fade-up">Rejoindre la prochaine promotion.</h2>
      <p class="lede">Commencez votre candidature ici. Vous compléterez ensuite votre dossier, déposerez vos pièces justificatives et procéderez au premier règlement.</p>
      <figure style="margin:40px 0 0" data-aos="fade-up">
        <?= photo('classroom', 'Amphithéâtre de formation') ?>
        <figcaption>Planche III. L'amphithéâtre, lieu des séminaires et des conférences.</figcaption>
      </figure>
    </div>
    <form class="apply__form" action="<?= e(url('/inscription')) ?>" method="get" data-validate novalidate>
      <div class="form-grid">
        <div class="field"><label for="h-last">Nom</label><input id="h-last" name="last_name" required autocomplete="family-name"></div>
        <div class="field"><label for="h-first">Prénom</label><input id="h-first" name="first_name" required autocomplete="given-name"></div>
        <div class="field span-2"><label for="h-email">Adresse e-mail</label><input id="h-email" type="email" name="email" required autocomplete="email"></div>
        <div class="field span-2">
          <span class="field-label">Formation souhaitée</span>
          <div class="radio-cards">
            <?php foreach ($courses as $i => $c): ?>
            <label class="radio-card"><input type="radio" name="course" value="<?= (int) $c['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>><strong><?= e($c['title']) ?></strong><small><?= (int) ($c['duration_months'] / 3) ?> trimestres</small></label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="form-nav" style="border:0;padding-top:10px">
        <span class="small muted">Durée estimée : dix minutes.</span>
        <button class="btn btn--solid" type="submit">Poursuivre la candidature <span class="arrow"></span></button>
      </div>
    </form>
  </div>
</section>
