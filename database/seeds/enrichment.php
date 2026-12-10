<?php
// Enrichment of the sample programme (DEMO). Applied by bin/seed.php without overwriting anything
// the academy has already edited: empty fields only, lessons never modified since seeding, and new
// items added only when absent. Content stays doctrinal and general; operational techniques remain
// restricted to supervised in-person sessions.
//
// Lesson enrichment keys: goals (objectives box), more (HTML appended to the lesson), keep (key points),
// check (self-assessment questions).

$security = require __DIR__ . '/enrichment-security.php';
$protocol = require __DIR__ . '/enrichment-protocol.php';
$common = require __DIR__ . '/module-common.php';

return [
  'courses' => [
    'cycle-integre' => [
      'description' => "<p>Le cycle intégré réunit les deux départements de l'académie dans un parcours unique de quatre trimestres. Il s'adresse aux cadres appelés à concevoir, coordonner ou superviser à la fois la sécurité et le protocole d'une institution, d'un cabinet ou d'un grand événement officiel.</p><p>Le cycle alterne enseignements théoriques, études de cas, exercices sur table et ateliers pratiques encadrés. Il se conclut par un projet de synthèse : la préparation complète, sécurité et protocole, d'une visite officielle fictive.</p>",
      'objectives' => "Maîtriser les fondamentaux de la protection des personnalités et de la sécurité institutionnelle.\nAppliquer les règles du protocole présidentiel et diplomatique.\nAnalyser un contexte de risques à partir de sources ouvertes et licites.\nPlanifier et coordonner un événement officiel associant sécurité et protocole.\nRendre compte avec rigueur et conduire un retour d'expérience.",
      'target_audience' => "Cadres et agents de sécurité institutionnelle.\nCollaborateurs de cabinets, de services du protocole et de relations internationales.\nResponsables sûreté d'organisations publiques ou privées.\nProfessionnels en reconversion disposant d'une expérience d'encadrement.",
      'admission_requirements' => "Dossier complet : pièce d'identité, curriculum vitae, diplôme le plus élevé.\nNiveau baccalauréat ou expérience professionnelle équivalente.\nCasier judiciaire vierge exigé avant l'accès aux modules à contenu restreint.\nEntretien de motivation avec l'équipe pédagogique.",
      'prerequisites' => "Français courant à l'écrit et à l'oral.\nAisance avec les outils numériques de base.\nAptitude physique compatible avec les exercices pratiques encadrés.",
      'skills' => "Rédiger une note de sûreté et une note d'analyse.\nÉtablir un ordre de préséance et un plan de table.\nConcevoir le conducteur d'une cérémonie.\nPlanifier un dispositif de sécurité événementiel.\nAnimer une cellule de coordination ou de crise.\nConduire un retour d'expérience.",
      'programme' => "<h3>Trimestre 1</h3><p>Module 7 : Cadre juridique, déontologie et communication institutionnelle (tronc commun). Module 1 : Protection rapprochée des hautes personnalités. Module 3 : Protocole présidentiel.</p><h3>Trimestre 2</h3><p>Module 2 : Sécurité présidentielle et institutionnelle. Module 4 : Protocole diplomatique.</p><h3>Trimestre 3</h3><p>Module 5 : Intelligence et analyse des menaces.</p><h3>Trimestre 4</h3><p>Module 6 : Gestion des opérations de sécurité, puis projet de synthèse et soutenance.</p>",
      'total_hours' => 408,
      'tracks' => [
        ['Tronc commun', 'Fondamentaux partagés par les deux départements.', [
          ['CI-UE1', 'Cadre juridique, déontologie et communication', 40, 'Module 7 : droit applicable, éthique professionnelle et communication institutionnelle.'],
          ['CI-UE2', 'Méthodes d\'analyse et de planification', 60, 'Analyse des risques, veille en sources ouvertes, planification et retour d\'expérience.'],
        ]],
        ['Sécurité', 'Département Presidential Security.', [
          ['CI-UE3', 'Protection des personnalités', 72, 'Module 1.'],
          ['CI-UE4', 'Sécurité institutionnelle et opérations', 124, 'Modules 2 et 6.'],
        ]],
        ['Protocole', 'Département Diplomatic Protocol.', [
          ['CI-UE5', 'Protocole présidentiel et diplomatique', 112, 'Modules 3 et 4.'],
        ]],
      ],
    ],
    'presidential-security' => [
      'description' => "<p>Le cycle Presidential Security forme aux métiers de la protection des personnalités et de la sécurité des institutions. Il privilégie la méthode : évaluation des risques, planification, coordination et compte rendu, dans le strict respect du droit et de la déontologie.</p><p>Les techniques opérationnelles sont enseignées exclusivement en présentiel, dans un cadre pédagogique contrôlé, aux participants admis. La formation ne confère aucune habilitation étatique ni aucun droit d'intégrer un service officiel.</p>",
      'objectives' => "Situer l'action de protection dans son cadre juridique et déontologique.\nConduire une évaluation des risques et rédiger une note de sûreté.\nOrganiser la sécurité d'une institution et sa continuité d'activité.\nPlanifier, coordonner et évaluer une opération de sécurité.",
      'target_audience' => "Agents et cadres de la sécurité institutionnelle ou privée.\nOfficiers et sous-officiers en seconde carrière.\nResponsables sûreté d'entreprises et d'organisations internationales.",
      'admission_requirements' => "Dossier complet et entretien de motivation.\nExpérience professionnelle dans la sécurité, la défense, la police ou un domaine apparenté recommandée.\nCasier judiciaire vierge exigé.",
      'prerequisites' => "Français courant.\nAptitude physique compatible avec les exercices encadrés.",
      'skills' => "Note de sûreté et matrice des risques.\nPolitique de sécurité et plan de continuité.\nOrdre d'opération et coordination multi-intervenants.\nMain courante, rapport d'incident et retour d'expérience.",
      'programme' => "<h3>Trimestre 1</h3><p>Module 1 : Protection rapprochée des hautes personnalités.</p><h3>Trimestre 2</h3><p>Module 2 : Sécurité présidentielle et institutionnelle. Module 5 : Intelligence et analyse des menaces.</p><h3>Trimestre 3</h3><p>Module 6 : Gestion des opérations de sécurité, puis dossier de synthèse.</p>",
      'total_hours' => 256,
      'tracks' => [
        ['Fondamentaux', 'Cadre, méthode et protection.', [
          ['PS-UE1', 'Protection des personnalités', 72, 'Module 1.'],
          ['PS-UE2', 'Sécurité institutionnelle', 64, 'Module 2.'],
        ]],
        ['Approfondissement', 'Analyse et conduite des opérations.', [
          ['PS-UE3', 'Analyse des menaces et gestion de crise', 60, 'Module 5.'],
          ['PS-UE4', 'Conduite des opérations', 60, 'Module 6.'],
        ]],
      ],
    ],
    'diplomatic-protocol' => [
      'description' => "<p>Le cycle Diplomatic Protocol prépare aux fonctions de chargé de protocole, d'attaché de cabinet et d'organisateur d'événements officiels. Il couvre les cérémonies, la préséance, les visites d'État, les relations diplomatiques et consulaires et l'organisation des sommets.</p><p>Les ateliers pratiques, conducteurs, plans de table et simulation de sommet, représentent près de la moitié du volume horaire.</p>",
      'objectives' => "Concevoir et conduire une cérémonie officielle.\nÉtablir un ordre de préséance argumenté.\nPréparer une visite d'État et l'accueil d'une délégation.\nAppliquer les règles des relations diplomatiques et consulaires.\nOrganiser une conférence ou un sommet international.",
      'target_audience' => "Collaborateurs de cabinets ministériels, présidentiels ou parlementaires.\nAgents des services du protocole et des affaires étrangères.\nOrganisateurs d'événements institutionnels.\nAssistants de direction d'organisations internationales.",
      'admission_requirements' => "Dossier complet et entretien de motivation.\nNiveau baccalauréat ou expérience équivalente en administration, communication ou relations publiques.",
      'prerequisites' => "Français courant ; l'anglais est un atout.\nSens de l'organisation et de la discrétion.",
      'skills' => "Conducteur de cérémonie et plan de table.\nProgramme de visite et dossier de délégation.\nNote verbale et correspondance protocolaire.\nPlanification d'un sommet et gestion des accréditations.",
      'programme' => "<h3>Trimestre 1</h3><p>Module 3 : Protocole présidentiel.</p><h3>Trimestre 2</h3><p>Module 4 : Protocole diplomatique, puis simulation de sommet notée.</p>",
      'total_hours' => 112,
      'tracks' => [
        ['Protocole', 'Cérémonies, visites et relations internationales.', [
          ['DP-UE1', 'Protocole présidentiel', 56, 'Module 3.'],
          ['DP-UE2', 'Protocole diplomatique', 56, 'Module 4.'],
        ]],
      ],
    ],
  ],
  'modules' => $security + $protocol + [$common['slug'] => $common['enrichment']],
];
