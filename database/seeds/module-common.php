<?php
declare(strict_types=1);

/**
 * Module 7, common core of the integrated cycle (unit CI-UE1): legal framework, professional ethics and
 * institutional communication. Sample content flagged DEMO until the academy adopts the programme.
 * It cites international reference texts only; the national law of each country is taught from the
 * texts in force there, and the module confers no authorisation to practise.
 *
 * Keys: module (catalogue entry), enrichment (enrichment.php format), depth (depth-*.php format).
 */
$slug = 'cadre-juridique-deontologie-communication';

return [
'slug' => $slug,

'module' => [
  'slug' => $slug, 'title' => 'Cadre juridique, déontologie et communication institutionnelle', 'department' => 'general', 'hours' => 40, 'weeks' => 5,
  'summary' => 'Le tronc commun des deux départements : le droit qui encadre l\'action, les obligations déontologiques et la communication d\'une institution, en temps normal comme en crise.',
  'objectives' => "Identifier les sources du droit applicables à une mission de sécurité ou de protocole.\nAppliquer les principes de légalité, de nécessité et de proportionnalité.\nProtéger les données personnelles et les informations confidentielles.\nRésoudre un dilemme déontologique de manière argumentée.\nRédiger une communication institutionnelle et préparer une communication de crise.",
  'skills' => "Analyse du cadre juridique d'une mission\nRegistre des informations sensibles et règles de diffusion\nArgumentation déontologique écrite\nNote d'information et éléments de langage\nPréparation d'une prise de parole en situation sensible",
  'prerequisites' => "Aucun prérequis juridique : le module part des notions de base.\nFrançais courant à l'écrit et à l'oral.",
  'materials' => "Recueil de textes de référence internationaux\nFiches de synthèse par leçon\nÉtudes de cas documentées\nModèles de note d'information et de communiqué",
  'evaluation' => "QCM de connaissances (70 % requis)\nQuestions ouvertes corrigées par le formateur\nDossiers d'étude de cas et d'exercice notés sur 20",
  'restricted' => 'Le module ne comporte aucune technique opérationnelle. Il ne délivre aucune autorisation d\'exercer : les agréments et cartes professionnelles relèvent des autorités nationales.',
  'lessons' => [
    ['Sources du droit applicable', 'text', 60, false, <<<'H'
<p>Toute action de sécurité ou de protocole s'inscrit dans un ordre juridique. Avant une mission, le professionnel doit savoir quels textes s'appliquent, qui détient l'autorité et quelles limites encadrent son propre rôle.</p>
<h3>La hiérarchie des normes</h3>
<p>La Constitution fixe l'organisation des pouvoirs publics et garantit les libertés fondamentales. Les traités régulièrement ratifiés s'imposent dans l'ordre interne selon les règles que prévoit chaque Constitution. Les lois, puis les règlements, précisent les missions, les autorisations et les sanctions. Les règlements intérieurs, contrats et consignes ne peuvent rien ajouter de contraire à ces textes.</p>
<h3>Les textes à connaître</h3>
<ul><li>Les textes nationaux qui définissent les services de l'État chargés de la sécurité des autorités et du protocole.</li><li>La réglementation des activités privées de sécurité, lorsqu'elle existe : autorisation des entreprises, carte professionnelle des agents.</li><li>Les conventions internationales ratifiées, notamment les Conventions de Vienne de 1961 et de 1963 pour les relations diplomatiques et consulaires.</li><li>Les instruments de référence non contraignants, comme le Code de conduite des Nations unies pour les responsables de l'application des lois (1979).</li></ul>
<h3>Points clés</h3>
<ul><li>Le droit applicable est celui du pays où se déroule la mission.</li><li>Les missions régaliennes relèvent exclusivement des autorités publiques compétentes.</li><li>En cas de doute sur un texte, on se réfère au service juridique de l'institution.</li></ul>
H],
    ['Nécessité, proportionnalité et usage de la force', 'text', 60, false, <<<'H'
<p>Les Principes de base des Nations unies sur le recours à la force et l'utilisation des armes à feu par les responsables de l'application des lois (1990) ont fixé des critères repris par de nombreux droits nationaux. Ils s'adressent aux agents de l'État, mais leur logique éclaire aussi la conduite de tout professionnel de la sécurité.</p>
<h3>Les quatre critères</h3>
<table><thead><tr><th>Critère</th><th>Question à se poser</th></tr></thead><tbody><tr><td>Légalité</td><td>Un texte m'autorise-t-il à agir ainsi, dans ce cadre ?</td></tr><tr><td>Nécessité</td><td>Existe-t-il un moyen moins contraignant d'atteindre le même but ?</td></tr><tr><td>Proportionnalité</td><td>La mesure est-elle à la mesure du danger réel et actuel ?</td></tr><tr><td>Responsabilité</td><td>Puis-je rendre compte de ma décision, par écrit, à ma hiérarchie et aux autorités ?</td></tr></tbody></table>
<h3>La place de la prévention</h3>
<p>La quasi-totalité des situations se règle par l'anticipation, la distance, le dialogue et l'appel aux autorités compétentes. Le recours à la contrainte, lorsqu'il est permis par la loi, reste l'exception ; il est toujours suivi d'un compte rendu écrit.</p>
<p>Les agents privés n'ont pas plus de droits que tout citoyen : en règle générale, la légitime défense et l'interpellation d'un auteur d'infraction flagrante dans l'attente des forces publiques, selon les conditions strictes du droit national.</p>
H],
    ['Données personnelles et confidentialité', 'text', 60, false, <<<'H'
<p>Une mission de sécurité ou de protocole manipule des informations sensibles : agendas, listes d'invités, coordonnées, informations de santé communiquées pour un repas ou un transport, photographies. Leur protection est à la fois une obligation légale et une condition de la sécurité.</p>
<h3>Les principes de protection des données</h3>
<ul><li><strong>Finalité</strong> : chaque information est recueillie pour un objet précis.</li><li><strong>Minimisation</strong> : on ne recueille que ce qui est nécessaire.</li><li><strong>Accès limité</strong> : seules les personnes qui en ont besoin y accèdent.</li><li><strong>Durée limitée</strong> : les données sont détruites lorsque l'objet est atteint.</li><li><strong>Sécurité</strong> : supports protégés, transmissions maîtrisées, traces des accès.</li></ul>
<p>Ces principes figurent dans les lois nationales de protection des données, dans la Convention de l'Union africaine sur la cybersécurité et la protection des données à caractère personnel (Malabo, 2014) et dans la plupart des législations comparables.</p>
<h3>La confidentialité professionnelle</h3>
<p>Au-delà des données personnelles, l'agenda, les déplacements et les échanges d'une personnalité sont confidentiels. Cette obligation ne cesse pas à la fin de la mission ni à la fin du contrat.</p>
H],
    ['Éthique professionnelle et conflits d\'intérêts', 'text', 45, false, <<<'H'
<p>La déontologie traduit en règles de conduite les valeurs d'une profession. Elle protège les personnes servies, l'institution et le professionnel lui-même.</p>
<h3>Les obligations communes</h3>
<ul><li><strong>Intégrité</strong> : refus de tout avantage indu, cadeau ou invitation susceptible d'influencer une décision.</li><li><strong>Loyauté</strong> : servir l'institution, dans le respect de la loi, et non des intérêts personnels.</li><li><strong>Discrétion</strong> : aucune information de service ne circule hors du besoin d'en connaître, ni sur les réseaux sociaux.</li><li><strong>Respect des personnes</strong> : égalité de traitement des publics, des journalistes et des collaborateurs.</li><li><strong>Neutralité</strong> : l'expression de ses opinions ne doit pas interférer avec le service.</li></ul>
<h3>Le conflit d'intérêts</h3>
<p>Il y a conflit d'intérêts lorsqu'un intérêt personnel, familial, financier ou associatif peut influencer, ou paraître influencer, l'exercice impartial d'une fonction. La règle est simple : le déclarer à sa hiérarchie et se retirer de la décision concernée.</p>
H],
    ['Communication institutionnelle et relations avec les médias', 'text', 60, false, <<<'H'
<p>La communication d'une institution engage sa crédibilité. Elle est préparée, validée et cohérente. Les professionnels de la sécurité et du protocole n'en sont pas les porte-parole, mais ils y contribuent et doivent en connaître les règles.</p>
<h3>Qui parle au nom de l'institution</h3>
<p>Seules les personnes désignées s'expriment publiquement : l'autorité elle-même, son porte-parole ou le service de communication. Les autres intervenants orientent poliment les demandes vers eux. Cette règle protège l'institution comme les agents.</p>
<h3>Les outils</h3>
<ul><li>Le communiqué : un fait, sa portée, une citation éventuelle, un contact.</li><li>La note d'information interne : ce que les équipes doivent savoir, et ce qu'elles peuvent dire.</li><li>Les éléments de langage : trois ou quatre messages clés validés, formulés simplement.</li><li>L'accréditation des médias pour les événements officiels.</li></ul>
<h3>Le travail avec les journalistes</h3>
<p>Les journalistes exercent une liberté protégée. Le dispositif d'un événement organise leur travail, emplacements, horaires, points presse, sans l'entraver au-delà de ce qu'imposent la sécurité et le bon déroulement du programme.</p>
H],
    ['Communication de crise', 'text', 60, false, <<<'H'
<p>Une crise est une situation qui menace les personnes, le fonctionnement ou la réputation d'une institution et qui exige des décisions rapides. La communication y devient une action à part entière, conduite par la cellule de crise.</p>
<h3>Les principes</h3>
<ul><li><strong>Rapidité</strong> : un premier message dans l'heure, même bref, évite que d'autres occupent l'espace.</li><li><strong>Exactitude</strong> : ne dire que ce qui est vérifié, et le dire.</li><li><strong>Empathie</strong> : les personnes touchées passent avant l'institution.</li><li><strong>Cohérence</strong> : une seule voix, des messages identiques en interne et en externe.</li><li><strong>Suivi</strong> : annoncer quand viendra la prochaine information, et tenir l'échéance.</li></ul>
<h3>Le premier message</h3>
<p>Il tient en quelques phrases : ce qui s'est passé, selon les informations disponibles ; ce qui est fait ; ce que l'on demande au public le cas échéant ; quand une nouvelle information sera donnée.</p>
<h3>Les rumeurs</h3>
<p>Face à une information fausse, on rétablit les faits vérifiés, sans reprendre ni amplifier la rumeur, par les canaux officiels de l'institution.</p>
H],
  ],
  'quiz' => [
    ['Quel droit s\'applique à une mission conduite à l\'étranger ?', [['Le droit du pays où se déroule la mission', 1], ['Le droit du pays de l\'académie', 0], ['Le droit choisi par la personnalité protégée', 0]]],
    ['Parmi ces critères, lesquels encadrent toute mesure de contrainte ? (plusieurs réponses)', [['Nécessité', 1], ['Proportionnalité', 1], ['Rapidité d\'exécution', 0]], 'multiple'],
    ['Que signifie le principe de minimisation des données ?', [['Ne recueillir que les informations nécessaires à l\'objet', 1], ['Réduire la taille des fichiers', 0], ['Conserver les données le moins longtemps possible, sans autre règle', 0]]],
    ['Que faire face à un conflit d\'intérêts ?', [['Le déclarer à sa hiérarchie et se retirer de la décision', 1], ['Le garder pour soi s\'il est mineur', 0], ['Demander l\'avis de l\'intéressé', 0]]],
    ['Qui s\'exprime au nom de l\'institution auprès des médias ?', [['Les personnes désignées : l\'autorité, son porte-parole ou le service de communication', 1], ['Tout agent présent sur place', 0], ['Le chef de l\'équipe de sécurité', 0]]],
    ['Que contient le premier message de crise ?', [['Les faits vérifiés, les mesures prises et l\'échéance de la prochaine information', 1], ['Une analyse complète des causes', 0], ['Le démenti de toutes les rumeurs', 0]]],
  ],
],

'enrichment' => [
  'resources' => [
    ['Principes de base sur le recours à la force et l\'utilisation des armes à feu (1990)', 'Texte adopté par le huitième Congrès des Nations unies pour la prévention du crime, publié par le Haut-Commissariat aux droits de l\'homme.', 'https://www.ohchr.org/fr/instruments-mechanisms/instruments/basic-principles-use-force-and-firearms-law-enforcement'],
    ['Code de conduite pour les responsables de l\'application des lois (1979)', 'Résolution 34/169 de l\'Assemblée générale des Nations unies, publiée par le Haut-Commissariat aux droits de l\'homme.', 'https://www.ohchr.org/fr/instruments-mechanisms/instruments/code-conduct-law-enforcement-officials'],
  ],
  'chapters' => [
    ['Le droit applicable à l\'action', 'Situer chaque mission dans son cadre juridique et en respecter les limites.', ['Sources du droit applicable', 'Nécessité, proportionnalité et usage de la force', 'Données personnelles et confidentialité']],
    ['Déontologie professionnelle', 'Connaître les obligations de la profession et résoudre un dilemme de manière argumentée.', ['Éthique professionnelle et conflits d\'intérêts', 'Étude de cas : dilemmes déontologiques']],
    ['Communication institutionnelle', 'Contribuer à la communication de l\'institution, en temps normal comme en crise.', ['Communication institutionnelle et relations avec les médias', 'Communication de crise', 'Exercice : note d\'information et éléments de langage']],
  ],
  'lessons' => [
    'Sources du droit applicable' => [
      'goals' => ['Situer une règle dans la hiérarchie des normes.', 'Identifier les textes applicables à une mission.', 'Distinguer les missions régaliennes des missions privées.'],
      'more' => '<h3>Grille de lecture d\'une mission</h3><table><thead><tr><th>Question</th><th>Où chercher</th></tr></thead><tbody><tr><td>Qui a autorité sur la sécurité du lieu et de l\'événement ?</td><td>Textes d\'organisation des services de l\'État, arrêtés de police</td></tr><tr><td>Mon rôle est-il soumis à autorisation ?</td><td>Réglementation des activités privées de sécurité</td></tr><tr><td>Des personnes bénéficient-elles d\'immunités ou de privilèges ?</td><td>Conventions de Vienne, accords de siège</td></tr><tr><td>Quelles données vais-je traiter ?</td><td>Loi nationale de protection des données</td></tr></tbody></table>',
      'keep' => ['Le droit applicable est celui du lieu de la mission.', 'Un règlement intérieur ou un contrat ne peut déroger à la loi.', 'Les missions régaliennes relèvent des seules autorités publiques.'],
      'check' => ['Citez trois niveaux de la hiérarchie des normes, du plus élevé au moins élevé.', 'Pourquoi un contrat ne peut-il pas autoriser ce que la loi interdit ?'],
    ],
    'Nécessité, proportionnalité et usage de la force' => [
      'goals' => ['Énoncer les critères de légalité, nécessité, proportionnalité et responsabilité.', 'Privilégier les mesures de prévention.', 'Rédiger le compte rendu d\'une décision.'],
      'more' => '<h3>L\'échelle des réponses</h3><ol><li>Anticipation et organisation du dispositif.</li><li>Présence, distance et orientation des personnes.</li><li>Dialogue et désescalade.</li><li>Alerte des autorités compétentes.</li><li>Mesures de contrainte, uniquement lorsque la loi les permet et que rien d\'autre ne suffit.</li></ol>',
      'keep' => ['La prévention règle la plupart des situations.', 'Toute mesure de contrainte doit pouvoir être justifiée par écrit.', 'Un agent privé n\'a pas plus de droits que tout citoyen.'],
      'check' => ['Définissez la nécessité et la proportionnalité en une phrase chacune.', 'Que doit contenir le compte rendu d\'un incident ?'],
    ],
    'Données personnelles et confidentialité' => [
      'goals' => ['Appliquer les principes de finalité, minimisation, accès limité et durée limitée.', 'Classer les informations d\'une mission selon leur sensibilité.'],
      'more' => '<h3>Trois niveaux de diffusion</h3><table><thead><tr><th>Niveau</th><th>Exemples</th><th>Règle</th></tr></thead><tbody><tr><td>Public</td><td>Programme officiel annoncé</td><td>Diffusion libre après publication officielle</td></tr><tr><td>Interne</td><td>Conducteur, listes de placement</td><td>Équipes de l\'événement uniquement</td></tr><tr><td>Restreint</td><td>Horaires réels de déplacement, informations de santé</td><td>Liste nominative, support protégé, destruction après la mission</td></tr></tbody></table>',
      'keep' => ['Recueillir le moins possible, protéger tout ce qui est recueilli.', 'La confidentialité survit à la fin du contrat.'],
      'check' => ['Donnez un exemple d\'information interne et un exemple d\'information restreinte.', 'Que faire des listes nominatives après un événement ?'],
    ],
    'Éthique professionnelle et conflits d\'intérêts' => [
      'goals' => ['Énoncer les obligations déontologiques communes.', 'Reconnaître et traiter un conflit d\'intérêts.'],
      'more' => '<h3>Trois questions avant d\'accepter</h3><ol><li>Accepterais-je ce cadeau ou cette invitation si ma hiérarchie le savait ?</li><li>Pourrait-on penser qu\'il influence une décision que je prends ?</li><li>Sa valeur dépasse-t-elle le simple usage de courtoisie ?</li></ol><p>Une réponse gênante à l\'une d\'elles suffit pour refuser poliment ou en référer.</p>',
      'keep' => ['L\'apparence du conflit d\'intérêts compte autant que sa réalité.', 'Déclarer et se retirer : la règle ne souffre pas d\'exception.'],
      'check' => ['Définissez le conflit d\'intérêts.', 'Pourquoi la discrétion s\'applique-t-elle aussi aux réseaux sociaux personnels ?'],
    ],
    'Communication institutionnelle et relations avec les médias' => [
      'goals' => ['Identifier qui parle au nom de l\'institution.', 'Distinguer communiqué, note d\'information et éléments de langage.', 'Organiser l\'accueil des médias lors d\'un événement.'],
      'more' => '<h3>Réponse type à une sollicitation</h3><p>« Je ne suis pas habilité à m\'exprimer. Le service de communication est à votre disposition : voici ses coordonnées. » La réponse est courtoise, brève et ne commente rien.</p>',
      'keep' => ['Une seule voix, préparée et validée.', 'Organiser le travail des journalistes sans l\'entraver inutilement.'],
      'check' => ['Quelle est la structure d\'un communiqué ?', 'Que répondre à un journaliste qui vous interroge sur l\'agenda d\'une personnalité ?'],
    ],
    'Communication de crise' => [
      'goals' => ['Appliquer les principes de rapidité, exactitude, empathie, cohérence et suivi.', 'Rédiger un premier message de crise.'],
      'more' => '<h3>Chronologie type</h3><table><thead><tr><th>Moment</th><th>Action</th></tr></thead><tbody><tr><td>Première heure</td><td>Activation de la cellule, vérification des faits, premier message</td></tr><tr><td>Premières heures</td><td>Information des personnes concernées et des partenaires, éléments de langage internes</td></tr><tr><td>Jours suivants</td><td>Points réguliers, réponse aux questions, retour d\'expérience</td></tr></tbody></table>',
      'keep' => ['Dire vite ce qui est vérifié, et annoncer la suite.', 'Les personnes touchées passent avant l\'institution.'],
      'check' => ['Quelles sont les quatre composantes d\'un premier message ?', 'Comment répondre à une rumeur sans l\'amplifier ?'],
    ],
  ],
  'new' => [
    ['Étude de cas : dilemmes déontologiques', 'case_study', 90, false, '<p>Dossier d\'étude de cas remis en séance.</p>'],
    ['Exercice : note d\'information et éléments de langage', 'practical', 120, false, '<p>Dossier d\'exercice remis en séance.</p>'],
  ],
  'assessment' => ['Questions ouvertes : droit, déontologie et communication', 'open', 'Répondez de manière structurée et argumentée. La copie est corrigée par le formateur selon le barème indiqué pour chaque question.', 45, [
    ['Un organisateur vous demande de contrôler l\'identité des invités et de fouiller leurs sacs à l\'entrée d\'une réception. Quelles questions juridiques vous posez-vous avant d\'accepter, et à qui les soumettez-vous ?', 'open', 7, 'Attendus : droit applicable au lieu, autorisation de l\'activité, compétence réservée aux autorités publiques, consentement et information des invités, recours au service juridique.'],
    ['Un collègue publie sur son compte personnel une photographie prise dans les coulisses d\'une visite officielle. Analysez la situation au regard de la déontologie et de la protection des données, puis proposez une conduite à tenir.', 'open', 6, 'Attendus : discrétion et confidentialité, données de tiers, risque pour la sécurité, retrait de la publication, information de la hiérarchie, rappel des règles à l\'équipe.'],
    ['Rédigez le premier message d\'une institution après un malaise survenu pendant une cérémonie publique, alors que des vidéos circulent déjà.', 'open', 7, 'Attendus : faits vérifiés sans spéculation, respect de la personne et du secret médical, mesures prises, échéance de la prochaine information, ton sobre.'],
  ]],
],

'depth' => [
'depth' => [

'Sources du droit applicable' => <<<'H'
<h3>Approfondissement</h3>
<p>Connaître le droit applicable ne fait pas du professionnel de la sécurité ou du protocole un juriste. Il s'agit de savoir poser les bonnes questions au bon moment et de reconnaître les situations où l'avis du service juridique est indispensable.</p>
<h4>Le contrôle de constitutionnalité et de conventionnalité</h4>
<p>Dans la plupart des États, une juridiction constitutionnelle vérifie la conformité des lois à la Constitution, et les juges peuvent écarter une règle contraire à un traité ratifié. Pour le praticien, la conséquence est concrète : une consigne ou un règlement qui méconnaît une liberté fondamentale expose l'institution et l'agent qui l'applique.</p>
<h4>Les immunités et privilèges</h4>
<p>La Convention de Vienne de 1961 garantit l'inviolabilité de la personne de l'agent diplomatique (article 29) et des locaux de la mission (article 22). Celle de 1963 accorde aux fonctionnaires consulaires des protections plus limitées. Les organisations internationales bénéficient d'accords de siège. Ces règles imposent à l'État d'accueil un devoir de protection ; elles interdisent aussi certaines mesures, comme la fouille d'un agent diplomatique.</p>
<h4>Exemple commenté</h4>
<p>Une ambassade organise une réception dans sa résidence et sollicite une société privée pour l'accueil. La résidence de l'ambassadeur bénéficie de l'inviolabilité : les autorités de l'État d'accueil n'y entrent qu'avec le consentement du chef de mission. La société privée agit sur demande de l'ambassade, dans le respect du droit local qui régit son activité. En cas d'incident sur la voie publique, la compétence revient aux autorités de l'État d'accueil.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Croire qu'un contrat ou une demande de la personnalité suffit à autoriser une mesure.</li><li>Appliquer à l'étranger les règles de son propre pays.</li><li>Confondre protocole d'usage et obligation juridique.</li></ul>
H,

'Nécessité, proportionnalité et usage de la force' => <<<'H'
<h3>Approfondissement</h3>
<p>Les critères de nécessité et de proportionnalité s'apprécient au moment de la décision, à partir des informations dont disposait l'agent. Ils sont ensuite examinés par la hiérarchie et, le cas échéant, par le juge. D'où l'importance d'une décision raisonnée et d'un compte rendu précis.</p>
<h4>Appréciation au cas par cas</h4>
<p>Une même mesure peut être proportionnée dans une situation et excessive dans une autre. Demander à une personne de reculer derrière une barrière est proportionné lorsque le passage d'un cortège est imminent ; l'empêcher durablement d'accéder à son domicile ne l'est pas. Le professionnel recherche toujours la mesure la moins contraignante qui suffit à garantir la sécurité.</p>
<h4>Le compte rendu</h4>
<p>Tout incident fait l'objet d'un compte rendu écrit, rédigé rapidement et de manière factuelle : date, heure, lieu, personnes présentes, faits constatés, mesures prises et motifs, autorités informées. Il ne contient ni appréciation sur les personnes ni supposition. Il est remis à la hiérarchie et conservé selon les règles de l'institution.</p>
<h4>Exemple commenté</h4>
<p>Lors d'une inauguration, un manifestant pacifique brandit une pancarte au premier rang. Le dispositif n'est pas menacé. La réponse proportionnée consiste à maintenir la distance et le cheminement prévus, à informer le chef de mission et, si nécessaire, les autorités compétentes. Arracher la pancarte serait à la fois inutile, disproportionné et contraire à la liberté d'expression.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Justifier une mesure par la seule commodité du dispositif.</li><li>Rédiger le compte rendu plusieurs jours après les faits.</li><li>Confondre fermeté de la posture et usage de la contrainte.</li></ul>
H,

'Données personnelles et confidentialité' => <<<'H'
<h3>Approfondissement</h3>
<p>La protection des données n'est pas une formalité administrative : une liste de passagers perdue, un agenda transmis par une messagerie non maîtrisée ou une photographie mal cadrée peuvent révéler des informations qui compromettent la sécurité d'une personne.</p>
<h4>Les droits des personnes</h4>
<p>Les lois de protection des données reconnaissent généralement aux personnes un droit d'information sur l'usage de leurs données, un droit d'accès, de rectification et, dans certains cas, d'opposition ou d'effacement. Une autorité de contrôle veille à leur respect. L'institution désigne un responsable du traitement qui répond aux demandes.</p>
<h4>Les données particulièrement sensibles</h4>
<p>Les informations relatives à la santé, aux convictions religieuses ou à la vie privée bénéficient d'une protection renforcée. Pour un événement, elles ne sont recueillies que si la personne les communique volontairement pour un besoin précis, régime alimentaire ou accessibilité par exemple, et ne sont partagées qu'avec le service qui en a besoin.</p>
<h4>Exemple commenté</h4>
<p>Pour un dîner officiel, le service du protocole reçoit les régimes alimentaires des invités. La liste transmise au traiteur ne mentionne que le numéro de table et le régime, sans le motif. Elle est détruite après le dîner. La liste nominative complète reste au protocole.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Utiliser des groupes de messagerie personnels pour transmettre des listes nominatives.</li><li>Conserver indéfiniment les fichiers d'un événement passé.</li><li>Publier des photographies d'équipe qui révèlent des lieux, des véhicules ou des horaires.</li></ul>
H,

"Éthique professionnelle et conflits d'intérêts" => <<<'H'
<h3>Approfondissement</h3>
<p>La déontologie ne se limite pas à l'interdiction des fautes graves. Elle guide les décisions ordinaires, celles qui ne sont réglées par aucun texte et pour lesquelles le professionnel doit se forger un jugement.</p>
<h4>Une méthode de résolution des dilemmes</h4>
<ol><li>Décrire les faits, sans interprétation.</li><li>Identifier les règles et valeurs en jeu : loi, règlement, déontologie, consignes.</li><li>Lister les options possibles, y compris celle de demander un avis.</li><li>Évaluer chaque option au regard des personnes concernées et de l'institution.</li><li>Décider, agir et rendre compte.</li></ol>
<h4>Les codes de conduite</h4>
<p>De nombreuses institutions publiques et entreprises se dotent d'un code de conduite. Dans le secteur de la sécurité privée, des initiatives internationales comme le Document de Montreux (2008) et le Code de conduite international des entreprises de sécurité privée (2010) rappellent les obligations de respect du droit et des droits humains.</p>
<h4>Exemple commenté</h4>
<p>Un fournisseur de véhicules propose à un chargé de protocole un week-end offert, quelques semaines avant le renouvellement d'un marché. Même si le chargé de protocole ne décide pas seul, l'invitation peut paraître influencer son avis. Il la refuse, en informe sa hiérarchie et, si un lien personnel existe avec le fournisseur, se retire de la procédure.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Considérer qu'un avantage modeste ne pose jamais de difficulté.</li><li>Régler seul une situation ambiguë sans en référer.</li><li>Confondre loyauté envers l'institution et obéissance à un ordre manifestement illégal.</li></ul>
H,

'Communication institutionnelle et relations avec les médias' => <<<'H'
<h3>Approfondissement</h3>
<p>La communication institutionnelle obéit à une chaîne de validation. Elle garantit l'exactitude et la cohérence des messages, mais elle a un coût en délais : il faut donc l'anticiper, en préparant les messages prévisibles avant l'événement.</p>
<h4>Le plan de communication d'un événement</h4>
<table><thead><tr><th>Élément</th><th>Contenu</th></tr></thead><tbody><tr><td>Messages clés</td><td>Ce que l'institution veut faire comprendre, en trois points</td></tr><tr><td>Publics</td><td>Invités, presse, grand public, partenaires, équipes internes</td></tr><tr><td>Canaux</td><td>Communiqué, site officiel, réseaux sociaux de l'institution, point presse</td></tr><tr><td>Calendrier</td><td>Annonce, accréditations, jour J, bilan</td></tr><tr><td>Validation</td><td>Qui valide quoi, et dans quel délai</td></tr></tbody></table>
<h4>Les accréditations</h4>
<p>Pour un événement officiel, les journalistes s'accréditent auprès du service de communication. L'accréditation précise les zones accessibles, les horaires et les règles de prise de vue. Elle repose sur des critères publics et non discriminatoires ; un refus doit pouvoir être justifié par des motifs de sécurité ou de capacité.</p>
<h4>Exemple commenté</h4>
<p>À la fin d'une cérémonie, un journaliste interroge un agent de protocole sur le prochain déplacement de la personnalité. L'agent répond qu'il n'est pas habilité à s'exprimer et oriente vers le service de communication. Il signale ensuite l'échange à sa hiérarchie, sans commentaire sur le journaliste.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Répondre « sans commentaire » sur un ton qui laisse entendre une information.</li><li>Laisser circuler un conducteur interne parmi les médias.</li><li>Publier une information avant sa validation officielle.</li></ul>
H,

'Communication de crise' => <<<'H'
<h3>Approfondissement</h3>
<p>Les réseaux sociaux ont réduit à quelques minutes le délai entre un événement et sa diffusion publique. La communication de crise ne peut donc plus attendre la connaissance complète des faits : elle s'organise pour informer par étapes, sans jamais affirmer ce qui n'est pas vérifié.</p>
<h4>La préparation</h4>
<p>Une institution prépare à froid ses scénarios de crise les plus probables, les messages types correspondants, la liste des porte-parole et la chaîne de validation accélérée. Les messages types sont des trames : ils sont toujours adaptés aux faits réels avant diffusion.</p>
<h4>La cellule de crise</h4>
<p>La communication y est représentée dès l'activation. Elle reçoit les informations vérifiées, propose les messages, les fait valider par l'autorité et en assure la diffusion. Elle tient un registre horodaté des messages publiés et des sollicitations reçues.</p>
<h4>Exemple commenté</h4>
<p>Une panne électrique interrompt une conférence internationale et des vidéos de la salle plongée dans le noir circulent. Vingt minutes plus tard, l'institution publie : « Une coupure d'électricité a interrompu la conférence à 15 h 10. Les participants ont été accompagnés dans le calme vers les espaces d'accueil ; aucune personne n'a été blessée. Les travaux reprendront dès le rétablissement du courant. Prochaine information à 16 heures. »</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Attendre d'avoir toutes les réponses pour s'exprimer.</li><li>Laisser plusieurs responsables s'exprimer avec des versions différentes.</li><li>Oublier l'information des équipes internes, qui apprennent les faits par la presse.</li></ul>
H,

],
'practice' => [

'Étude de cas : dilemmes déontologiques' => <<<'H'
<aside><h4>Objectifs de l'étude de cas</h4><ul><li>Appliquer une méthode de résolution des dilemmes déontologiques.</li><li>Identifier les règles juridiques et déontologiques en jeu.</li><li>Rédiger une décision argumentée et le compte rendu correspondant.</li></ul></aside>
<h3>Mise en situation</h3>
<p>Vous êtes adjoint au responsable d'un service du protocole et de la sécurité d'une institution publique. Au cours d'une même semaine, trois situations vous sont soumises.</p>
<table><thead><tr><th>Situation</th><th>Faits</th></tr></thead><tbody><tr><td>1</td><td>Un traiteur candidat au prochain marché de réceptions vous invite, avec votre conjoint, à un dîner dans un restaurant réputé.</td></tr><tr><td>2</td><td>Un proche vous demande l'horaire d'arrivée d'une personnalité étrangère pour pouvoir la saluer à l'aéroport.</td></tr><tr><td>3</td><td>Un supérieur vous demande de retirer de la liste d'accréditation un journaliste dont les articles déplaisent, sans motif de sécurité.</td></tr></tbody></table>
<h3>Consignes</h3>
<ol><li>Pour chaque situation, décrivez les faits et identifiez les règles et valeurs en jeu.</li><li>Listez les options possibles et évaluez-les.</li><li>Indiquez la décision que vous prenez et la personne que vous informez.</li><li>Rédigez, pour la situation 3, la note que vous adressez à votre hiérarchie.</li><li>Présentez oralement l'une des trois situations en quatre minutes.</li></ol>
<h3>Livrable attendu</h3>
<p>Un dossier de trois analyses argumentées, d'une page chacune au plus, accompagné de la note de la situation 3.</p>
<h3>Grille d'évaluation</h3>
<table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Identification des règles et valeurs en jeu</td><td>5</td></tr><tr><td>Rigueur de la méthode et pertinence des options</td><td>5</td></tr><tr><td>Justesse des décisions et de l'information de la hiérarchie</td><td>5</td></tr><tr><td>Qualité rédactionnelle de la note</td><td>3</td></tr><tr><td>Présentation orale</td><td>2</td></tr></tbody></table>
<aside><h4>Points de vigilance</h4><ul><li>La situation 2 concerne une information confidentielle, même si la demande paraît bienveillante.</li><li>Dans la situation 3, l'accréditation repose sur des critères publics ; un ordre manifestement illégal ou discriminatoire doit être signalé, par écrit et avec courtoisie.</li><li>Les situations sont fictives et ne visent aucune institution réelle.</li></ul></aside>
H,

"Exercice : note d'information et éléments de langage" => <<<'H'
<aside><h4>Objectifs de l'exercice</h4><ul><li>Rédiger une note d'information interne claire et utilisable.</li><li>Formuler des éléments de langage validables.</li><li>Préparer un premier message en cas d'incident.</li></ul></aside>
<h3>Mise en situation</h3>
<p>Une institution publique organise dans trois semaines une journée portes ouvertes de son siège, avec la visite d'une exposition et un discours de son président. Environ huit cents visiteurs sont attendus, ainsi qu'une vingtaine de journalistes. Des travaux de voirie perturbent l'accès principal.</p>
<h3>Travail demandé</h3>
<ol><li>Rédigez la note d'information destinée aux agents d'accueil, de protocole et de sécurité : objet, horaires, accès, consignes, contacts, ce qu'ils peuvent dire et ce qu'ils doivent orienter.</li><li>Proposez quatre éléments de langage sur l'événement, dont un sur les travaux de voirie.</li><li>Rédigez le communiqué d'annonce de la journée, en dix lignes au plus.</li><li>Rédigez le premier message à diffuser si l'accès principal doit être fermé le jour même.</li><li>Indiquez, pour chaque document, qui le valide.</li></ol>
<h3>Livrable attendu</h3>
<p>Un dossier comprenant la note d'information, les éléments de langage, le communiqué, le premier message et le circuit de validation.</p>
<h3>Grille d'évaluation</h3>
<table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Clarté et utilité opérationnelle de la note d'information</td><td>6</td></tr><tr><td>Pertinence et simplicité des éléments de langage</td><td>4</td></tr><tr><td>Qualité du communiqué</td><td>4</td></tr><tr><td>Premier message en cas d'incident</td><td>4</td></tr><tr><td>Circuit de validation</td><td>2</td></tr></tbody></table>
<aside><h4>Points de vigilance</h4><ul><li>La note d'information ne contient aucun élément restreint : elle est remise à des équipes nombreuses.</li><li>Un élément de langage tient en une phrase simple, vraie et vérifiable.</li><li>Le premier message annonce l'échéance de la prochaine information.</li></ul></aside>
H,

],
],
];
