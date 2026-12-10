<?php
// Enrichment of the protocol modules (DEMO). See enrichment.php.
return [
  'protocole-presidentiel' => [
    'chapters' => [
      ['Cérémonies et préséance', 'Concevoir une cérémonie officielle et ordonner les autorités.', ['Organisation des cérémonies officielles', 'Préséance et ordre protocolaire', 'Atelier : plan de table d\'un dîner officiel']],
      ['Visites, délégations et audiences', 'Préparer et conduire les séquences d\'une visite officielle.', ['Organisation des visites d\'État', 'Accueil des délégations étrangères', 'Gestion des audiences officielles', 'Étude de cas : visite d\'État en quarante-huit heures']],
    ],
    'lessons' => [
      'Organisation des cérémonies officielles' => [
        'goals' => ['Identifier les étapes de préparation d\'une cérémonie.', 'Rédiger un conducteur minuté.', 'Répartir les rôles entre protocole, sécurité, communication et logistique.'],
        'more' => "<h3>Les quatre temps d'une cérémonie</h3><table><thead><tr><th>Temps</th><th>Contenu</th><th>Livrable</th></tr></thead><tbody><tr><td>Conception</td><td>Objet, autorités présentes, symbolique, lieu, date</td><td>Note de cadrage validée par le cabinet</td></tr><tr><td>Préparation</td><td>Invitations, placement, discours, honneurs, logistique</td><td>Conducteur, listes, plans</td></tr><tr><td>Répétition</td><td>Repérage des cheminements et des places, essais techniques</td><td>Conducteur corrigé</td></tr><tr><td>Conduite</td><td>Exécution minutée, gestion des imprévus</td><td>Compte rendu et retour d'expérience</td></tr></tbody></table><h3>Le conducteur</h3><p>Le conducteur décrit chaque séquence : heure, durée, lieu précis, acteurs, action, responsable et observations. Il est diffusé à tous les intervenants dans une version unique et datée. Toute modification donne lieu à une nouvelle version, signalée comme telle.</p><blockquote>Une cérémonie réussie est une cérémonie dont personne ne remarque l'organisation.</blockquote>",
        'keep' => ['Le conducteur unique et daté est la référence de tous les intervenants.', 'La répétition sur place est indispensable pour toute cérémonie importante.', 'La coordination avec la sécurité commence dès la conception.'],
        'check' => ['Quelles informations doit contenir chaque ligne d\'un conducteur ?', 'Pourquoi diffuser une seule version datée du conducteur ?'],
      ],
      'Préséance et ordre protocolaire' => [
        'goals' => ['Distinguer préséance légale et préséance d\'usage.', 'Établir un ordre de préséance argumenté.', 'Appliquer les règles de placement à une table et en tribune.'],
        'more' => "<h3>Les sources de la préséance</h3><ul><li><strong>Les textes nationaux</strong> lorsqu'ils existent : ils fixent le rang des autorités de l'État.</li><li><strong>Les usages</strong>, qui complètent les textes et règlent les situations non prévues.</li><li><strong>La qualité de l'hôte</strong> : celui qui reçoit organise et peut céder sa place d'honneur à une autorité de rang supérieur.</li></ul><h3>Placement à table</h3><table><thead><tr><th>Usage</th><th>Disposition</th><th>Places d'honneur</th></tr></thead><tbody><tr><td>À la française</td><td>Hôte et co-hôte face à face, au centre des grands côtés</td><td>À droite de l'hôte puis à droite du co-hôte</td></tr><tr><td>À l'anglaise</td><td>Hôte et co-hôte aux extrémités de la table</td><td>À droite de chacun d'eux</td></tr></tbody></table><p>Dans tous les cas, l'alternance des invités, la langue parlée, les relations entre délégations et les contraintes de sécurité sont prises en compte. Le chef du protocole justifie chaque arbitrage par écrit lorsque le rang est discutable.</p>",
        'keep' => ['La place d\'honneur est à droite de l\'hôte.', 'Un ordre de préséance doit pouvoir être justifié.', 'Les usages complètent les textes, sans les contredire.'],
        'check' => ['Quelle différence faites-vous entre une table à la française et une table à l\'anglaise ?', 'Que faire lorsque aucun texte ne règle le rang de deux invités ?'],
      ],
      'Organisation des visites d\'État' => [
        'goals' => ['Distinguer les catégories de visites officielles.', 'Construire le programme d\'une visite d\'État.', 'Coordonner les services impliqués.'],
        'more' => "<h3>Catégories de visites</h3><table><thead><tr><th>Catégorie</th><th>Caractéristiques</th></tr></thead><tbody><tr><td>Visite d'État</td><td>Niveau le plus élevé ; honneurs complets, dîner d'État, programme officiel étendu</td></tr><tr><td>Visite officielle</td><td>Honneurs et entretiens officiels, programme plus resserré</td></tr><tr><td>Visite de travail</td><td>Entretiens ciblés, cérémonial réduit</td></tr><tr><td>Visite privée</td><td>Aucun cérémonial ; courtoisies éventuelles</td></tr></tbody></table><h3>Calendrier de préparation</h3><ol><li>Accord diplomatique sur les dates et la catégorie.</li><li>Mission préparatoire conjointe des deux protocoles.</li><li>Programme provisoire, puis définitif, partagé avec la sécurité.</li><li>Dossiers des délégations, transports, hébergement, interprétation.</li><li>Répétitions et réunion de coordination finale.</li></ol>",
        'keep' => ['La catégorie de visite détermine le niveau des honneurs.', 'Le programme se construit avec le protocole de la partie invitée.'],
        'check' => ['Citez les quatre catégories de visites et une différence entre chacune.'],
      ],
      'Accueil des délégations étrangères' => [
        'goals' => ['Préparer le dossier d\'une délégation.', 'Définir le rôle de l\'officier de liaison.'],
        'more' => "<h3>Le dossier de délégation</h3><ul><li>Liste nominative avec fonctions, rang et ordre protocolaire.</li><li>Arrivées et départs, véhicules, hébergement.</li><li>Besoins d'interprétation, régimes alimentaires, contraintes religieuses ou médicales communiquées volontairement.</li><li>Contacts de l'officier de liaison et de l'ambassade.</li></ul><p>Ces informations sont personnelles : elles sont partagées uniquement avec les services qui en ont besoin et détruites après la visite.</p>",
        'keep' => ['L\'officier de liaison est l\'interlocuteur unique de la délégation.', 'Les données personnelles des délégués sont protégées.'],
        'check' => ['Quelles informations du dossier de délégation sont des données personnelles ?'],
      ],
      'Gestion des audiences officielles' => [
        'goals' => ['Instruire une demande d\'audience.', 'Préparer et conduire le déroulement d\'une audience.'],
        'more' => "<h3>Déroulement type</h3><table><thead><tr><th>Séquence</th><th>Responsable</th></tr></thead><tbody><tr><td>Accueil au point d'arrivée et accompagnement</td><td>Protocole</td></tr><tr><td>Présentations et photographie officielle</td><td>Protocole et communication</td></tr><tr><td>Entretien</td><td>Cabinet, éventuellement interprète</td></tr><tr><td>Raccompagnement</td><td>Protocole</td></tr><tr><td>Compte rendu</td><td>Cabinet</td></tr></tbody></table>",
        'keep' => ['Une audience commence par une demande écrite et motivée.', 'Le respect de l\'horaire est une marque de considération.'],
        'check' => ['Qui rédige le compte rendu d\'une audience, et pourquoi ?'],
      ],
    ],
    'new' => [
      ['Atelier : plan de table d\'un dîner officiel', 'practical', 90, false, "<aside><h4>Consigne</h4><p>Vous organisez un dîner officiel de douze couverts offert par le ministre des Affaires étrangères en l'honneur d'un homologue étranger. Les invités et leurs fonctions vous sont remis en séance.</p></aside><h3>Travail demandé</h3><ol><li>Établir l'ordre de préséance des invités et le justifier.</li><li>Proposer un plan de table à la française, puis à l'anglaise.</li><li>Indiquer les adaptations nécessaires pour l'interprétation.</li><li>Rédiger le carton d'invitation et la liste de placement.</li></ol><h3>Critères d'évaluation</h3><table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Justesse de la préséance</td><td>8</td></tr><tr><td>Qualité des plans</td><td>6</td></tr><tr><td>Rédaction des documents</td><td>4</td></tr><tr><td>Présentation orale</td><td>2</td></tr></tbody></table>"],
      ['Étude de cas : visite d\'État en quarante-huit heures', 'case_study', 75, false, "<aside><h4>Situation</h4><p>Un chef d'État étranger confirme une visite d'État de deux jours. Six semaines avant la date, l'ambassade transmet une délégation de vingt-deux personnes, dont trois ministres, une délégation d'affaires et des journalistes accrédités. Le programme souhaité comprend un entretien en tête à tête, une séance de travail élargie, un dîner d'État, la visite d'un site culturel et une rencontre économique.</p></aside><h3>Questions</h3><ol><li>Quelles réunions de coordination organisez-vous, avec qui, et à quelle échéance ?</li><li>Proposez un programme minuté des deux journées.</li><li>Quelles informations demandez-vous à l'ambassade ?</li><li>Identifiez trois risques d'organisation et la mesure correspondante.</li></ol><h3>Éléments de corrigé</h3><p>Le corrigé détaillé est remis en séance après le travail en groupe. Il insiste sur la répartition des responsabilités entre protocole, sécurité, communication et logistique, et sur la validation du programme par les deux parties.</p>"],
    ],
    'assessment' => ['Étude de cas : conducteur et préséance', 'case_study', 'Répondez de manière structurée et argumentée. La copie est corrigée par le formateur selon le barème indiqué pour chaque question.', 60, [
      ['Une cérémonie d\'inauguration réunit un ministre, le gouverneur de la région, le maire de la commune et l\'ambassadeur du pays donateur. Proposez un ordre de préséance et justifiez chaque choix.', 'open', 8, 'Attendus : rôle de l\'hôte, textes nationaux ou usages, place de l\'ambassadeur au titre du partenariat, cohérence de la justification.'],
      ['Rédigez les six premières lignes du conducteur de cette cérémonie, de l\'arrivée des invités au premier discours.', 'open', 8, 'Attendus : heure, durée, lieu, acteurs, action, responsable ; minutage réaliste ; coordination avec la sécurité.'],
      ['Le ministre annonce un retard de quarante minutes. Quelles décisions prenez-vous et qui informez-vous ?', 'open', 4, 'Attendus : information immédiate des autorités présentes et de l\'hôte, réorganisation des séquences, conducteur révisé et diffusé.'],
    ]],
  ],
  'protocole-diplomatique' => [
    'resources' => [
      ['Convention de Vienne sur les relations diplomatiques (1961)', 'Texte officiel publié par l\'Organisation des Nations unies, version française (PDF).', 'https://legal.un.org/ilc/texts/instruments/french/conventions/9_1_1961.pdf'],
      ['Convention de Vienne sur les relations consulaires (1963)', 'Texte officiel publié par l\'Organisation des Nations unies, version française (PDF).', 'https://legal.un.org/ilc/texts/instruments/french/conventions/9_2_1963.pdf'],
    ],
    'chapters' => [
      ['Droit et usages diplomatiques', 'Fondements juridiques et règles de courtoisie internationale.', ['Relations diplomatiques', 'Protocole consulaire', 'Étiquette internationale', 'Atelier : rédaction d\'une note verbale']],
      ['Sommets et communication', 'Organiser une rencontre internationale et en porter la parole.', ['Organisation des sommets internationaux', 'Communication institutionnelle', 'Étude de cas : sommet régional et crise médiatique']],
    ],
    'lessons' => [
      'Relations diplomatiques' => [
        'goals' => ['Connaître les principaux articles de la Convention de Vienne de 1961.', 'Décrire l\'arrivée d\'un chef de mission.', 'Distinguer privilèges et immunités.'],
        'more' => "<h3>Repères dans la Convention de Vienne de 1961</h3><table><thead><tr><th>Article</th><th>Objet</th></tr></thead><tbody><tr><td>3</td><td>Fonctions de la mission diplomatique</td></tr><tr><td>4</td><td>Agrément du chef de mission par l'État accréditaire</td></tr><tr><td>13</td><td>Entrée en fonctions du chef de mission</td></tr><tr><td>14 et 16</td><td>Classes des chefs de mission et préséance au sein de chaque classe</td></tr><tr><td>22</td><td>Inviolabilité des locaux de la mission</td></tr><tr><td>27</td><td>Libre communication et valise diplomatique</td></tr><tr><td>29 et 31</td><td>Inviolabilité de la personne et immunité de juridiction de l'agent diplomatique</td></tr></tbody></table><p>Au sein d'une même classe, les chefs de mission prennent rang selon la date et l'heure de leur entrée en fonctions. Le doyen du corps diplomatique est, selon l'usage du pays, le plus ancien des ambassadeurs ou le représentant du Saint-Siège.</p><p>Les privilèges et immunités ne sont pas accordés au bénéfice personnel des agents : ils garantissent l'accomplissement efficace des fonctions de la mission. Ils n'exonèrent pas de l'obligation de respecter les lois de l'État accréditaire.</p>",
        'keep' => ['L\'agrément précède la nomination du chef de mission.', 'La préséance dans une classe dépend de la date d\'entrée en fonctions.', 'Les immunités servent la fonction, non la personne.'],
        'check' => ['Quelles sont les classes de chefs de mission ?', 'Pourquoi les immunités ne constituent-elles pas un privilège personnel ?'],
      ],
      'Étiquette internationale' => [
        'goals' => ['Employer les titres et formules d\'adresse usuels.', 'Adapter son comportement au contexte culturel.'],
        'more' => "<h3>Formules usuelles</h3><table><thead><tr><th>Fonction</th><th>Adresse orale</th><th>Suscription écrite</th></tr></thead><tbody><tr><td>Chef d'État</td><td>Monsieur le Président, Madame la Présidente</td><td>Son Excellence Monsieur, Madame le Président de la République de</td></tr><tr><td>Ambassadeur</td><td>Monsieur l'Ambassadeur, Madame l'Ambassadeur</td><td>Son Excellence Monsieur, Madame</td></tr><tr><td>Ministre</td><td>Monsieur le Ministre, Madame la Ministre</td><td>Selon l'usage national</td></tr></tbody></table><p>Les usages varient selon les pays : le service du protocole vérifie les titres auprès de l'ambassade concernée avant toute correspondance ou impression.</p>",
        'keep' => ['Les titres se vérifient auprès de l\'ambassade concernée.', 'La ponctualité et la sobriété sont des valeurs partagées.'],
        'check' => ['Où vérifier le titre exact d\'une autorité étrangère ?'],
      ],
      'Protocole consulaire' => [
        'goals' => ['Distinguer fonctions diplomatiques et consulaires.', 'Connaître l\'exequatur et les classes de chefs de poste consulaire.'],
        'more' => "<h3>Repères dans la Convention de Vienne de 1963</h3><ul><li>Article 5 : fonctions consulaires, dont la protection des ressortissants et la délivrance de documents.</li><li>Article 9 : classes des chefs de poste consulaire, consuls généraux, consuls, vice-consuls et agents consulaires.</li><li>Article 12 : exequatur délivré par l'État de résidence.</li><li>Article 36 : communication avec les ressortissants de l'État d'envoi.</li></ul>",
        'keep' => ['Le chef de poste consulaire exerce ses fonctions après l\'exequatur.', 'La protection des ressortissants est la mission première des consulats.'],
        'check' => ['Qu\'est-ce que l\'exequatur et qui le délivre ?'],
      ],
      'Organisation des sommets internationaux' => [
        'goals' => ['Décrire l\'organigramme d\'un comité d\'organisation.', 'Établir le rétroplanning d\'un sommet.', 'Organiser les accréditations.'],
        'more' => "<h3>Rétroplanning indicatif</h3><table><thead><tr><th>Échéance</th><th>Étapes</th></tr></thead><tbody><tr><td>Six mois</td><td>Comité d'organisation, budget, choix du site</td></tr><tr><td>Trois mois</td><td>Invitations, hébergement, plan de sécurité, centre de presse</td></tr><tr><td>Un mois</td><td>Accréditations, programme définitif, interprétation</td></tr><tr><td>Une semaine</td><td>Répétitions, réunion de coordination générale</td></tr><tr><td>Après le sommet</td><td>Bilan, remerciements, retour d'expérience</td></tr></tbody></table><p>L'ordre de placement des chefs de délégation suit en général l'ordre alphabétique des noms d'États dans la langue de travail, ou un ordre tiré au sort, sauf usage propre à l'organisation internationale concernée.</p>",
        'keep' => ['Un sommet se prépare à rebours à partir de la date de clôture.', 'Le placement des délégations obéit à une règle neutre, annoncée à l\'avance.'],
        'check' => ['Pourquoi utiliser l\'ordre alphabétique pour placer les délégations ?'],
      ],
      'Communication institutionnelle' => [
        'goals' => ['Rédiger des éléments de langage.', 'Organiser la communication pendant un événement officiel.'],
        'more' => "<h3>Structure d'éléments de langage</h3><ol><li>Le message principal, en une phrase.</li><li>Trois arguments vérifiés.</li><li>Les questions probables et les réponses validées.</li><li>Ce qui ne relève pas de la parole de l'institution.</li></ol>",
        'keep' => ['Une seule parole officielle, validée et cohérente.'],
        'check' => ['Quelles sont les quatre parties d\'éléments de langage ?'],
      ],
    ],
    'new' => [
      ['Atelier : rédaction d\'une note verbale', 'practical', 60, false, "<aside><h4>Consigne</h4><p>Rédigez la note verbale par laquelle un ministère des Affaires étrangères informe les missions diplomatiques accréditées de l'organisation d'une réception à l'occasion de la fête nationale.</p></aside><h3>Rappels de forme</h3><ul><li>La note verbale est rédigée à la troisième personne et n'est pas signée ; elle porte le sceau ou le paraphe du service.</li><li>Elle s'ouvre et se clôt par les formules de courtoisie d'usage.</li><li>Elle est numérotée, datée et référencée.</li></ul><h3>Critères d'évaluation</h3><p>Respect de la forme, précision des informations pratiques, correction de la langue et des titres.</p>"],
      ['Étude de cas : sommet régional et crise médiatique', 'case_study', 75, false, "<aside><h4>Situation</h4><p>À la veille d'un sommet régional réunissant douze délégations, une rumeur diffusée sur les réseaux sociaux annonce le report de l'événement. Plusieurs délégations interrogent le secrétariat ; la presse sollicite une déclaration.</p></aside><h3>Questions</h3><ol><li>Qui décide de la réponse, et dans quel délai ?</li><li>Rédigez un communiqué de trois phrases.</li><li>Comment informez-vous les délégations avant la presse ?</li><li>Quels enseignements retenir pour le plan de communication ?</li></ol>"],
    ],
    'assessment' => ['Questions ouvertes : relations diplomatiques et sommets', 'open', 'Répondez précisément en citant, lorsque c\'est utile, les articles des Conventions de Vienne.', 45, [
      ['Décrivez les étapes qui conduisent un ambassadeur de sa nomination à son entrée en fonctions.', 'open', 7, 'Attendus : demande d\'agrément, nomination, arrivée, copie figurée remise au ministère, présentation des lettres de créance, article 13.'],
      ['Expliquez la différence entre une mission diplomatique et un poste consulaire.', 'open', 6, 'Attendus : fonctions (articles 3 de 1961 et 5 de 1963), lettres de créance et exequatur, représentation et protection des ressortissants.'],
      ['Proposez une règle de placement des chefs de délégation pour un sommet de douze États et justifiez-la.', 'open', 7, 'Attendus : règle neutre annoncée à l\'avance, ordre alphabétique dans la langue de travail ou tirage au sort, place de l\'hôte.'],
    ]],
  ],
];
