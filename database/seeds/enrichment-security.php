<?php
// Enrichment of the security modules (DEMO). Method, law, governance and management only:
// operational techniques are taught exclusively in supervised in-person sessions.
return [
  'protection-rapprochee' => [
    'resources' => [
      ['Convention sur la prévention et la répression des infractions contre les personnes jouissant d\'une protection internationale (1973)', 'Texte officiel publié par l\'Organisation des Nations unies, version française (PDF).', 'https://legal.un.org/ilc/texts/instruments/french/conventions/9_4_1973.pdf'],
    ],
    'chapters' => [
      ['Cadre et principes', 'Missions, limites, droit applicable et déontologie.', ['Fondamentaux de la protection des personnalités', 'Déontologie et cadre juridique']],
      ['Préparer une mission', 'Évaluer les risques, communiquer et rédiger.', ['Évaluation générale des risques', 'Communication professionnelle', 'Exercice : note de sûreté d\'un déplacement']],
      ['Travail en équipe et urgences', 'Contenus restreints, dispensés en présentiel.', ['Coordination des équipes', 'Gestion des situations d\'urgence', 'Étude de cas : déplacement officiel en province']],
    ],
    'lessons' => [
      'Fondamentaux de la protection des personnalités' => [
        'goals' => ['Définir la mission de protection et ses limites.', 'Expliquer les principes d\'anticipation, de discrétion et de proportionnalité.', 'Identifier les acteurs d\'une mission.'],
        'more' => "<h3>Ce que la protection n'est pas</h3><p>La protection n'est ni un service d'ordre, ni une mission de police, ni une démonstration de force. Elle ne remplace pas les services de l'État, seuls compétents pour les missions régaliennes, avec lesquels elle se coordonne.</p><h3>Répartition des rôles</h3><table><thead><tr><th>Acteur</th><th>Rôle</th></tr></thead><tbody><tr><td>Chef de mission</td><td>Décide, coordonne, rend compte au mandant</td></tr><tr><td>Équipe de proximité</td><td>Accompagne la personnalité selon les consignes</td></tr><tr><td>Équipe de reconnaissance</td><td>Prépare les lieux et itinéraires en amont</td></tr><tr><td>Cabinet et protocole</td><td>Fixent l'agenda et les séquences officielles</td></tr><tr><td>Autorités compétentes</td><td>Exercent les prérogatives de puissance publique</td></tr></tbody></table>",
        'keep' => ['Anticipation, discrétion, proportionnalité.', 'La protection agit en coordination avec les autorités, jamais à leur place.'],
        'check' => ['Pourquoi la proportionnalité est-elle un principe et non une option ?', 'Quel acteur fixe l\'agenda de la personnalité ?'],
      ],
      'Déontologie et cadre juridique' => [
        'goals' => ['Situer l\'action de protection dans le droit applicable.', 'Appliquer les obligations de confidentialité et de loyauté.'],
        'more' => "<h3>Dilemmes professionnels</h3><p>Les situations suivantes sont discutées en séance : une demande de la personnalité contraire à la loi locale ; un journaliste qui photographie un lieu privé ; un collègue qui partage l'agenda sur une messagerie personnelle. Dans chaque cas, la réponse attendue s'appuie sur la loi, le contrat et le code de déontologie.</p>",
        'keep' => ['La loi du pays d\'intervention s\'impose toujours.', 'La confidentialité couvre l\'agenda, les échanges et la vie privée.', 'Aucune formation ne remplace les agréments délivrés par les autorités.'],
        'check' => ['Que faire si la personnalité demande un acte contraire à la loi ?'],
      ],
      'Évaluation générale des risques' => [
        'goals' => ['Appliquer la méthode en cinq temps.', 'Construire une matrice probabilité et gravité.', 'Rédiger une note de sûreté.'],
        'more' => "<h3>Matrice des risques</h3><table><thead><tr><th>Probabilité / gravité</th><th>Faible</th><th>Moyenne</th><th>Élevée</th></tr></thead><tbody><tr><th>Élevée</th><td>Modéré</td><td>Important</td><td>Critique</td></tr><tr><th>Moyenne</th><td>Faible</td><td>Modéré</td><td>Important</td></tr><tr><th>Faible</th><td>Négligeable</td><td>Faible</td><td>Modéré</td></tr></tbody></table><h3>Plan de la note de sûreté</h3><ol><li>Objet et contexte du déplacement.</li><li>Synthèse des risques retenus et niveau global.</li><li>Mesures proposées et moyens nécessaires.</li><li>Points de décision soumis au mandant.</li></ol>",
        'keep' => ['Un risque se mesure, il ne se suppose pas.', 'La note de sûreté se lit en deux minutes.'],
        'check' => ['Placez dans la matrice un risque peu probable mais aux conséquences graves.'],
      ],
      'Communication professionnelle' => [
        'goals' => ['Structurer un message bref et sans ambiguïté.', 'Préserver la confidentialité des échanges.'],
        'more' => "<h3>Structure d'un message</h3><p>Qui appelle, qui est appelé, quoi, où, quand, et la demande de confirmation. Le message est répété par le destinataire lorsqu'il contient une heure, un lieu ou une instruction.</p>",
        'keep' => ['Information, demande et ordre ne se confondent pas.', 'Toute instruction est confirmée.'],
        'check' => ['Pourquoi faire répéter un horaire par le destinataire ?'],
      ],
      'Coordination des équipes' => [
        'goals' => ['Décrire l\'organisation générale d\'une équipe.', 'Préparer un briefing et un débriefing.'],
        'more' => "<h3>Structure d'un briefing</h3><ol><li>Situation et programme de la journée.</li><li>Mission de l'équipe.</li><li>Répartition des rôles.</li><li>Points d'attention et consignes particulières.</li><li>Moyens de liaison et chaîne de commandement.</li><li>Questions.</li></ol><p>Les techniques opérationnelles associées sont enseignées en présentiel, aux participants admis, sous la responsabilité d'un formateur habilité.</p>",
        'keep' => ['Un briefing court, structuré et suivi de questions.'],
        'check' => ['Quelles sont les six parties d\'un briefing ?'],
      ],
      'Gestion des situations d\'urgence' => [
        'goals' => ['Appliquer la démarche protéger, alerter, secourir.', 'Connaître le rôle de chacun lors d\'une urgence médicale.'],
        'more' => "<h3>Protéger, alerter, secourir</h3><p>Face à une urgence, la première action consiste à supprimer ou écarter le danger pour la victime, les témoins et soi-même. Vient ensuite l'alerte des secours, avec un message précis : lieu, nature de l'urgence, nombre de victimes, état apparent. Enfin, les gestes de premiers secours sont pratiqués par une personne formée.</p><p>Une formation certifiante aux premiers secours, délivrée par un organisme agréé, est vivement recommandée en complément du module. Les exercices d'urgence sont conduits uniquement en présentiel.</p>",
        'keep' => ['Protéger, alerter, secourir, dans cet ordre.', 'Le message d\'alerte précise le lieu, la nature et le nombre de victimes.'],
        'check' => ['Que doit contenir un message d\'alerte aux secours ?'],
      ],
    ],
    'new' => [
      ['Exercice : note de sûreté d\'un déplacement', 'practical', 90, false, "<aside><h4>Consigne</h4><p>Une ministre se rend pour une journée dans une ville moyenne : inauguration d'un centre de santé, déjeuner avec les élus, rencontre avec des associations. À partir du programme fourni, rédigez une note de sûreté de deux pages au plus.</p></aside><h3>Attendus</h3><ul><li>Le contexte et le programme résumés.</li><li>Une matrice des risques comportant au moins cinq risques, y compris des risques non intentionnels.</li><li>Des mesures proportionnées et réalistes.</li><li>Les décisions à soumettre au cabinet.</li></ul><p>Les informations utilisées doivent provenir de sources ouvertes et licites.</p>"],
      ['Étude de cas : déplacement officiel en province', 'case_study', 60, false, "<aside><h4>Situation</h4><p>La veille d'un déplacement, le cabinet ajoute au programme une visite de marché non prévue. Les organisateurs locaux annoncent une forte affluence et la présence de médias.</p></aside><h3>Questions</h3><ol><li>Quelles informations demandez-vous avant de donner un avis ?</li><li>Quelles options présentez-vous au cabinet ?</li><li>Comment rendez-vous compte de votre analyse par écrit ?</li></ol><p>Le corrigé est discuté en séance ; il valorise la proportionnalité et la clarté de l'avis rendu au décideur.</p>"],
    ],
    'assessment' => ['Étude de cas : note de sûreté', 'case_study', 'À partir de la situation décrite dans chaque question, répondez de façon structurée. Copie corrigée par le formateur.', 60, [
      ['Une personnalité participe à un forum économique dans un hôtel. Identifiez cinq risques, dont deux non intentionnels, et placez-les dans une matrice probabilité et gravité.', 'open', 8, 'Attendus : risques plausibles et non dramatisés, deux risques non intentionnels (sanitaire, incendie, panne), matrice cohérente.'],
      ['Proposez pour chacun de ces risques une mesure proportionnée.', 'open', 7, 'Attendus : mesures réalistes, coordination avec l\'hôtel et les autorités, absence de mesure disproportionnée.'],
      ['Rédigez la synthèse de votre note de sûreté en dix lignes au plus.', 'open', 5, 'Attendus : niveau de risque global, mesures principales, décisions attendues du cabinet, style concis.'],
    ]],
  ],
  'securite-presidentielle-institutionnelle' => [
    'chapters' => [
      ['Organisation et gouvernance', 'Architecture de sécurité et coordination interservices.', ['Organisation de la sécurité institutionnelle', 'Gouvernance et coordination interservices']],
      ['Menaces, risques et continuité', 'De l\'analyse au plan de continuité.', ['Analyse des menaces', 'Gestion des risques', 'Continuité des activités institutionnelles', 'Atelier : registre des risques d\'une institution']],
    ],
    'lessons' => [
      'Organisation de la sécurité institutionnelle' => [
        'goals' => ['Décrire les niveaux stratégique, opérationnel et tactique.', 'Identifier les documents de référence d\'une institution.'],
        'more' => "<h3>Documents de référence</h3><table><thead><tr><th>Document</th><th>Objet</th><th>Validé par</th></tr></thead><tbody><tr><td>Politique de sécurité</td><td>Principes, responsabilités, niveaux d'exigence</td><td>Direction de l'institution</td></tr><tr><td>Procédures</td><td>Modes opératoires des services</td><td>Responsable de la sécurité</td></tr><tr><td>Plan de continuité</td><td>Fonctions essentielles et solutions de repli</td><td>Direction de l'institution</td></tr><tr><td>Registre des risques</td><td>Risques, mesures, propriétaires, échéances</td><td>Comité de sécurité</td></tr></tbody></table>",
        'keep' => ['Une chaîne de décision claire à chaque niveau.', 'Des documents écrits, validés et révisés.'],
        'check' => ['Qui valide la politique de sécurité d\'une institution ?'],
      ],
      'Gouvernance et coordination interservices' => [
        'goals' => ['Construire une matrice des responsabilités.', 'Animer un comité de sécurité.'],
        'more' => "<h3>Matrice des responsabilités</h3><p>Pour chaque activité, la matrice indique qui réalise, qui décide, qui est consulté et qui est informé. Elle évite les doublons comme les zones sans responsable.</p><table><thead><tr><th>Activité</th><th>Réalise</th><th>Décide</th><th>Consulté</th><th>Informé</th></tr></thead><tbody><tr><td>Contrôle d'accès du bâtiment</td><td>Sécurité interne</td><td>Responsable sécurité</td><td>Services généraux</td><td>Direction</td></tr><tr><td>Accueil d'une délégation</td><td>Protocole</td><td>Cabinet</td><td>Sécurité</td><td>Communication</td></tr></tbody></table>",
        'keep' => ['Une activité, un décideur.', 'Le comité de sécurité se réunit à échéance fixe, avec un compte rendu.'],
        'check' => ['Quel est l\'intérêt d\'une matrice des responsabilités ?'],
      ],
      'Analyse des menaces' => [
        'goals' => ['Distinguer menaces intentionnelles et non intentionnelles.', 'Argumenter un niveau de menace.'],
        'more' => "<h3>Exemples par catégorie</h3><table><thead><tr><th>Intentionnelles</th><th>Non intentionnelles</th></tr></thead><tbody><tr><td>Intrusion, vol, fraude, contestation violente, atteinte à l'image</td><td>Incendie, inondation, épidémie, panne électrique ou informatique, accident</td></tr></tbody></table>",
        'keep' => ['Un niveau de menace se justifie et se révise.'],
        'check' => ['Donnez deux menaces non intentionnelles pour un palais de congrès.'],
      ],
      'Gestion des risques' => [
        'goals' => ['Appliquer le cycle identification, évaluation, traitement, suivi.', 'Tenir un registre des risques.'],
        'more' => "<h3>Colonnes d'un registre des risques</h3><ul><li>Identifiant et description du risque.</li><li>Probabilité, gravité, niveau.</li><li>Mesures décidées et option de traitement.</li><li>Propriétaire du risque et échéance.</li><li>Niveau résiduel et date de revue.</li></ul>",
        'keep' => ['Chaque risque a un propriétaire.', 'L\'acceptation d\'un risque est une décision motivée et tracée.'],
        'check' => ['Qu\'est-ce que le risque résiduel ?'],
      ],
      'Continuité des activités institutionnelles' => [
        'goals' => ['Identifier les fonctions essentielles.', 'Concevoir et exercer un plan de continuité.'],
        'more' => "<h3>Étapes de construction</h3><ol><li>Lister les fonctions essentielles et leur délai maximal d'interruption.</li><li>Identifier les ressources critiques : personnes, locaux, systèmes, prestataires.</li><li>Définir les solutions de repli et les suppléances.</li><li>Rédiger les fiches réflexes et l'annuaire de crise.</li><li>Exercer, corriger, réviser chaque année.</li></ol>",
        'keep' => ['Un plan non exercé n\'est qu\'un document.'],
        'check' => ['Qu\'est-ce qu\'un délai maximal d\'interruption ?'],
      ],
    ],
    'new' => [
      ['Atelier : registre des risques d\'une institution', 'practical', 90, false, "<aside><h4>Consigne</h4><p>Pour une institution fictive dont la description est remise en séance (siège, effectifs, activités, événements annuels), établissez un registre de dix risques au moins.</p></aside><h3>Attendus</h3><ul><li>Toutes les colonnes du registre renseignées.</li><li>Au moins trois risques non intentionnels.</li><li>Un propriétaire et une échéance pour chaque mesure.</li><li>Une proposition de calendrier de revue.</li></ul>"],
    ],
    'assessment' => ['Projet : plan de continuité', 'practical', 'Rédigez les éléments demandés pour une institution de votre choix, réelle ou fictive, sans divulguer aucune information confidentielle.', 90, [
      ['Listez cinq fonctions essentielles de l\'institution et leur délai maximal d\'interruption.', 'practical', 6, 'Attendus : fonctions réellement essentielles, délais justifiés.'],
      ['Pour deux de ces fonctions, décrivez la solution de repli et la suppléance.', 'practical', 8, 'Attendus : solutions réalistes, ressources critiques identifiées, suppléants désignés par fonction.'],
      ['Proposez un exercice annuel : objectifs, participants, scénario résumé et critères d\'évaluation.', 'practical', 6, 'Attendus : objectifs mesurables, scénario plausible, retour d\'expérience prévu.'],
    ]],
  ],
  'intelligence-analyse-menaces' => [
    'chapters' => [
      ['Méthodes d\'analyse', 'Analyser honnêtement, à partir de sources licites.', ['Analyse des risques', 'Renseignement préventif', 'Veille informationnelle', 'Exercice : vérification d\'une information']],
      ['Contexte et crise', 'Lecture géopolitique et cellule de crise.', ['Analyse géopolitique', 'Gestion des crises', 'Étude de cas : cellule de crise lors d\'une inondation']],
    ],
    'lessons' => [
      'Analyse des risques' => [
        'goals' => ['Reconnaître les principaux biais cognitifs de l\'analyste.', 'Construire des scénarios contrastés.'],
        'more' => "<h3>Biais fréquents</h3><table><thead><tr><th>Biais</th><th>Effet</th><th>Parade</th></tr></thead><tbody><tr><td>Confirmation</td><td>Retenir ce qui conforte l'hypothèse initiale</td><td>Rechercher activement les éléments contraires</td></tr><tr><td>Ancrage</td><td>Rester attaché à la première estimation</td><td>Réévaluer à chaque nouvelle information</td></tr><tr><td>Disponibilité</td><td>Surestimer ce qui est récent ou médiatisé</td><td>S'appuyer sur des données sur la durée</td></tr></tbody></table>",
        'keep' => ['Une analyse honnête distingue les faits, les hypothèses et les incertitudes.'],
        'check' => ['Comment limiter le biais de confirmation ?'],
      ],
      'Renseignement préventif' => [
        'goals' => ['Décrire le cycle du renseignement.', 'Respecter le droit et la vie privée dans la collecte.'],
        'more' => "<h3>Limites légales</h3><p>Seules les informations publiques ou communiquées légitimement sont exploitées. Toute collecte portant sur des personnes respecte la réglementation sur les données personnelles. Aucune technique intrusive n'est enseignée ni tolérée.</p>",
        'keep' => ['Orientation, collecte, analyse, diffusion.', 'Sources ouvertes et licites uniquement.'],
        'check' => ['Citez les quatre étapes du cycle du renseignement.'],
      ],
      'Veille informationnelle' => [
        'goals' => ['Organiser un plan de veille.', 'Évaluer la fiabilité d\'une source et d\'une information.'],
        'more' => "<h3>Grille d'évaluation</h3><table><thead><tr><th>Fiabilité de la source</th><th>Crédibilité de l'information</th></tr></thead><tbody><tr><td>Source habituellement fiable, connue, identifiable</td><td>Confirmée par d'autres sources indépendantes</td></tr><tr><td>Source parfois fiable</td><td>Probable, cohérente avec les faits connus</td></tr><tr><td>Source inconnue ou anonyme</td><td>Non vérifiable ou contradictoire</td></tr></tbody></table>",
        'keep' => ['On note séparément la source et l\'information.', 'Aucune diffusion sans recoupement.'],
        'check' => ['Pourquoi évaluer séparément la source et l\'information ?'],
      ],
      'Analyse géopolitique' => [
        'goals' => ['Identifier acteurs, intérêts et rapports de force.'],
        'more' => "<h3>Questions d'analyse</h3><ol><li>Quels sont les acteurs et leurs intérêts ?</li><li>Quels rapports de force et quelles alliances ?</li><li>Quelles dynamiques régionales et quels calendriers ?</li><li>Quelles conséquences possibles pour l'institution ou l'événement ?</li></ol>",
        'keep' => ['Le contexte éclaire le risque, sans s\'y substituer.'],
        'check' => ['Quelles questions posez-vous pour analyser un contexte régional ?'],
      ],
      'Gestion des crises' => [
        'goals' => ['Décrire l\'organisation d\'une cellule de crise.', 'Tenir une main courante de crise.'],
        'more' => "<h3>Fonctions de la cellule</h3><table><thead><tr><th>Fonction</th><th>Rôle</th></tr></thead><tbody><tr><td>Direction</td><td>Décide et arbitre</td></tr><tr><td>Situation</td><td>Collecte et synthétise l'information</td></tr><tr><td>Anticipation</td><td>Envisage les évolutions possibles</td></tr><tr><td>Communication</td><td>Porte la parole officielle</td></tr><tr><td>Logistique</td><td>Fournit les moyens</td></tr><tr><td>Main courante</td><td>Consigne horodatée des faits et décisions</td></tr></tbody></table>",
        'keep' => ['Une cellule de crise décide, anticipe et rend compte.', 'La main courante est la mémoire de la crise.'],
        'check' => ['Pourquoi confier l\'anticipation à une fonction distincte ?'],
      ],
    ],
    'new' => [
      ['Exercice : vérification d\'une information', 'practical', 60, false, "<aside><h4>Consigne</h4><p>Un message largement partagé annonce la fermeture d'un axe routier le jour d'un événement officiel. Vérifiez cette information à partir de sources ouvertes et rédigez un avis de cinq lignes.</p></aside><h3>Attendus</h3><ul><li>Identification de l'origine du message.</li><li>Recherche de sources officielles et indépendantes.</li><li>Cotation de la source et de l'information.</li><li>Avis clair : confirmé, probable, non vérifié ou infirmé.</li></ul>"],
      ['Étude de cas : cellule de crise lors d\'une inondation', 'case_study', 75, false, "<aside><h4>Situation</h4><p>Des pluies exceptionnelles inondent le sous-sol d'un bâtiment institutionnel la veille d'une conférence internationale. L'alimentation électrique est partiellement coupée et des délégations sont déjà arrivées.</p></aside><h3>Questions</h3><ol><li>Composez la cellule de crise et attribuez les fonctions.</li><li>Quelles sont les trois premières décisions à prendre ?</li><li>Rédigez le premier message aux délégations.</li><li>Quels enseignements pour le plan de continuité ?</li></ol>"],
    ],
    'assessment' => ['Note d\'analyse', 'open', 'Répondez en analyste : distinguez clairement les faits, les hypothèses et les incertitudes.', 60, [
      ['Un événement officiel doit se tenir dans une capitale régionale où une grève des transports est annoncée. Rédigez une note d\'analyse de quinze lignes.', 'open', 10, 'Attendus : sources ouvertes citées, faits et hypothèses distingués, conséquences sur l\'événement, recommandations proportionnées.'],
      ['Présentez deux biais cognitifs qui pourraient fausser cette analyse et la parade correspondante.', 'open', 5, 'Attendus : biais correctement définis et appliqués au cas, parades concrètes.'],
      ['Expliquez comment vous cotez la fiabilité d\'une source et la crédibilité d\'une information.', 'open', 5, 'Attendus : évaluation séparée, critères explicites, recoupement.'],
    ]],
  ],
  'gestion-operations-securite' => [
    'chapters' => [
      ['Encadrer et planifier', 'Leadership et ordre d\'opération.', ['Gestion des équipes', 'Planification opérationnelle', 'Exercice : ordre d\'opération d\'une cérémonie']],
      ['Coordonner et rendre compte', 'Poste de commandement, incidents et retour d\'expérience.', ['Coordination des intervenants', 'Gestion des incidents', 'Reporting et retour d\'expérience', 'Étude de cas : retour d\'expérience d\'un forum international']],
    ],
    'lessons' => [
      'Gestion des équipes' => [
        'goals' => ['Adopter une posture d\'encadrant exemplaire.', 'Prévenir la fatigue et la démotivation.'],
        'more' => "<h3>Repères de management</h3><ul><li>Expliquer le sens de la mission avant les consignes.</li><li>Planifier les temps de repos et les relèves.</li><li>Reconnaître le travail accompli, en public comme en privé.</li><li>Traiter les erreurs en retour d'expérience, non en sanction immédiate, sauf faute grave.</li></ul>",
        'keep' => ['L\'exemplarité précède l\'autorité.', 'Une équipe reposée est une équipe vigilante.'],
        'check' => ['Citez trois signes de fatigue d\'une équipe et une mesure pour chacun.'],
      ],
      'Planification opérationnelle' => [
        'goals' => ['Rédiger un ordre d\'opération en six parties.'],
        'more' => "<h3>Les six parties</h3><table><thead><tr><th>Partie</th><th>Contenu</th></tr></thead><tbody><tr><td>Situation</td><td>Contexte, programme, partenaires</td></tr><tr><td>Mission</td><td>Qui, quoi, où, quand, pourquoi, en une phrase</td></tr><tr><td>Exécution</td><td>Idée de manœuvre et missions de chaque équipe</td></tr><tr><td>Soutien</td><td>Logistique, restauration, transport, matériel</td></tr><tr><td>Commandement</td><td>Chaîne de décision et suppléances</td></tr><tr><td>Transmissions</td><td>Moyens de liaison et indicatifs</td></tr></tbody></table>",
        'keep' => ['La mission tient en une phrase.'],
        'check' => ['Rédigez la phrase de mission pour la sécurité d\'une remise de prix.'],
      ],
      'Coordination des intervenants' => [
        'goals' => ['Organiser un poste de commandement commun.'],
        'more' => "<h3>Règles du poste de commandement</h3><ul><li>Un représentant décisionnaire par service présent.</li><li>Une main courante unique et horodatée.</li><li>Des points de situation à heures fixes.</li><li>Une seule parole vers l'extérieur.</li></ul>",
        'keep' => ['Un poste de commandement, une main courante, une parole.'],
        'check' => ['Pourquoi exiger un représentant décisionnaire de chaque service ?'],
      ],
      'Gestion des incidents' => [
        'goals' => ['Tenir une main courante.', 'Rédiger un rapport d\'incident factuel.'],
        'more' => "<h3>Le rapport d'incident</h3><p>Le rapport décrit les faits dans l'ordre chronologique, sans jugement : date, heure, lieu, personnes concernées, déroulement, mesures prises, personnes informées, suites à donner. Il est rédigé le plus tôt possible après l'incident. Les procédures opérationnelles associées sont enseignées en présentiel.</p>",
        'keep' => ['Des faits, une chronologie, aucune opinion.'],
        'check' => ['Quelles rubriques comporte un rapport d\'incident ?'],
      ],
      'Reporting et retour d\'expérience' => [
        'goals' => ['Conduire un retour d\'expérience sans recherche de faute.'],
        'more' => "<h3>Déroulement d'un retour d'expérience</h3><ol><li>Rappel des objectifs de la mission.</li><li>Ce qui s'est passé, selon chacun.</li><li>Écarts entre prévu et réalisé, et leurs causes.</li><li>Bonnes pratiques à conserver.</li><li>Actions d'amélioration, responsables et échéances.</li></ol>",
        'keep' => ['On cherche des causes, pas des coupables.', 'Chaque action d\'amélioration a un responsable.'],
        'check' => ['Pourquoi un retour d\'expérience exclut-il la recherche de faute ?'],
      ],
    ],
    'new' => [
      ['Exercice : ordre d\'opération d\'une cérémonie', 'practical', 120, false, "<aside><h4>Consigne</h4><p>Une cérémonie de remise de diplômes réunit huit cents invités, dont deux ministres, dans un centre de conférences. Rédigez l'ordre d'opération du dispositif de sécurité de l'organisateur, en coordination avec les autorités compétentes.</p></aside><h3>Attendus</h3><ul><li>Les six parties de l'ordre d'opération.</li><li>Une répartition des équipes cohérente avec le programme.</li><li>Les points de coordination avec le protocole et les secours.</li><li>Le schéma de remontée d'information.</li></ul><p>L'exercice se déroule sur table, en présentiel, sous la conduite d'un formateur habilité.</p>"],
      ['Étude de cas : retour d\'expérience d\'un forum international', 'case_study', 60, false, "<aside><h4>Situation</h4><p>Lors d'un forum de deux jours, l'accueil des délégations a pris quarante minutes de retard, faute de liste d'accréditation à jour. Aucun incident de sécurité n'a eu lieu, mais deux délégations se sont plaintes.</p></aside><h3>Questions</h3><ol><li>Préparez l'ordre du jour du retour d'expérience.</li><li>Identifiez les causes possibles du retard.</li><li>Proposez trois actions d'amélioration avec responsables et échéances.</li></ol>"],
    ],
    'assessment' => ['Dossier : planification d\'un événement officiel', 'practical', 'Présentez les éléments demandés de manière structurée. Le dossier est corrigé par le formateur.', 90, [
      ['Rédigez la partie « Mission » et la partie « Exécution » de l\'ordre d\'opération pour un dîner officiel de deux cents invités.', 'practical', 10, 'Attendus : mission en une phrase, idée de manœuvre claire, missions par équipe, coordination avec le protocole.'],
      ['Décrivez l\'organisation du poste de commandement commun.', 'practical', 5, 'Attendus : services représentés, main courante, points de situation, parole unique.'],
      ['Préparez le plan du retour d\'expérience qui suivra l\'événement.', 'practical', 5, 'Attendus : étapes, participants, absence de recherche de faute, actions avec responsables.'],
    ]],
  ],
];
