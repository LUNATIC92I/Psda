# Installation en production

Ce guide couvre un serveur Linux (Debian ou Ubuntu) avec Nginx ou Apache, ainsi qu'un hébergement mutualisé PHP.
Les commandes sont à adapter à votre distribution.

## 1. Prérequis

| Composant | Version |
|---|---|
| PHP | 8.2 ou plus récent (FPM recommandé) |
| Extensions PHP | `pdo_mysql`, `mbstring`, `intl`, `fileinfo`, `curl`, `zip`, `dom`, `openssl` |
| Base de données | MySQL 8.0 ou MariaDB 10.6 et plus |
| Serveur web | Nginx ou Apache 2.4 (`mod_rewrite`, `mod_headers`) |
| HTTPS | Certificat TLS valide (Let's Encrypt par exemple) |

```bash
sudo apt install nginx mariadb-server php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-intl php8.2-curl php8.2-zip php8.2-xml
```

## 2. Déploiement des fichiers

```bash
sudo mkdir -p /var/www/psda && sudo chown $USER:www-data /var/www/psda
git clone <dépôt> /var/www/psda      # ou copie de l'archive
cd /var/www/psda
cp .env.example .env && chmod 640 .env
sudo chown -R $USER:www-data storage && sudo chmod -R 770 storage
```

Seul le dossier **`public/`** doit être exposé par le serveur web. Le code, `.env` et `storage/` (pièces
justificatives) ne doivent jamais être accessibles par URL.

## 3. Base de données

```sql
CREATE DATABASE psda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'psda'@'localhost' IDENTIFIED BY 'un-mot-de-passe-long-et-aléatoire';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP ON psda.* TO 'psda'@'localhost';
```

## 4. Configuration (`.env`)

Valeurs indispensables en production :

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://academie.example.org
APP_TIMEZONE=Africa/Abidjan
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
TRUST_PROXY=false            # true uniquement derrière un proxy inverse de confiance

DB_PASSWORD=...
ADMIN_EMAIL=direction@academie.example.org
ADMIN_PASSWORD=              # vide : un mot de passe aléatoire est affiché une seule fois

PAYMENT_PROVIDER=cinetpay    # le simulateur « sandbox » est refusé en production
CINETPAY_API_KEY=...
CINETPAY_SITE_ID=...
CINETPAY_SECRET_KEY=...

MAIL_DRIVER=smtp
MAIL_HOST=smtp.example.org
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=secretariat@academie.example.org
```

Les clés d'API et les mots de passe ne doivent figurer **que** dans `.env`, ou dans les variables d'environnement
du serveur, qui ont priorité sur le fichier. Ils ne doivent jamais apparaître dans le code ni dans le dépôt Git :
`.gitignore` exclut déjà `.env`.

## 5. Initialisation

```bash
php bin/migrate.php
php bin/seed.php               # rôles, permissions et super administrateur uniquement
php bin/seed.php --programme   # (facultatif) programme pédagogique : 3 formations, 7 modules, 50 leçons, 14 évaluations
```

Le programme chargé par `--programme` reste marqué DÉMO et **masqué du site public** jusqu'à ce que la direction
le relise puis l'adopte depuis **Données de démonstration › Adopter comme programme officiel**. Relancer la même
commande après une mise à jour applique les nouveaux contenus aux seules leçons que l'académie n'a jamais
modifiées : un texte retouché par l'équipe pédagogique n'est jamais écrasé. Sur une installation antérieure,
elle ajoute aussi le module 7 en tête du cycle intégré (tant que ce cycle n'a pas été adopté) et corrige les
valeurs d'origine du cycle (408 h, unité CI-UE2 à 60 h) qui n'ont pas été modifiées depuis.

Si la direction a déjà relu et approuvé ce programme, chargez-le et adoptez-le en une seule commande. Cette commande produit le
même résultat que le bouton « Adopter » : sauvegarde JSON préalable, transaction unique, entrée dans le journal
d'audit. Le catalogue public est alors en ligne :

```bash
php bin/seed.php --programme --adopt
```

### Liste de contrôle

```bash
php bin/check.php
```

Cette commande affiche les points à régler avant l'ouverture : production, débogage, HTTPS, paiements, e-mails,
identité légale, contenus de démonstration, formations publiées, dates, formateurs et séances. C'est la même
liste que **Administration › Mise en service**. Les clés et mots de passe ne sont jamais affichés. La commande
se termine en erreur (code 1) tant qu'un point bloquant subsiste.

Connectez-vous ensuite avec le compte super administrateur et changez son mot de passe via « Mot de passe oublié ».
Créez les comptes du personnel depuis **Comptes et rôles**, les fiches du personnel depuis **Personnel
administratif** et les formateurs depuis **Formateurs**. Le [guide d'administration](ADMINISTRATION.md) décrit
chaque rubrique.

> `bin/seed.php --demo`, `bin/seed.php --catalogue` et `bin/migrate.php --fresh` sont refusés lorsque
> `APP_ENV=production`. Seul `--programme` y est autorisé : il ne crée aucun compte de démonstration.

## 6. Serveur web

### Nginx + PHP-FPM

Un modèle complet se trouve dans [`docs/deploy/nginx.conf`](deploy/nginx.conf). Il contient :

- `root` pointant sur `/var/www/psda/public` ;
- toutes les requêtes passées à `index.php`, et aucun autre fichier PHP exécutable ;
- les fichiers cachés refusés ;
- `client_max_body_size 26m`, nécessaire pour les quatre pièces justificatives de 5 Mo.

### Apache 2.4

Faites pointer le `DocumentRoot` sur `/var/www/psda/public` avec `AllowOverride All`. Le fichier
`public/.htaccess` gère la réécriture et le refus des fichiers cachés.

Si l'hébergeur ne permet pas de choisir le dossier racine (hébergement mutualisé), déposez le projet à la racine du
site : le fichier `.htaccess` racine redirige tout vers `public/` et bloque `app/`, `storage/`, `bin/`,
`database/`, `tests/` et `docs/`. Vérifiez ensuite que `https://votre-site/.env` et `https://votre-site/storage/`
répondent bien **403**.

### PHP

Appliquez [`docs/deploy/php.ini`](deploy/php.ini) au pool FPM ou dans un `.user.ini`. Il règle :

- `upload_max_filesize` et `post_max_size` ;
- `expose_php=Off` et `display_errors=Off` ;
- les options de session sécurisées.

## 7. HTTPS

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d academie.example.org
```

Avec `APP_ENV=production`, l'application redirige tout accès HTTP vers HTTPS et envoie l'en-tête HSTS. L'URL de
notification CinetPay (`https://…/webhooks/cinetpay`) doit être accessible publiquement en HTTPS.

## 8. Tâches planifiées

```cron
# Facturation quotidienne : rappels, prélèvements autorisés, relances, suspensions, rapprochement, purge RGPD
15 6 * * *  www-data  php /var/www/psda/bin/cron.php >> /var/www/psda/storage/logs/cron.log 2>&1
# Sauvegarde nocturne (base + pièces justificatives), conservation 30 jours
30 2 * * *  root      BACKUP_DIR=/var/backups/psda /var/www/psda/bin/backup.sh >> /var/log/psda-backup.log 2>&1
```

En hébergement mutualisé, déclarez la même commande `php …/bin/cron.php` dans l'outil « Tâches cron » du panneau
d'administration.

## 9. Sauvegardes et restauration

`bin/backup.sh` produit deux fichiers à chaque exécution :

- `psda-db-AAAAMMJJ-HHMMSS.sql.gz`, un dump cohérent fait avec `--single-transaction` ;
- `psda-uploads-…tar.gz`.

Les fichiers sont protégés en mode 600 et ceux de plus de `BACKUP_KEEP_DAYS` jours (30 par défaut) sont supprimés.
Copiez régulièrement ce dossier hors du serveur, sur un stockage chiffré.

Restauration :

```bash
gunzip -c psda-db-20270101-023000.sql.gz | mysql -u psda -p psda
tar -C /var/www/psda/storage -xzf psda-uploads-20270101-023000.tar.gz
```

Testez la restauration au moins une fois par trimestre sur un serveur distinct.

## 10. Vérifications après mise en ligne

- [ ] `php bin/check.php` ne signale plus aucun point « À RÉGLER ».
- [ ] `https://…/.env`, `https://…/storage/` et `https://…/app/` renvoient 403 ou 404.
- [ ] La page d'accueil renvoie les en-têtes `Content-Security-Policy` et `Strict-Transport-Security`.
- [ ] Une candidature de test reçoit son e-mail de confirmation.
- [ ] Un paiement réel de faible montant, en mode test du compte CinetPay, est confirmé et la facture générée.
- [ ] Le journal **Webhooks** affiche la notification avec la mention « Signature valide ».
- [ ] `php bin/cron.php` s'exécute sans erreur.
- [ ] La sauvegarde est produite, puis restaurée sur une autre machine.

## 11. Mise à jour

```bash
cd /var/www/psda && bin/backup.sh && git pull && php bin/migrate.php
```

`bin/migrate.php` n'exécute que les fichiers de `database/migrations` qui n'ont pas encore été appliqués.
