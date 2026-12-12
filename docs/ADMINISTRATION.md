# Guide d'administration de la PSDA

Ce guide s'adresse à la direction et aux équipes de l'académie. Toutes les opérations décrites se font depuis
l'administration (`/admin`), sans intervention technique. Chaque personne ne voit que les rubriques autorisées
par son rôle.

## Sommaire

1. [Rôles et droits](#1-rôles-et-droits)
2. [Circuit de validation des contenus](#2-circuit-de-validation-des-contenus)
3. [Formations, parcours et unités d'enseignement](#3-formations-parcours-et-unités-denseignement)
4. [Modules, chapitres et leçons](#4-modules-chapitres-et-leçons)
5. [Évaluations, corrections et résultats](#5-évaluations-corrections-et-résultats)
6. [Calendrier des séances](#6-calendrier-des-séances)
7. [Formateurs](#7-formateurs)
8. [Personnel administratif](#8-personnel-administratif)
9. [Pilotage académique](#9-pilotage-académique)
10. [Données de démonstration](#10-données-de-démonstration)
11. [Notifications automatiques](#11-notifications-automatiques)
12. [Règles à respecter](#12-règles-à-respecter)

## 1. Rôles et droits

| Rôle | Périmètre |
|---|---|
| Super administrateur | Tout, y compris les rôles, les permissions et les données de démonstration |
| Directeur général | Supervision de l'académie, validation et publication des contenus, personnel |
| Directeur académique | Formations, formateurs, validation des contenus, résultats, certifications |
| Administrateur | Administration générale, sauf rôles et données de démonstration |
| Administrateur pédagogique | Admissions, préparation des programmes, calendrier, certifications |
| Responsable des ressources humaines | Formateurs et personnel administratif |
| Responsable financier | Abonnements, transactions, factures, remboursements, rapports financiers |
| Formateur | Ses propres modules, ses étudiants, la correction de ses évaluations |
| Secrétaire administratif | Admissions, dossiers des étudiants, planning des séances |
| Étudiant | Espace participant uniquement |

Les droits de chaque rôle se règlent dans **Comptes et rôles**, case par case. Un formateur ne peut intervenir
que sur les modules dont il est référent ou associé : il ne voit pas les autres.

## 2. Circuit de validation des contenus

Formations, modules, chapitres, leçons et évaluations suivent le même circuit :

| Étape | Qui agit | Effet |
|---|---|---|
| Brouillon | Rédacteur | Contenu en cours d'écriture, invisible des étudiants |
| En préparation | Rédacteur | Rédaction avancée, toujours invisible |
| En attente de validation | Rédacteur, en soumettant | Le contenu est verrouillé ; les validateurs sont prévenus |
| Validé | Validateur (droit « Examiner, valider ou refuser ») | Prêt à publier |
| Publié | Publicateur (droit « Publier, dépublier ») | Visible des étudiants inscrits |
| Archivé | Publicateur | Retiré de l'espace participant, conservé et restaurable |

- Un refus exige un commentaire, transmis au rédacteur.
- Chaque changement d'étape et chaque modification sont inscrits dans l'historique du contenu, avec une copie de
  la version précédente.
- La rubrique **Contenus à valider** rassemble tout ce qui attend une décision.
- Un contenu incomplet ne peut pas être soumis : la plateforme indique ce qui manque.

## 3. Formations, parcours et unités d'enseignement

**Formations et modules**, puis **Nouvelle formation**.

1. Renseignez la fiche : présentation, description, objectifs, public cible, conditions d'admission, prérequis,
   compétences visées, programme détaillé, durée, volume horaire, responsable pédagogique, dates.
2. Rattachez les modules et indiquez s'ils sont obligatoires ; l'ordre se règle avec les flèches.
3. Créez au besoin des **parcours** et des **unités d'enseignement** (code, intitulé, volume horaire).
   Dans la liste des modules de la formation, la colonne **UE** rattache chaque module à une unité de cette
   formation. Un même module peut appartenir à des unités différentes selon la formation. Une unité sans module
   apparaît comme enseignement transversal.
4. Affectez les formateurs de la formation.

La jauge de **complétude** indique ce qui reste à renseigner. Les dates de début et de fin ne doivent être
saisies qu'une fois arrêtées.

## 4. Modules, chapitres et leçons

Depuis la fiche d'un module :

- **Chapitres** : titre, résumé, ordre. Les leçons se rangent dans les chapitres.
- **Leçons** : leçon, travaux pratiques ou étude de cas. L'éditeur permet le texte mis en forme, les titres, les
  listes, les tableaux, les citations, les images (déposées sur la plateforme), les liens, une vidéo YouTube ou
  Vimeo et un document PDF.
- **Aperçu** : la leçon s'affiche telle que l'étudiant la verra, avant publication.
- **Ressources** : documents à télécharger ou liens, rattachés à une formation, un module, un chapitre, une
  leçon, une séance ou une évaluation.
- **Contenu restreint** : une leçon marquée ainsi est signalée « séance en présentiel » ; les techniques
  opérationnelles ne doivent jamais être publiées en ligne.

Les étudiants ne voient que les leçons publiées, dans des chapitres publiés, des modules auxquels leur
inscription donne accès. Ils disposent d'un **recueil imprimable** personnel par module.

## 5. Évaluations, corrections et résultats

**Évaluations**, puis **Nouvelle évaluation** : type (QCM, questions ouvertes, étude de cas, exercice pratique,
évaluation intermédiaire, examen final), consignes, module, barème (sur 10, 20 ou 100), seuil de réussite,
durée, dates d'ouverture et de fermeture, nombre de tentatives.

- Les questions à choix unique ou multiple sont corrigées automatiquement.
- Les questions ouvertes et pratiques partent en **Corrections** : le formateur attribue les points (au
  demi-point près), commente et rend sa note ; l'étudiant est prévenu.
- Les grilles de correction saisies avec chaque question guident le correcteur.
- **Résultats** présente les notes par évaluation ; l'export Excel est disponible pour les rôles autorisés.
- Une évaluation qui a déjà reçu des copies ne peut plus perdre de question.

Un certificat n'est délivrable que lorsque toutes les leçons sont suivies et toutes les évaluations réussies,
copies rédigées comprises.

## 6. Calendrier des séances

**Calendrier** : vue mensuelle et liste des prochaines séances.

- Types : cours présentiel, cours en ligne, travaux pratiques, atelier, conférence, séminaire, examen.
- Une séance en ligne exige un lien de visioconférence ; une séance en présentiel exige un lieu.
- La plateforme refuse d'affecter un formateur déjà occupé sur le créneau.
- **Reporter** et **Annuler** exigent un motif. Les étudiants concernés sont prévenus automatiquement, comme pour
  tout changement d'horaire ou de lieu. Une séance annulée peut être rétablie.

## 7. Formateurs

**Formateurs**, puis **Nouveau formateur** : identité, fonction, spécialité, pays, langues, coordonnées
professionnelles, présentation, diplômes, certifications, expérience, disponibilités, photo et CV (PDF).

- Statuts : Actif, En attente, Suspendu, Ancien collaborateur. Seul un formateur actif peut se connecter.
- Le formateur reçoit ses identifiants par e-mail.
- **Profil public** : possible uniquement pour un formateur actif, avec une présentation rédigée et son accord
  écrit, attesté par la case prévue. Le profil public n'affiche jamais l'e-mail, le téléphone, le CV ni les
  disponibilités.
- Ne saisissez que des informations fournies et vérifiées. Aucun diplôme, aucune expérience ne doit être
  supposé.

## 8. Personnel administratif

**Personnel administratif** : une fiche par membre (identité, poste, service, responsabilités, coordonnées
professionnelles, date de prise de fonction, statut, photo). Un compte de connexion peut être rattaché, mais ce
n'est pas obligatoire.

Ces fiches sont strictement internes : elles n'apparaissent sur aucune page publique.

## 9. Pilotage académique

**Pilotage académique** affiche le nombre de formations, modules, chapitres, leçons, évaluations, séances à
venir, formateurs actifs, étudiants inscrits, contenus en attente et copies à corriger, ainsi que la complétude
de chaque formation avec la liste de ce qui manque.

## 10. Données de démonstration

La plateforme est livrée avec un programme et des profils d'exemple, tous marqués **DÉMO**. Ils ne représentent
ni l'offre officielle de l'académie ni des personnes réelles. La rubrique **Données de démonstration** (super
administrateur, ou directeur général si le droit lui est accordé) permet :

- de **masquer** ou d'**afficher** le programme de démonstration sur le site public et dans le formulaire de
  candidature ; affiché, il porte toujours la mention « Programme de démonstration » ;
- d'**adopter** le programme comme programme officiel, après relecture par la direction pédagogique et saisie
  du mot ADOPTER : l'indicateur DÉMO est retiré des formations, modules, chapitres, leçons, évaluations et
  documents. Les formateurs fictifs et la direction de démonstration sont détachés (affectez ensuite vos
  formateurs réels), les séances et les comptes de démonstration restent marqués DÉMO. Une sauvegarde est
  écrite auparavant et l'opération est inscrite à l'historique de chaque formation et module ;
- d'**archiver** tous les contenus de démonstration, de façon réversible ;
- de **désactiver** les comptes de démonstration, sans rien effacer ;
- de **supprimer définitivement** une catégorie, après saisie du mot SUPPRIMER. Une sauvegarde complète est
  écrite auparavant et téléchargeable depuis la même page.

Tout élément lié à un participant réel, à une candidature, à un paiement ou à un certificat est protégé : il ne
peut qu'être archivé. Les utilisateurs, inscriptions, paiements, factures et historiques ne sont jamais
supprimés.

Ordre conseillé lors du passage au programme réel : relire puis adopter le programme (ou saisir le vôtre),
affecter les vrais formateurs, programmer les vraies séances, désactiver les comptes de démonstration, puis
supprimer les séances et profils de démonstration restants.

### Identité de l'établissement

La rubrique **Identité de l'établissement** (droit « Modifier l'identité légale de l'établissement », accordé
par défaut à l'administrateur et au directeur général) recueille la dénomination, la forme juridique, le
capital, les numéros RCCM et NIF, l'agrément, le siège, les contacts, le directeur de la publication et
l'hébergeur. Ces informations alimentent les mentions légales, le pied de page et l'en-tête des factures.
Les champs vides ne sont jamais affichés au public ; la page signale ceux qui restent obligatoires.

### Attestations de fondateur

La rubrique **Attestations de fondateur** (même droit) délivre une attestation de la qualité de fondateur,
fondatrice, cofondateur ou cofondatrice de l'académie. Elle porte un numéro, un QR code et apparaît comme
« Attestation authentique » sur la page publique de vérification ; elle peut être révoquée avec un motif.
Elle établit une qualité au sein de l'académie et n'atteste d'aucune formation suivie : elle ne remplace pas
un certificat de formation, qui n'est délivré qu'à l'issue d'un parcours validé.

### Mise en service

La rubrique **Mise en service** (même droit) rassemble les contrôles à faire avant l'ouverture au public :
environnement de production, mode débogage, HTTPS, clés CinetPay, envoi des e-mails, identité légale, contenus
et comptes de démonstration, formations publiées, dates, formateurs réels, séances planifiées et cohérence des
volumes horaires des unités. Chaque point est lu dans la configuration ou la base ; les clés et mots de passe
ne sont jamais affichés, seule leur présence est vérifiée. La page ne modifie rien : chaque point renvoie vers
la rubrique où le régler, ou indique qu'il se règle dans le fichier `.env` du serveur. La même liste s'obtient
sur le serveur avec `php bin/check.php`.

## 11. Notifications automatiques

| Événement | Destinataires |
|---|---|
| Nouveau formateur | Équipe de pilotage académique |
| Formation créée | Équipe de pilotage académique |
| Contenu soumis à validation | Validateurs |
| Contenu validé, refusé ou publié | Rédacteur |
| Chapitre, leçon ou évaluation publiés | Étudiants inscrits au module |
| Séance programmée, modifiée, reportée ou annulée | Étudiants inscrits et formateur |
| Évaluation modifiée après publication | Étudiants concernés |
| Copie à corriger, copie corrigée | Formateur, puis étudiant |

## 12. Règles à respecter

- Ne présentez jamais un programme fictif comme officiel, ni un profil fictif comme une personne réelle.
- Les certificats de l'académie attestent d'un parcours de formation : ils ne sont ni des diplômes d'État ni des
  habilitations, et ne donnent aucun droit d'intégrer un service officiel.
- Les contenus opérationnels sensibles restent réservés aux séances présentielles encadrées.
- Les données personnelles des formateurs, du personnel et des étudiants ne sont partagées qu'avec les services
  qui en ont besoin.
- Aucun prélèvement n'est effectué sans le consentement explicite du participant. Avec CinetPay, les
  renouvellements sont manuels, avec rappel et lien de paiement.
