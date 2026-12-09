# Sécurité, confidentialité et conservation des données

## Mesures techniques

| Risque | Mesure | Emplacement |
|---|---|---|
| Injection SQL | Requêtes préparées PDO (`ATTR_EMULATE_PREPARES=false`) ; noms de tables et colonnes contrôlés | `app/Core/Database.php` |
| XSS | Échappement `e()` à l'affichage ; HTML des leçons filtré par liste blanche (`HtmlSanitizer`) ; CSP `script-src 'self'` | `app/helpers.php`, `app/Support/HtmlSanitizer.php`, `app/Core/Kernel.php` |
| CSRF | Jeton de session vérifié sur toute requête POST (réponse 419) ; cookies `SameSite=Lax` | `app/Core/Csrf.php`, `Router::post` |
| Mots de passe | Argon2id (64 Mo, 4 passes) ; 10 caractères au minimum avec majuscule, minuscule et chiffre ; temps constant même pour un compte inconnu | `app/Core/Auth.php` |
| Force brute | 5 échecs en 15 minutes par e-mail **ou** par adresse IP : connexion bloquée ; 3 demandes de réinitialisation par heure | `Auth::tooManyAttempts`, `AuthController` |
| Énumération des comptes | Messages identiques pour un compte existant ou non ; jetons de réinitialisation hachés, valables 1 heure | `AuthController` |
| Session | `use_strict_mode`, HttpOnly, Secure en production, régénération à la connexion, expiration après inactivité, empreinte du navigateur | `app/Core/Session.php` |
| Droits | Contrôle d'accès par rôle, vérifié côté serveur sur chaque route (`perm:…`) et dans les vues | `app/routes.php`, `Middleware` |
| Traçabilité | Journal d'audit des actions sensibles : décisions, consultations de pièces, remboursements, certificats, droits, exports | `audit_logs`, `Admin → Journal d'audit` |
| Pièces jointes | Type MIME réel (`finfo`) limité aux PDF, JPG et PNG ; 5 Mo ; nom aléatoire ; stockage hors web ; diffusion contrôlée avec `nosniff` et protection contre la traversée de chemin | `app/Core/Upload.php` |
| Paiements | Aucune donnée de carte ni code PIN ; webhooks signés et idempotents ; vérification serveur ; contrôle du montant | `app/Services/PaymentService.php` |
| Transport | HTTPS forcé et HSTS en production | `Kernel` |
| En-têtes | CSP (`frame-ancestors`), `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` | `Kernel` |
| Secrets | Clés d'API et mots de passe dans `.env` uniquement (exclu de Git), ou en variables d'environnement | `.env.example` |
| Exports | Neutralisation des formules dans les CSV ; cellules Excel écrites en texte, sans formule | `ExportController`, `XlsxWriter` |

## Contenus pédagogiques sensibles

Les chapitres marqués **« contenu restreint »** ne sont accessibles qu'aux participants dont la candidature est
admise et dont les échéances sont à jour. Ils sont signalés comme réservés à l'environnement pédagogique contrôlé.

Les contenus publics (catalogue, fiches) restent descriptifs et ne contiennent aucune procédure opérationnelle.

## Mentions institutionnelles

La formation ne confère aucune habilitation étatique ni aucun droit d'intégrer un service présidentiel. Les
certificats sont des certificats d'établissement. Ces mentions figurent :

- sur la page d'accueil ;
- dans les conditions générales ;
- sur chaque certificat ;
- sur la page publique de vérification.

N'ajoutez une mention d'accréditation qu'une fois celle-ci obtenue, et indiquez sa référence.

## Politique de conservation des données

Les durées sont réglables dans `.env`. La purge est exécutée chaque jour par `bin/cron.php`.

| Donnée | Durée | Variable |
|---|---|---|
| Tentatives de connexion | 90 jours | `RETENTION_LOGIN_ATTEMPTS_DAYS` |
| Jetons de réinitialisation | Jusqu'à expiration (1 heure) | |
| Notifications du prestataire (webhooks) | 365 jours | `RETENTION_WEBHOOKS_DAYS` |
| Journal d'audit | 5 ans | `RETENTION_AUDIT_DAYS` |
| Pièces justificatives d'une candidature refusée ou annulée | 365 jours après la décision | `RETENTION_REJECTED_APPLICATIONS_DAYS` |
| Factures et transactions | Durée légale de conservation comptable du pays d'établissement ; jamais purgées automatiquement | |
| Dossier du participant et certificats | Durée de la relation, puis archivage selon la politique de l'établissement | |

**Droits des personnes.** Les demandes d'accès, de rectification ou d'effacement sont adressées au secrétariat ;
l'adresse est à préciser dans la politique de confidentialité. Un administrateur peut suspendre un compte.
L'effacement des données comptables reste soumis aux obligations légales.

## Sauvegardes

- `bin/backup.sh` sauvegarde chaque nuit la base et les pièces justificatives, avec une rotation de 30 jours.
- Les sauvegardes sont en mode 600 et les identifiants ne passent pas par la ligne de commande.
- Externalisez les copies sur un stockage chiffré et testez la restauration chaque trimestre ; voir
  [INSTALLATION.md](INSTALLATION.md).

## Exploitation

- Gardez `APP_DEBUG=false` en production : les erreurs sont écrites dans `storage/logs` et jamais affichées.
- Mettez PHP, la base de données et le système à jour.
- Limitez l'accès SSH par clé et pare-feu, et n'ouvrez que les ports 80 et 443.
- Faites tourner les secrets (`CINETPAY_SECRET_KEY`, mot de passe de base) en cas de départ d'un administrateur.
- Signalement d'une vulnérabilité : écrivez au responsable technique désigné par l'établissement.
