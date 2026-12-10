<?php
declare(strict_types=1);

/** In-depth content for modules 5 and 6. Same format as depth-security-a.php. */
return [
'intelligence-analyse-menaces' => [
'depth' => [

'Analyse des risques' => <<<'H'
<h3>Approfondissement</h3>
<p>L'analyste sert le décideur. Son travail n'est pas de prédire l'avenir, mais de réduire l'incertitude et de la rendre explicite. Une bonne analyse dit ce que l'on sait, ce que l'on ignore, et ce qui changerait la conclusion.</p>
<h4>Les hypothèses concurrentes</h4>
<p>La méthode des hypothèses concurrentes, décrite par Richards Heuer pour l'analyse du renseignement, consiste à formuler plusieurs explications possibles d'une situation, puis à confronter chaque élément d'information à chacune. On retient l'hypothèse la moins contredite par les faits, et non celle qui paraît la plus confirmée. Cette méthode limite naturellement le biais de confirmation.</p>
<h4>Les scénarios</h4>
<p>Pour un événement à venir, l'analyste construit trois ou quatre scénarios contrastés : un scénario de référence, le plus probable ; un scénario dégradé ; un scénario de rupture, peu probable mais lourd de conséquences. Pour chacun, il décrit les signes qui permettraient de reconnaître qu'il est en train de se réaliser. Ces signes deviennent des points de veille.</p>
<h4>Les signaux faibles</h4>
<p>Un signal faible est une information isolée, ambiguë, qui peut annoncer un changement. Pris seul, il ne justifie aucune décision ; accumulé avec d'autres, il peut modifier l'analyse. Le carnet de signaux faibles, tenu et relu régulièrement, permet de les rapprocher.</p>
<h4>Exprimer l'incertitude</h4>
<table><thead><tr><th>Expression</th><th>Sens convenu</th></tr></thead><tbody><tr><td>Presque certain</td><td>Il faudrait un fait nouveau majeur pour changer la conclusion</td></tr><tr><td>Probable</td><td>Plus de chances que oui que non</td></tr><tr><td>Possible</td><td>Plausible, sans élément décisif</td></tr><tr><td>Peu probable</td><td>Les éléments disponibles vont plutôt contre</td></tr></tbody></table>
<p>Ces expressions doivent être définies à l'avance et partagées avec les lecteurs, sans quoi chacun les interprète à sa manière.</p>
<h4>Exemple commenté</h4>
<p>Une institution observe une hausse des tentatives d'accès frauduleux à sa messagerie. Hypothèses : campagne générale visant de nombreuses organisations, action ciblée liée à un événement prochain, erreur de configuration produisant de fausses alertes. Les éléments recueillis, notamment des messages identiques reçus par d'autres organismes, contredisent surtout l'hypothèse ciblée. La conclusion reste prudente et datée.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Présenter une hypothèse comme un fait.</li><li>Écrire une analyse qui ne peut jamais être démentie, faute de conclusion claire.</li><li>Oublier de dater l'analyse et d'indiquer les sources.</li></ul>
H,

'Analyse géopolitique' => <<<'H'
<h3>Approfondissement</h3>
<p>L'analyse géopolitique appliquée à la sécurité d'un événement ou d'un déplacement ne cherche pas à commenter l'actualité internationale. Elle identifie les éléments du contexte qui peuvent avoir une incidence concrète : tensions entre délégations, sujets sensibles, calendrier politique, sensibilités de l'opinion locale.</p>
<h4>Une grille de lecture</h4>
<table><thead><tr><th>Dimension</th><th>Questions utiles</th></tr></thead><tbody><tr><td>Politique</td><td>Échéances électorales, stabilité des institutions, relations entre les pays représentés</td></tr><tr><td>Économique</td><td>Conflits sociaux en cours, décisions économiques contestées</td></tr><tr><td>Sociale</td><td>Sujets mobilisateurs dans l'opinion, communautés concernées</td></tr><tr><td>Technologique</td><td>Exposition numérique de l'événement, désinformation possible</td></tr><tr><td>Environnementale</td><td>Saison, aléas climatiques, risques sanitaires</td></tr><tr><td>Juridique</td><td>Règles locales applicables aux rassemblements, à la presse, aux données</td></tr></tbody></table>
<p>Cette grille, parfois appelée PESTEL, sert d'aide-mémoire : toutes les dimensions ne sont pas pertinentes pour chaque cas.</p>
<h4>Acteurs et intérêts</h4>
<p>Pour chaque acteur identifié, État, organisation, groupe d'intérêt ou média, l'analyste se demande ce qu'il cherche à obtenir, de quels moyens il dispose et quel serait son intérêt à se manifester lors de l'événement étudié. Cette réflexion se fonde sur des faits publics et évite tout jugement de valeur.</p>
<h4>Exemple commenté</h4>
<p>Un forum économique réunit deux pays dont les relations sont tendues sur une question frontalière. L'analyse ne prédit pas d'incident ; elle conclut que l'ordre de placement, les photographies officielles et le communiqué final sont des sujets sensibles. Ces conclusions orientent le travail du protocole et de la communication autant que celui de la sécurité.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Produire une fiche encyclopédique sans lien avec l'événement.</li><li>Projeter ses propres opinions sur les acteurs.</li><li>Négliger le contexte local au profit des grandes tendances internationales.</li></ul>
H,

'Renseignement préventif' => <<<'H'
<h3>Approfondissement</h3>
<p>Dans une organisation privée ou une institution, le renseignement préventif est une activité d'information au service de la décision. Il ne comporte aucune prérogative d'enquête : il exploite ce qui est public ou communiqué légitimement, et s'interdit toute collecte intrusive.</p>
<h4>Les quatre étapes du cycle</h4>
<table><thead><tr><th>Étape</th><th>Contenu</th><th>Question clé</th></tr></thead><tbody><tr><td>Orientation</td><td>Le décideur formule ses besoins</td><td>Que faut-il savoir, pour quand, pour quelle décision ?</td></tr><tr><td>Collecte</td><td>Recherche dans les sources licites</td><td>Où trouver l'information de façon légale ?</td></tr><tr><td>Analyse</td><td>Tri, recoupement, évaluation, synthèse</td><td>Que signifie l'information pour notre décision ?</td></tr><tr><td>Diffusion</td><td>Transmission au bon destinataire, au bon moment</td><td>Qui doit savoir, sous quelle forme ?</td></tr></tbody></table>
<p>Le cycle se reboucle : la diffusion suscite de nouvelles questions, qui orientent une nouvelle collecte.</p>
<h4>Le plan de renseignement</h4>
<p>Le plan de renseignement traduit les besoins du décideur en questions précises, associées à des sources et à des échéances. Il évite la collecte indiscriminée, coûteuse et juridiquement risquée. Une information qui ne répond à aucune question du plan n'a généralement pas à être conservée.</p>
<h4>Les limites</h4>
<ul><li>Les réglementations sur les données personnelles s'appliquent à toute information concernant une personne identifiable.</li><li>L'accès à des comptes privés, l'usurpation d'identité et la surveillance de personnes sont exclus.</li><li>Les informations relevant des services de l'État sont obtenues par les canaux officiels, quand ces services le jugent utile.</li></ul>
<h4>Exemple commenté</h4>
<p>Avant un congrès, la direction demande : « Des mouvements de contestation sont-ils annoncés autour du site ? » Le plan prévoit la consultation des déclarations publiques de manifestation, de la presse locale et des publications publiques des organisations concernées. Il exclut toute recherche sur des personnes nommément désignées.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Collecter « tout ce qui est disponible » sans question précise.</li><li>Conserver indéfiniment des informations nominatives.</li><li>Diffuser une analyse trop tard pour éclairer la décision.</li></ul>
H,

'Gestion des crises' => <<<'H'
<h3>Approfondissement</h3>
<p>Une crise n'est pas un incident plus grave. C'est une situation qui dépasse les procédures habituelles, met en jeu la réputation ou la continuité de l'institution et impose des décisions rapides dans l'incertitude. La cellule de crise existe pour décider mieux, pas pour agir à la place des équipes de terrain.</p>
<h4>Les phases d'une crise</h4>
<ol><li>Alerte et mobilisation : qui déclenche la cellule, qui convoque, où se réunit-on ?</li><li>Évaluation : que sait-on, que ne sait-on pas, qu'est-ce qui peut s'aggraver ?</li><li>Décision et action : objectifs prioritaires, décisions, moyens, communication.</li><li>Suivi : points de situation à heures fixes, ajustements.</li><li>Sortie de crise : retour au fonctionnement normal, décision formelle de fin.</li><li>Retour d'expérience.</li></ol>
<h4>Le point de situation</h4>
<p>Le point de situation suit toujours le même plan : faits nouveaux depuis le dernier point, situation actuelle, décisions en attente, communication, prochaine échéance. Il dure le moins longtemps possible et se conclut par la liste des actions décidées avec leurs responsables.</p>
<h4>La main courante</h4>
<p>Chaque entrée de la main courante comporte l'heure, la source, le fait ou la décision et la personne qui l'a enregistrée. Elle se tient en continu, de préférence par une personne dont c'est la seule tâche. Elle permet de reconstituer la chronologie, d'informer les relèves et de rendre compte ensuite.</p>
<h4>Communiquer en crise</h4>
<p>La communication est une fonction de la cellule, pas un service extérieur. Les premières informations sont souvent partielles : il vaut mieux dire ce que l'on sait, ce que l'on fait et quand on donnera de nouvelles informations, que de se taire ou d'affirmer ce qui n'est pas vérifié.</p>
<h4>Exemple commenté</h4>
<p>Une panne générale d'électricité survient pendant une conférence internationale. La cellule fixe trois objectifs : sécurité physique des participants, information des délégations, décision sur la poursuite des travaux. La décision de reporter la séance de l'après-midi est prise en quarante minutes, après vérification auprès du fournisseur, et communiquée simultanément aux chefs de délégation et à la presse.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Réunir trop de monde en cellule de crise.</li><li>Laisser le décideur accaparé par la collecte d'informations.</li><li>Oublier de déclarer formellement la fin de la crise.</li></ul>
H,

'Veille informationnelle' => <<<'H'
<h3>Approfondissement</h3>
<p>La veille est une activité régulière et organisée, distincte de la recherche ponctuelle. Elle repose sur un plan qui définit les thèmes suivis, les sources, la fréquence et les destinataires des synthèses.</p>
<h4>Le plan de veille</h4>
<table><thead><tr><th>Élément</th><th>Exemple</th></tr></thead><tbody><tr><td>Thème</td><td>Mobilisations sociales autour des sites de l'institution</td></tr><tr><td>Sources</td><td>Presse locale, communiqués des organisations, publications officielles</td></tr><tr><td>Fréquence</td><td>Quotidienne la semaine précédant un événement, hebdomadaire sinon</td></tr><tr><td>Livrable</td><td>Synthèse d'une page, diffusée au responsable de la sécurité</td></tr></tbody></table>
<h4>La cotation des sources et des informations</h4>
<p>De nombreuses organisations utilisent une cotation en deux parties. La source est notée de A, complètement fiable, à E, non fiable, la lettre F signifiant que la fiabilité ne peut être évaluée. L'information est notée de 1, confirmée par d'autres sources, à 5, improbable, le chiffre 6 signifiant que sa véracité ne peut être évaluée. Une information cotée B2 provient d'une source habituellement fiable et paraît probablement vraie. La grille simplifiée de ce chapitre suit la même logique.</p>
<h4>Vérifier une information en ligne</h4>
<ol><li>Remonter à l'origine : qui a publié en premier, et quand ?</li><li>Vérifier l'auteur : compte ancien, identifiable, spécialiste du sujet ?</li><li>Rechercher des confirmations indépendantes, en particulier officielles.</li><li>Vérifier les images : ont-elles déjà circulé dans un autre contexte ?</li><li>Conclure avec prudence et dater la vérification.</li></ol>
<h4>Exemple commenté</h4>
<p>Une photographie montrant une foule devant un bâtiment officiel circule avec la mention « ce matin ». Une recherche d'image inversée montre qu'elle a été publiée deux ans plus tôt lors d'un autre événement. L'information est cotée non fiable, et la synthèse le signale pour prévenir une réaction disproportionnée.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Confondre popularité d'un message et fiabilité.</li><li>Rediffuser une information avant de l'avoir vérifiée, même en interne.</li><li>Accumuler des sources sans jamais les évaluer.</li></ul>
H,

],
'practice' => [

"Étude de cas : cellule de crise lors d'une inondation" => <<<'H'
<aside><h4>Objectifs de l'étude de cas</h4><ul><li>Constituer et faire fonctionner une cellule de crise.</li><li>Hiérarchiser les décisions dans l'incertitude.</li><li>Rédiger une communication de crise claire et datée.</li></ul></aside>
<h3>Situation</h3>
<p>Mardi, 22 heures. Des pluies exceptionnelles inondent le sous-sol du Centre international de conférences, qui doit accueillir à partir du lendemain 9 heures une conférence ministérielle de deux jours réunissant quatorze délégations. Le sous-sol abrite les locaux techniques, une partie du réseau électrique et les cuisines. L'alimentation électrique des étages est partiellement coupée. Huit délégations sont déjà arrivées et logent dans deux hôtels voisins. Les services de secours sont intervenus ; ils annoncent que le pompage prendra plusieurs heures. La météo prévoit une accalmie dans la nuit.</p>
<h3>Évolutions du scénario</h3>
<table><thead><tr><th>Heure</th><th>Information nouvelle</th></tr></thead><tbody><tr><td>23 h 00</td><td>Un média local publie une photographie du hall inondé et annonce l'annulation de la conférence</td></tr><tr><td>00 h 30</td><td>Le gestionnaire du site estime le rétablissement électrique possible vers 7 heures, sans garantie</td></tr><tr><td>02 h 00</td><td>Une salle de 300 places est disponible dans un hôtel voisin à partir de 10 heures</td></tr></tbody></table>
<h3>Travail demandé</h3>
<ol><li>Composez la cellule de crise : fonctions, titulaires, lieu de réunion.</li><li>Formulez les trois premières décisions à prendre à 22 h 30, avec leur justification.</li><li>Rédigez le message envoyé aux chefs de délégation à 23 h 30, avant toute déclaration publique.</li><li>À 2 heures, présentez au décideur deux options pour la conférence, avec leurs conditions.</li><li>Tenez la main courante de la nuit.</li><li>Identifiez trois enseignements pour le plan de continuité du centre.</li></ol>
<h3>Livrable attendu</h3>
<p>Un dossier comprenant l'organisation de la cellule, la main courante, le message aux délégations, la note d'options de 2 heures et les enseignements pour le plan de continuité.</p>
<h3>Grille d'évaluation</h3>
<table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Organisation de la cellule et répartition des fonctions</td><td>4</td></tr><tr><td>Pertinence et ordre des premières décisions</td><td>5</td></tr><tr><td>Qualité du message aux délégations</td><td>4</td></tr><tr><td>Équilibre de la note d'options</td><td>4</td></tr><tr><td>Main courante et enseignements</td><td>3</td></tr></tbody></table>
<aside><h4>Points de vigilance</h4><ul><li>Les délégations doivent être informées avant la presse.</li><li>La rumeur d'annulation appelle une réponse factuelle rapide, pas une décision précipitée.</li><li>La sécurité des personnes passe avant la tenue de la conférence.</li></ul></aside>
H,

"Exercice : vérification d'une information" => <<<'H'
<aside><h4>Objectifs de l'exercice</h4><ul><li>Appliquer une méthode de vérification à une information circulant en ligne.</li><li>Coter séparément la source et l'information.</li><li>Rendre un avis bref et utile à la décision.</li></ul></aside>
<h3>Mise en situation</h3>
<p>La veille d'une cérémonie officielle en centre-ville, un message largement partagé sur les réseaux sociaux annonce : « Demain, l'avenue principale sera fermée de 6 heures à 18 heures pour la venue du Président. Évitez le centre ! » Le message est accompagné d'une capture d'écran présentée comme un arrêté municipal. Le service de communication vous demande s'il faut relayer, démentir ou ignorer.</p>
<h3>Consignes</h3>
<ol><li>Identifiez l'origine du message : premier compte à l'avoir publié, date, heure.</li><li>Examinez la capture d'écran : forme, signature, numéro, cohérence avec les arrêtés habituels.</li><li>Recherchez les sources officielles : site de la mairie, communiqués des autorités, organisateurs.</li><li>Cotez la source et l'information selon la grille du chapitre sur la veille.</li><li>Rédigez votre avis en cinq lignes.</li></ol>
<h3>Livrable attendu</h3>
<p>Un avis de cinq lignes se concluant par l'une des mentions suivantes : confirmé, probable, non vérifié ou infirmé, accompagné d'une recommandation au service de communication et de l'heure de la vérification.</p>
<h3>Grille d'évaluation</h3>
<table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Recherche de l'origine du message</td><td>4</td></tr><tr><td>Recours aux sources officielles et indépendantes</td><td>5</td></tr><tr><td>Justesse de la cotation</td><td>4</td></tr><tr><td>Clarté de l'avis et de la recommandation</td><td>5</td></tr><tr><td>Respect du format</td><td>2</td></tr></tbody></table>
<aside><h4>Points de vigilance</h4><ul><li>L'institution ne relaie jamais une mesure qui relève d'une autre autorité sans confirmation de celle-ci.</li><li>Un démenti public n'est utile que si l'information est infirmée avec certitude.</li><li>Seules des sources ouvertes et licites sont consultées.</li></ul></aside>
H,

],
],

'gestion-operations-securite' => [
'depth' => [

'Gestion des équipes' => <<<'H'
<h3>Approfondissement</h3>
<p>Les métiers de la sécurité alternent de longues périodes de vigilance et de brefs moments de forte tension. Cette alternance use l'attention. L'encadrant a pour première responsabilité de maintenir une équipe capable de remarquer l'anomalie et de réagir correctement au bon moment.</p>
<h4>Donner du sens</h4>
<p>Une consigne comprise est mieux appliquée qu'une consigne imposée. Avant chaque mission, l'encadrant explique l'objectif, le contexte et ce qui est attendu de chacun. Il précise aussi ce qui relève de l'initiative individuelle et ce qui exige une validation.</p>
<h4>Prévenir la fatigue</h4>
<table><thead><tr><th>Signe</th><th>Mesure</th></tr></thead><tbody><tr><td>Baisse d'attention, erreurs de transmission</td><td>Rotation des postes, pauses planifiées</td></tr><tr><td>Irritabilité avec le public ou entre collègues</td><td>Point d'équipe, rappel du sens de la mission</td></tr><tr><td>Retards, absences</td><td>Entretien individuel, revue de la planification</td></tr><tr><td>Plaintes physiques, chaleur, faim</td><td>Hydratation, repas, abris prévus dans la logistique</td></tr></tbody></table>
<h4>Le retour d'expérience au quotidien</h4>
<p>Une erreur signalée spontanément est une information précieuse. Si chaque erreur entraîne une sanction, les erreurs cessent d'être signalées, sans cesser d'exister. L'encadrant distingue l'erreur de bonne foi, traitée en retour d'expérience, de la faute délibérée ou du manquement grave, qui relève de la procédure disciplinaire.</p>
<h4>Exemple commenté</h4>
<p>À la fin d'une journée de seize heures, un agent oublie de transmettre un changement d'horaire. Le débriefing ne cherche pas un coupable : il constate que la journée dépassait la durée prévue, sans relève. La planification du lendemain intègre une relève à mi-journée.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Considérer l'endurance comme une qualité professionnelle sans limite.</li><li>Réserver les remerciements aux missions difficiles.</li><li>Confondre fermeté et absence d'écoute.</li></ul>
H,

'Coordination des intervenants' => <<<'H'
<h3>Approfondissement</h3>
<p>Lors d'un événement officiel, chaque service a ses propres priorités : les forces publiques l'ordre public, les secours la sécurité des personnes, le protocole le respect du cérémonial, l'organisateur le bon déroulement, les prestataires l'exécution de leur contrat. Le poste de commandement commun permet de concilier ces priorités en temps réel.</p>
<h4>Préparer la coordination</h4>
<ul><li>Une réunion de coordination quelques jours avant l'événement, avec tous les services.</li><li>Un annuaire commun : fonction, nom, téléphone, suppléant.</li><li>Un plan commun du site, avec une nomenclature partagée des lieux.</li><li>Des règles de remontée d'information convenues à l'avance.</li></ul>
<h4>Le point de situation commun</h4>
<p>À heures fixes, chaque représentant présente en une minute sa situation : effectifs, incidents, besoins. Le responsable du poste de commandement fait la synthèse et confirme les décisions. Les services de l'État conservent leur propre chaîne de commandement : la coordination n'est pas une subordination.</p>
<h4>Une parole vers l'extérieur</h4>
<p>Les journalistes et le public s'adressent souvent au premier agent rencontré. Chaque intervenant doit savoir orienter vers le porte-parole désigné, sans commentaire personnel. Une information contradictoire diffusée par deux services crée plus de difficultés que l'incident lui-même.</p>
<h4>Exemple commenté</h4>
<p>Lors d'une cérémonie en plein air, le prestataire technique annonce un retard d'installation de la sonorisation. Signalé au point de situation, ce retard est rapproché de l'horaire d'arrivée des autorités : le protocole décale l'accueil de dix minutes, les forces publiques sont informées, le discours n'est pas modifié. Sans poste de commandement commun, chacun aurait découvert le problème au moment du discours.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Envoyer au poste de commandement un représentant sans pouvoir de décision.</li><li>Utiliser des noms de lieux différents selon les services.</li><li>Tenir plusieurs mains courantes contradictoires.</li></ul>
H,

'Planification opérationnelle' => <<<'H'
<h3>Approfondissement</h3>
<p>Planifier, c'est passer d'une intention à une organisation compréhensible par tous. Le plan en six parties présenté dans ce chapitre est inspiré des ordres d'opération utilisés dans de nombreuses organisations. Sa force tient à sa régularité : chaque lecteur sait où trouver l'information qu'il cherche.</p>
<h4>La démarche de planification</h4>
<ol><li>Analyser la mission : ce qui est demandé, par qui, avec quelles contraintes.</li><li>Recueillir les informations : programme, lieux, partenaires, risques évalués.</li><li>Concevoir deux ou trois options de dispositif.</li><li>Comparer les options selon des critères annoncés : efficacité, coût, discrétion, simplicité.</li><li>Faire valider l'option retenue.</li><li>Rédiger l'ordre et le diffuser à temps pour qu'il soit lu et compris.</li></ol>
<h4>La phrase de mission</h4>
<p>La phrase de mission répond à cinq questions : qui, quoi, où, quand, et surtout pourquoi. Le « pourquoi » permet à chacun de prendre la bonne initiative si la situation évolue. Exemple : « L'équipe de sécurité de l'organisateur assure, le 12 juin de 17 heures à 23 heures, la sécurité des invités de la remise de prix au centre de conférences, afin que la cérémonie se déroule sans incident et dans les délais prévus. »</p>
<h4>Les hypothèses et le plan de repli</h4>
<p>Tout plan repose sur des hypothèses : horaires respectés, météo favorable, effectifs présents. L'ordre d'opération les énonce et prévoit, pour les plus fragiles, une solution de repli. Un plan sans alternative casse à la première surprise.</p>
<h4>Exemple commenté</h4>
<p>Pour un dîner officiel, l'hypothèse « les invités arrivent sur trente minutes » se révèle fausse : la moitié arrive dans les dix premières minutes. Le plan prévoyait un second point d'accueil, ouvert en cinq minutes. Le contrôle des invitations reste fluide.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Diffuser l'ordre la veille au soir, sans temps de lecture.</li><li>Écrire une phrase de mission sans « pourquoi ».</li><li>Oublier le soutien : repas, transport, matériel, relèves.</li></ul>
H,

'Gestion des incidents' => <<<'H'
<h3>Approfondissement</h3>
<p>Un incident est un événement qui perturbe le déroulement prévu sans nécessairement relever de la crise : un invité sans invitation, un objet oublié, une altercation, un malaise, une panne. Leur traitement rigoureux, même lorsqu'ils semblent mineurs, évite qu'ils ne s'aggravent et nourrit l'amélioration du dispositif. Ce chapitre traite de la traçabilité ; les procédures de terrain sont enseignées en présentiel.</p>
<h4>Le cycle de traitement</h4>
<ol><li>Détection et signalement au responsable désigné.</li><li>Qualification : nature, gravité, personnes concernées.</li><li>Mesures immédiates, dans le cadre des consignes et du droit.</li><li>Information des personnes qui doivent savoir, y compris les autorités compétentes si nécessaire.</li><li>Consignation dans la main courante.</li><li>Rapport d'incident et suites à donner.</li></ol>
<h4>Écrire un rapport factuel</h4>
<table><thead><tr><th>À éviter</th><th>Formulation factuelle</th></tr></thead><tbody><tr><td>« Un individu suspect rôdait. »</td><td>« À 14 h 10, une personne est restée vingt minutes devant l'entrée de service sans y entrer. »</td></tr><tr><td>« L'invité était agressif. »</td><td>« L'invité a élevé la voix et refusé de présenter son invitation à deux reprises. »</td></tr><tr><td>« Tout a été géré. »</td><td>« Le responsable de l'accueil a été prévenu à 14 h 12 ; l'invité a été accompagné au bureau des accréditations. »</td></tr></tbody></table>
<h4>Conservation et confidentialité</h4>
<p>Les rapports d'incident contiennent souvent des données personnelles. Ils sont conservés selon les règles de l'institution, accessibles aux seules personnes habilitées, et détruits à l'issue de la durée de conservation prévue.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Rédiger le rapport plusieurs jours après les faits.</li><li>Mêler faits, interprétations et opinions.</li><li>Ne pas indiquer les suites données ni les personnes informées.</li></ul>
H,

"Reporting et retour d'expérience" => <<<'H'
<h3>Approfondissement</h3>
<p>Le rapport de fin de mission et le retour d'expérience ont des objets différents. Le rapport rend compte : il décrit ce qui s'est passé, pour le mandant et pour les archives. Le retour d'expérience fait progresser : il cherche ce que l'équipe et l'institution peuvent améliorer.</p>
<h4>Le rapport de fin de mission</h4>
<ul><li>Rappel de la mission et des moyens engagés.</li><li>Déroulement résumé, avec les horaires clés.</li><li>Incidents et leur traitement, renvoyant aux rapports détaillés.</li><li>Écarts significatifs avec le plan.</li><li>Recommandations.</li></ul>
<h4>Conduire la réunion de retour d'expérience</h4>
<p>L'animateur rappelle la règle : on ne cherche pas de coupable. Chaque participant s'exprime sur ce qu'il a vu et vécu. Les écarts sont analysés en remontant aux causes, par exemple en se demandant plusieurs fois « pourquoi ? » jusqu'à atteindre une cause sur laquelle l'organisation peut agir. La réunion se conclut par des actions concrètes.</p>
<h4>Le suivi des actions</h4>
<table><thead><tr><th>Action</th><th>Responsable</th><th>Échéance</th><th>État</th></tr></thead><tbody><tr><td>Mettre à jour la liste d'accréditation la veille à 18 h</td><td>Bureau des accréditations</td><td>Prochain événement</td><td>À faire</td></tr><tr><td>Ajouter un second point d'accueil</td><td>Responsable de la sécurité</td><td>Prochain événement</td><td>Réalisé</td></tr></tbody></table>
<p>Le tableau de suivi est relu au début de la préparation de l'événement suivant. Une action jamais réalisée doit être soit relancée, soit abandonnée par une décision explicite.</p>
<h4>Exemple commenté</h4>
<p>Pourquoi l'accueil a-t-il pris du retard ? Parce que la liste n'était pas à jour. Pourquoi ? Parce que les dernières confirmations sont arrivées par courrier électronique au secrétariat, qui ne savait pas qu'il devait les transmettre. Pourquoi ? Parce que personne n'avait défini ce circuit. L'action porte sur le circuit, pas sur la personne du secrétariat.</p>
<h4>Erreurs fréquentes</h4>
<ul><li>Organiser le retour d'expérience seulement après un échec.</li><li>Produire une liste d'actions sans responsable ni échéance.</li><li>Ne jamais relire les retours d'expérience précédents.</li></ul>
H,

],
'practice' => [

"Exercice : ordre d'opération d'une cérémonie" => <<<'H'
<aside><h4>Objectifs de l'exercice</h4><ul><li>Rédiger un ordre d'opération complet en six parties.</li><li>Articuler le dispositif de l'organisateur avec les autorités, le protocole et les secours.</li><li>Organiser la remontée d'information.</li></ul></aside>
<h3>Mise en situation</h3>
<p>L'université régionale organise sa cérémonie annuelle de remise de diplômes, un samedi de 15 heures à 18 heures, dans un centre de conférences de 1 000 places. Huit cents invités sont attendus, dont deux ministres, le président du conseil régional et trois ambassadeurs. La cérémonie est suivie d'un cocktail dans le hall. Le centre dispose d'un parking de 200 places, de trois entrées publiques et d'une entrée de service. Les autorités compétentes assurent la sécurité des ministres et l'ordre public aux abords ; vous êtes responsable du dispositif de l'organisateur à l'intérieur du site.</p>
<h3>Programme</h3>
<table><thead><tr><th>Heure</th><th>Séquence</th></tr></thead><tbody><tr><td>13 h 30</td><td>Ouverture des portes, accueil des diplômés</td></tr><tr><td>14 h 30</td><td>Accueil des invités et des autorités</td></tr><tr><td>15 h 00</td><td>Cérémonie : discours, remise des diplômes</td></tr><tr><td>17 h 00</td><td>Cocktail</td></tr><tr><td>18 h 30</td><td>Fermeture du site</td></tr></tbody></table>
<h3>Consignes</h3>
<ol><li>Rédigez l'ordre d'opération en six parties : situation, mission, exécution, soutien, commandement, transmissions.</li><li>Répartissez vos équipes, vingt agents au total, en cohérence avec le programme.</li><li>Précisez les points de coordination avec les autorités, le protocole de l'université et les secours.</li><li>Représentez le schéma de remontée d'information.</li><li>Identifiez deux hypothèses fragiles et la solution de repli correspondante.</li></ol>
<h3>Livrable attendu</h3>
<p>Un ordre d'opération de trois à quatre pages, un tableau de répartition des équipes par séquence et un schéma de remontée d'information. L'exercice se déroule sur table, en présentiel, sous la conduite d'un formateur habilité.</p>
<h3>Grille d'évaluation</h3>
<table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Complétude et clarté des six parties</td><td>5</td></tr><tr><td>Phrase de mission et cohérence de l'exécution</td><td>4</td></tr><tr><td>Répartition réaliste des équipes</td><td>4</td></tr><tr><td>Coordination avec les partenaires</td><td>4</td></tr><tr><td>Hypothèses et solutions de repli</td><td>3</td></tr></tbody></table>
<aside><h4>Points de vigilance</h4><ul><li>La sécurité des ministres relève des autorités : votre dispositif s'y articule sans s'y substituer.</li><li>Le cocktail modifie la répartition des personnes : il doit être planifié comme une séquence à part entière.</li><li>Prévoyez les relèves et les repas des agents.</li></ul></aside>
H,

"Étude de cas : retour d'expérience d'un forum international" => <<<'H'
<aside><h4>Objectifs de l'étude de cas</h4><ul><li>Préparer et animer un retour d'expérience sans recherche de faute.</li><li>Remonter des effets aux causes.</li><li>Formuler des actions d'amélioration suivies.</li></ul></aside>
<h3>Situation</h3>
<p>Un forum international de deux jours a réuni vingt délégations et quatre cents participants. Aucun incident de sécurité n'a eu lieu. Pourtant, le premier matin, l'accueil des délégations a pris quarante minutes de retard : la liste d'accréditation imprimée ne comportait pas les modifications des quarante-huit dernières heures. Deux chefs de délégation ont attendu debout dans le hall, et l'un d'eux s'en est plaint par écrit à l'organisateur. Le second jour, tout s'est déroulé normalement.</p>
<h3>Éléments recueillis</h3>
<ul><li>Les délégations envoyaient leurs modifications par courrier électronique à trois adresses différentes.</li><li>La liste a été imprimée la veille à 14 heures, avant la fin des confirmations.</li><li>Le bureau d'accréditation disposait d'un seul poste informatique.</li><li>Le protocole n'avait pas été prévenu du retard avant l'arrivée des chefs de délégation.</li></ul>
<h3>Travail demandé</h3>
<ol><li>Préparez l'ordre du jour de la réunion de retour d'expérience et la liste des participants.</li><li>Rédigez les règles annoncées en ouverture de réunion.</li><li>Identifiez les causes du retard en remontant au moins trois niveaux de « pourquoi ».</li><li>Proposez au moins trois actions d'amélioration avec responsable et échéance.</li><li>Rédigez la réponse de l'organisateur au chef de délégation qui s'est plaint.</li></ol>
<h3>Livrable attendu</h3>
<p>Un dossier comprenant l'ordre du jour, l'analyse des causes, le tableau des actions et le projet de réponse au chef de délégation.</p>
<h3>Grille d'évaluation</h3>
<table><thead><tr><th>Critère</th><th>Points</th></tr></thead><tbody><tr><td>Préparation de la réunion et règles annoncées</td><td>4</td></tr><tr><td>Profondeur de l'analyse des causes</td><td>6</td></tr><tr><td>Pertinence des actions, responsables et échéances</td><td>6</td></tr><tr><td>Qualité et ton de la réponse écrite</td><td>4</td></tr></tbody></table>
<aside><h4>Points de vigilance</h4><ul><li>L'absence d'incident de sécurité ne dispense pas d'un retour d'expérience.</li><li>Les causes sont organisationnelles : circuits, horaires, moyens.</li><li>La réponse au chef de délégation reconnaît le désagrément sans accuser quiconque.</li></ul></aside>
H,

],
],
];
