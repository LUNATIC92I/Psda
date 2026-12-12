# PSDA · Presidential Security & Diplomatic Academy

*Excellence, Discipline, Protection et Protocole*

Plateforme complète de l'académie : site institutionnel, catalogue, candidatures en ligne, paiement trimestriel
(360 000 FCFA par trimestre), espace participant (LMS), évaluations, certificats vérifiables par QR code et
back-office multi-rôles.

Elle est écrite en PHP 8.2 sans framework (PDO, MySQL ou MariaDB), en HTML5, en CSS3 et en JavaScript ES6. Les bibliothèques
GSAP, AOS, Chart.js, qrcodejs et Font Awesome sont **servies localement** (`public/assets/vendor`) : la plateforme
fonctionne sans aucun CDN.

> **Avertissement institutionnel.** Les formations et certificats de l'académie ne confèrent aucune habilitation
> étatique ni aucun droit d'intégrer un service de protection ou de protocole. Ce sont des certificats
> d'établissement. Ils ne sont présentés ni comme un diplôme d'État ni comme une certification officielle, sauf
> accréditation obtenue et documentée. Ces mentions figurent sur le site, les certificats et la page de
> vérification publique.

---

## Sommaire

1. [Démarrage rapide (démonstration locale)](#1-démarrage-rapide-démonstration-locale)
2. [Comptes de démonstration](#2-comptes-de-démonstration)
3. [Fonctionnalités](#3-fonctionnalités)
4. [Paiement trimestriel : ce qui est automatique et ce qui ne l'est pas](#4-paiement-trimestriel)
5. [Architecture](#5-architecture)
6. [Base de données](#6-base-de-données)
7. [Sécurité](#7-sécurité)
8. [Tests](#8-tests)
9. [Charte graphique](#9-charte-graphique)
10. [Limites connues et éléments à fournir](#10-limites-connues-et-éléments-à-fournir)

Documentation détaillée :

- [docs/ADMINISTRATION.md](docs/ADMINISTRATION.md) : guide d'administration pour la direction et les équipes.
- [docs/INSTALLATION.md](docs/INSTALLATION.md) : installation sur un serveur Linux ou chez un hébergeur PHP.
- [docs/PAIEMENTS.md](docs/PAIEMENTS.md) : configuration de CinetPay et des renouvellements.
- [docs/SECURITE.md](docs/SECURITE.md) : sécurité, sauvegardes et conservation des données.

---

## 1. Démarrage rapide (démonstration locale)

Prérequis :

- PHP 8.2 ou plus récent, avec les extensions `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `curl`, `zip`, `dom` et `openssl`.
- MySQL 8 ou MariaDB 10.6 ou plus récent.

```bash
cp .env.example .env                      # puis renseigner DB_PASSWORD et SANDBOX_WEBHOOK_SECRET
mysql -u root -p -e "CREATE DATABASE psda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'psda'@'localhost' IDENTIFIED BY 'mot-de-passe';
  GRANT ALL ON psda.* TO 'psda'@'localhost';"

php bin/migrate.php                       # crée les 42 tables
php bin/seed.php --demo                   # rôles, catalogue, comptes et données de démonstration
php -d upload_max_filesize=6M -d post_max_size=26M -S 127.0.0.1:8000 -t public server.php
```

Ouvrez ensuite http://127.0.0.1:8000.

`bin/seed.php` affiche une seule fois le mot de passe du super administrateur, sauf si `ADMIN_PASSWORD` est
défini dans `.env`.

L'environnement de démonstration utilise la passerelle **sandbox**. Chaque transaction y est marquée **TEST**
sur toutes les pages, factures et rapports, et aucun argent n'est déplacé. Cette passerelle est **refusée
lorsque `APP_ENV=production`**.

## 2. Comptes de démonstration

Ces comptes sont créés par `php bin/seed.php --demo`. Le mot de passe de tous les comptes est la valeur
`DEMO_PASSWORD` (par défaut `Demo2026Psda`).

| Rôle                  | Identifiant                   |
|-----------------------|-------------------------------|
| Administrateur        | `admin@demo.psda.local`       |
| Administrateur pédagogique | `direction@demo.psda.local` |
| Formateur (signataire)| `formateur@demo.psda.local`   |
| Formatrice protocole  | `protocole@demo.psda.local`   |
| Comptable             | `comptable@demo.psda.local`   |
| Étudiant              | `etudiant@demo.psda.local`    |

Le super administrateur est `ADMIN_EMAIL`, avec le mot de passe affiché par `bin/seed.php`.

## 3. Fonctionnalités

### Site public

- **Accueil en douze sections** : ouverture, chiffres clés animés, présentation, départements, modules, pédagogie,
  tarif, parcours d'admission, certification, FAQ, appel à candidature et pied de page.
- **Catalogue** des 7 modules, dont le tronc commun juridique, déontologique et de communication. Chaque fiche
  détaille les objectifs, le programme (chapitres), la durée, les compétences, les prérequis, les supports et les modalités d'évaluation.
- **Pages des départements.** La Sécurité présidentielle utilise l'encre ; le Protocole diplomatique utilise le
  vert et l'ivoire.
- Pages de l'académie, conditions générales, politique de confidentialité, conditions de paiement et mentions
  légales.
- **Vérification publique d'un certificat**, par saisie du code ou par lecture du QR code.
- **Candidature en quatre étapes.**
  - Champs demandés : identité, coordonnées, parcours, formation, pièces justificatives, mot de passe et
    consentements.
  - À l'envoi, la plateforme attribue un numéro `CAND-AA-XXXXXX`, envoie un e-mail de confirmation, affiche un
    récapitulatif financier puis redirige vers le règlement de 360 000 FCFA.
- Thème clair et sombre, respect de `prefers-reduced-motion`, mise en page adaptée à tous les écrans et animations
  discrètes.

### Espace participant (`/espace`)

- Tableau de bord avec la progression, la prochaine échéance et des alertes en cas d'impayé.
- Formations, modules et chapitres. La progression s'enregistre et les contenus restreints sont signalés.
- Évaluations chronométrées, avec réponses mélangées, nombre de tentatives limité et correction automatique.
  Les résultats sont conservés.
- Calendrier des séances.
- Abonnement :
  - échéancier ;
  - paiement d'une échéance ;
  - résiliation du renouvellement ;
  - passage en paiement manuel ;
  - réactivation.
- Paiements et factures : historique, factures et reçus téléchargeables en PDF.
- Certificats, avec QR code de vérification, et carte d'étudiant.
- Notifications et profil.

### Administration (`/admin`)

Les menus et les actions sont filtrés selon les permissions de chaque rôle. Le
[guide d'administration](docs/ADMINISTRATION.md) explique chaque rubrique pour la direction et les équipes.

| Rubrique | Contenu |
|---|---|
| Tableau de bord | Indicateurs, encaissements sur 12 mois, inscriptions par formation, candidatures mensuelles (Chart.js) |
| Pilotage académique | Effectifs pédagogiques, contenus en attente, copies à corriger, complétude de chaque formation |
| Contenus à valider | File des contenus soumis : validation, refus motivé, publication, historique |
| Formations et modules | Formations, parcours, unités d'enseignement, modules, chapitres, leçons (éditeur riche, aperçu), ressources |
| Calendrier | Séances par type, report et annulation motivés, contrôle des conflits, notification des étudiants |
| Évaluations | QCM, questions ouvertes, études de cas, exercices pratiques, examens ; barème, fenêtre d'ouverture |
| Corrections, résultats | Correction manuelle au demi-point avec commentaires, résultats par évaluation |
| Certifications | Éligibilité calculée, délivrance par un formateur habilité, révocation motivée |
| Candidatures, étudiants | Admission ou refus motivé, fiche, progression, résultats, suspension |
| Formateurs | Fiche complète, photo, CV, statut, affectations, profil public avec accord écrit, carte formateur |
| Personnel administratif | Fiches internes par service, compte facultatif, jamais publiées |
| Comptes et rôles | Comptes du personnel et matrice des permissions |
| Abonnements, échéances, transactions, remboursements, webhooks | Suivi financier et vérification serveur |
| Rapports, exports, notifications | Rapports imprimables, CSV et Excel, messages ciblés |
| Données de démonstration | Inventaire, visibilité publique, adoption comme programme officiel, archivage, désactivation, suppression avec sauvegarde |
| Identité de l'établissement | Forme juridique, RCCM, NIF, siège, contacts, directeur de la publication, hébergeur |
| Attestations de fondateur | Attestation de la qualité de fondateur, vérifiable en ligne, distincte des certificats de formation |
| Mise en service | Liste de contrôle avant ouverture : configuration, identité légale, démonstration, programme, calendrier |
| Journal d'audit | Toutes les actions sensibles du personnel |

Rôles fournis : Super administrateur, Directeur général, Directeur académique, Administrateur, Administrateur
pédagogique, Responsable des ressources humaines, Responsable financier, Formateur, Secrétaire administratif et
Étudiant.

### Documents à l'image de l'académie

Les factures, reçus, certificats, cartes d'étudiant, cartes de formateur et rapports sont des pages
imprimables. La commande **Enregistrer en PDF** utilise la boîte d'impression du navigateur, en A4 portrait ou
paysage selon le document.

## 4. Paiement trimestriel

**Tarif et calendrier**

- Le tarif est de **360 000 FCFA par trimestre**. Le premier règlement est exigé à l'inscription, puis une
  échéance tombe tous les trois mois.
- Le cycle intégré de 12 mois compte 4 échéances, le parcours Sécurité de 9 mois en compte 3 et le parcours
  Protocole de 6 mois en compte 2.
- Un rappel est envoyé **7 jours avant** chaque échéance. Ce délai se règle avec `BILLING_REMINDER_DAYS`.

**Renouvellement automatique**

Le renouvellement n'est automatique que si **les trois conditions suivantes** sont réunies :

1. le participant a coché l'autorisation de prélèvement. Elle est horodatée, avec l'adresse IP et la version du
   texte de consentement ;
2. le prestataire configuré prend **réellement** en charge les mandats de prélèvement. Dans le code, cela
   correspond à l'interface `RecurringGateway` ;
3. le moyen de paiement utilisé le permet.

Dans tous les autres cas, le participant reçoit un **lien de paiement à chaque échéance** et règle lui-même.
Aucun prélèvement n'est simulé.

**CinetPay**, intégré pour la production, ne propose pas de prélèvement récurrent sur Mobile Money par son API
Checkout. Avec lui, **tous les renouvellements sont donc manuels**. Le détail figure dans
[docs/PAIEMENTS.md](docs/PAIEMENTS.md), avec la procédure pour brancher un prestataire qui accepte les mandats.

**En cas d'impayé**

- Le prélèvement est retenté jusqu'à 3 fois, à 3 jours d'intervalle.
- L'abonnement passe ensuite en « échéance impayée ».
- Il est suspendu après 10 jours de grâce (`BILLING_GRACE_DAYS`) ; l'accès aux cours est alors coupé.
- L'accès est rétabli dès que le paiement est reçu.

**Résiliation**

Le participant peut résilier à tout moment depuis son espace. Son accès reste ouvert jusqu'à la fin du trimestre
déjà payé.

**Confirmation des paiements**

- Un paiement n'est considéré comme réussi qu'**après vérification serveur auprès du prestataire**. Ni le retour
  navigateur ni la notification seule ne suffisent.
- Les notifications (webhooks) sont authentifiées par signature HMAC et traitées une seule fois, grâce à une clé
  d'idempotence.

**Données sensibles**

- Aucun numéro de carte, cryptogramme ou code PIN Mobile Money n'est saisi sur la plateforme ni stocké.
- Seuls un libellé masqué et la référence du jeton du prestataire sont conservés.

**Tâche quotidienne**

`php bin/cron.php` exécute les rappels, les prélèvements autorisés, les relances, les suspensions, le
rapprochement des transactions en attente et la purge selon la politique de conservation.

## 5. Architecture

```
app/
  Core/         Noyau : Router, Middleware, Kernel, Database (PDO), Session, Csrf, Auth, Validator,
                Upload, Mailer, View, Audit, Logger, Env
  Controllers/  Public, Student/, Admin/
  Services/     ApplicationService, SubscriptionService, PaymentService, BillingScheduler,
                LearningService, CertificateService, InvoiceService, NotificationService, Reports, Numbers
                Payment/  PaymentGateway, RecurringGateway, CinetPayGateway, SandboxGateway, GatewayFactory
  Support/      HtmlSanitizer, XlsxWriter
  Views/        layouts, partials, public, auth, student, admin, documents, errors
  routes.php    Toutes les routes avec leurs middlewares et permissions
bin/            migrate.php, seed.php, check.php, cron.php, backup.sh, tools/plates.py
database/       migrations/001_core_schema.sql, seeds/catalogue.php
public/         index.php (seul point d'entrée PHP), assets (css, js, vendor, img), .htaccess
storage/        logs, mail (pilote « log »), uploads (pièces justificatives, hors web), cache
tests/          run.php (intégration), http.php (bout en bout)
docs/           INSTALLATION, PAIEMENTS, SECURITE, deploy/ (nginx, php.ini)
```

**Parcours d'une requête.** `public/index.php` appelle `Kernel::handle()`. Le noyau envoie les en-têtes de
sécurité, démarre la session, puis le routeur vérifie l'accès. Les middlewares disponibles sont `csrf`, `auth`,
`guest`, `staff`, `student` et `perm:<permission>`. Le contrôleur appelle ensuite les services, puis la vue
rendue dans son gabarit.

## 6. Base de données

Le schéma se trouve dans [`database/migrations`](database/migrations) : `001_core_schema.sql`, puis
`002_academic_management.sql` pour la gestion académique, puis `003_course_module_units.sql`
(unité d'enseignement choisie pour chaque module dans chaque formation), puis `004_founder_attestations.sql`
(attestations de qualité de fondateur).
Il est en InnoDB, en utf8mb4, avec des clés étrangères et des index.

| Domaine | Tables |
|---|---|
| Accès | `roles`, `permissions`, `role_permissions`, `users`, `login_attempts`, `password_resets` |
| Personnes | `student_profiles`, `trainers`, `staff_members` |
| Catalogue | `courses`, `tracks`, `teaching_units`, `modules`, `course_modules`, `course_trainers`, `module_trainers`, `chapters`, `lessons`, `resources`, `course_sessions` |
| Validation | `content_history` |
| Admissions | `applications`, `application_documents`, `enrollments` |
| Apprentissage | `lesson_progress`, `assessments`, `questions`, `answers`, `results` |
| Facturation | `subscriptions`, `subscription_installments`, `payment_methods`, `payment_mandates`, `transactions`, `invoices`, `refunds`, `payment_webhooks` |
| Certification | `certificates`, `founder_attestations` |
| Plateforme | `notifications`, `audit_logs`, `settings` |

## 7. Sécurité

Le détail figure dans [docs/SECURITE.md](docs/SECURITE.md). En résumé :

- **Base de données et formulaires**
  - Requêtes préparées PDO partout, avec une liste blanche pour les identifiants SQL.
  - Jeton CSRF sur tout POST (réponse 419 s'il manque).
  - Échappement systématique à l'affichage.
  - HTML des leçons filtré par liste blanche.
  - CSP sans script tiers.
  - Validation côté serveur de tous les formulaires.
- **Comptes et sessions**
  - Mots de passe en Argon2id.
  - Sessions strictes : HttpOnly, SameSite, expiration d'inactivité, régénération à la connexion.
  - Limitation des tentatives de connexion : 5 échecs en 15 minutes, par e-mail et par adresse IP.
  - Contrôle d'accès par rôle et journal d'audit.
- **Fichiers et paiements**
  - Contrôle des pièces jointes : type MIME réel, 5 Mo maximum, nom aléatoire, stockage hors web et
    téléchargement contrôlé.
  - Webhooks signés et idempotents.
- **Production**
  - HTTPS forcé et HSTS.
  - Clés d'API uniquement dans `.env`, jamais dans le code.
  - Sauvegardes avec rotation (`bin/backup.sh`) et purge automatique selon la politique de conservation.

## 8. Tests

```bash
php tests/run.php    # 36 tests d'intégration sur la base psda_test (reconstruite à chaque exécution)
php tests/http.php   # 154 vérifications de bout en bout via le serveur PHP intégré
```

**`tests/run.php`** couvre :

- Argon2id, la politique de mot de passe, le CSRF, le validateur et la limitation des connexions ;
- le filtrage XSS, l'export Excel et le contrôle d'accès par rôle ;
- la candidature ;
- les webhooks : signature invalide, signature valide et rejeu ;
- l'absence de données de carte ;
- la vérification HMAC de CinetPay et le refus du simulateur en production ;
- les rappels, les prélèvements avec et sans consentement, les échecs, la suspension, la régularisation, la
  résiliation et la reprise ;
- la bascule en paiement manuel pour les moyens sans mandat, le refus de paiement, et le refus de candidature
  avec remboursement ;
- la correction des évaluations, l'éligibilité (copies rédigées comprises), l'habilitation du signataire, et la
  délivrance et la révocation des certificats ;
- le programme d'exemple enrichi, l'idempotence de son chargement et le respect des contenus modifiés.

**`tests/http.php`** couvre :

- toutes les pages publiques, étudiantes et d'administration ;
- les en-têtes de sécurité et le cookie de session ;
- les accès interdits par rôle et le CSRF ;
- les exports ;
- le parcours complet de candidature et de paiement par le simulateur ;
- le webhook non signé ;
- les pages de gestion académique pour chaque rôle et les refus attendus ;
- les recueils imprimables et l'absence de profils fictifs sur le site public ;
- les données de démonstration : masquage, sauvegarde préalable, éléments protégés, désactivation des comptes.

La base de test est définie par `DB_TEST_DATABASE`, par défaut `psda_test`. Elle doit être dédiée et jetable,
et l'utilisateur MySQL doit y avoir tous les droits.

## 9. Charte graphique

| Couleur | Code | Usage |
|---|---|---|
| Bleu encre | `#14263D` | Département Sécurité, titres, boutons |
| Vert | `#263F38` | Département Protocole |
| Ivoire | `#F4F0E7` | Fond dominant |
| Bronze antique | `#A98752` | Filets, accents |
| Pierre | `#B7B2A8` | Textes secondaires |
| Anthracite | `#252525` | Texte |

- **Typographie** : Times New Roman partout, sur le site comme dans les documents.
- **Mise en page** : éditoriale et asymétrique, sans dégradé multicolore ni effet lumineux.
- **Identité** : emblème original, un sceau circulaire au monogramme PSDA avec colonnes classiques et balance
  (`public/assets/img/emblem.svg`), et un monogramme pour le favicon.
- **Interdits** : aucune armoirie nationale, aucun symbole présidentiel, aucun insigne militaire, aucun logo
  d'organisation internationale.

## 10. Limites connues et éléments à fournir

- **Photographies.** Les visuels sont des planches d'architecture gravée dessinées pour la PSDA (SVG). Pour
  utiliser de vraies photographies éditoriales, déposez des images **sous licence** dans
  `public/assets/img/photos/` ; voir le README de ce dossier. Aucune photo n'est fournie, afin de n'utiliser
  aucune image sans droits et de ne suggérer aucun partenariat officiel.
- **Prélèvement automatique en production.** CinetPay ne fournit pas de mandat de prélèvement : avec ce
  prestataire, les renouvellements sont manuels, avec rappel et lien de paiement. Le renouvellement automatique
  ne s'active qu'avec un prestataire qui implémente `RecurringGateway`.
- **Remboursements.** Ils s'exécutent dans l'espace marchand du prestataire. La plateforme enregistre la demande,
  la décision et la référence fournie.
- **Mentions légales et fiscalité.** L'identité juridique (forme, RCCM, NIF, siège, directeur de la
  publication, hébergeur) se saisit dans **Administration › Identité de l'établissement** ; elle alimente les
  mentions légales, le pied de page et les factures. Le régime de TVA reste à valider avec votre comptable.
- **Programme réel.** Le programme livré est marqué DÉMO jusqu'à ce que la direction l'adopte depuis
  **Données de démonstration › Adopter comme programme officiel**. Les fiches des formateurs réels (avec leur
  accord pour un profil public) et les dates des séances restent à saisir par l'académie.
- **PDF.** Les documents sont générés en HTML imprimable, et le PDF est produit par le navigateur. Aucune
  bibliothèque PDF côté serveur n'est nécessaire.
