# Paiements et renouvellement trimestriel

## Principes

1. **Tarif.** 360 000 FCFA par trimestre (`PRICE_PER_QUARTER`, repris dans chaque formation). Le premier
   trimestre se paie à l'inscription, puis une échéance tombe tous les 3 mois, jusqu'au nombre de trimestres de la
   formation.
2. **Aucune donnée sensible chez la PSDA.** Le participant saisit sa carte ou valide son paiement Mobile Money
   **sur la page du prestataire**. La plateforme ne reçoit et ne stocke ni numéro de carte, ni cryptogramme, ni
   code PIN. La table `payment_methods` ne contient qu'un libellé masqué (par exemple « Carte se terminant par
   4242 ») et la référence du jeton du prestataire.
3. **Vérification serveur.** Une transaction n'est marquée « réussie » qu'après un appel serveur à l'API de
   vérification du prestataire (`verify()`). Le retour navigateur et la notification (webhook) ne font que
   déclencher cette vérification. Le montant confirmé est comparé au montant attendu.
4. **Webhooks authentifiés et idempotents.**
   - Chaque notification est enregistrée dans `payment_webhooks`.
   - Sa signature est contrôlée : `x-token` HMAC-SHA256 pour CinetPay.
   - Elle n'est traitée qu'une fois, grâce à une clé SHA-256 calculée sur le contenu.
   - La transaction est verrouillée (`SELECT … FOR UPDATE`) pendant la mise à jour.
5. **Consentement explicite.** Aucun prélèvement n'est effectué sans case cochée par le participant. Le
   consentement est enregistré avec sa date, l'adresse IP et la version du texte (`consent_text_version`). Le
   participant peut le retirer à tout moment, ce qui fait passer l'abonnement en paiement manuel.
6. **Pas de faux prélèvement.** Le renouvellement automatique n'existe que si l'adaptateur du prestataire
   implémente `RecurringGateway`, c'est-à-dire si le contrat du prestataire offre réellement des mandats. Sinon, le
   participant reçoit un rappel 7 jours avant l'échéance et règle lui-même, en ligne.

## CinetPay (production)

CinetPay Checkout v2 couvre Orange Money, MTN MoMo, Moov Money, Wave, Visa et Mastercard en zone UEMOA et CEMAC.

1. Créez un compte marchand et récupérez **API key**, **Site ID** et **Secret key** (menu « Intégrations »).
2. Renseignez-les dans `.env` (`CINETPAY_API_KEY`, `CINETPAY_SITE_ID`, `CINETPAY_SECRET_KEY`) et
   `PAYMENT_PROVIDER=cinetpay`.
3. Les URL sont transmises automatiquement à chaque paiement :
   - notification : `https://<votre-domaine>/webhooks/cinetpay` ;
   - retour : `https://<votre-domaine>/paiement/retour/<référence>`.
4. La CSP autorise la soumission de formulaire vers `checkout.cinetpay.com`. Aucun script CinetPay n'est chargé :
   le participant est redirigé vers la page hébergée.
5. Faites un paiement réel de faible montant, puis vérifiez dans **Administration, Webhooks** que la notification
   apparaît avec « Signature valide » et « Traitée ».

**Renouvellement avec CinetPay : manuel.**

- L'API Checkout ne propose pas de mandat de prélèvement récurrent sur Mobile Money. `CinetPayGateway`
  n'implémente donc pas `RecurringGateway`.
- Si un participant a donné son accord de prélèvement, cet accord est conservé, mais aucun prélèvement n'est
  tenté. Le participant est informé que ses échéances se règlent en ligne.
- À chaque échéance :
  1. rappel 7 jours avant (notification et e-mail) ;
  2. paiement en un clic depuis « Abonnement » ;
  3. relance le jour de l'échéance ;
  4. passage en « échéance impayée » ;
  5. suspension de l'accès après 10 jours (`BILLING_GRACE_DAYS`).

## Brancher un prestataire qui accepte les mandats

Par exemple un acquéreur carte qui propose la tokenisation et le paiement à l'initiative du marchand, ou un
opérateur Mobile Money qui propose un mandat de débit.

1. Créez `app/Services/Payment/<Nom>Gateway.php` qui implémente `RecurringGateway` :
   - `supportsRecurring($channel)` : renvoyer `true` **uniquement** pour les moyens couverts par le contrat ;
   - `createMandate()` : enregistrer le mandat ou le jeton chez le prestataire après le premier paiement réussi ;
   - `chargeMandate()` : débiter le mandat à l'échéance ; le statut final reste confirmé par `verify()` ;
   - `revokeMandate()` : appelée à la résiliation ou au retour en paiement manuel.
2. Déclarez-le dans `GatewayFactory::make()` et dans `PAYMENT_PROVIDER`.
3. Exécutez `php tests/run.php` : les tests vérifient notamment qu'aucun débit n'a lieu sans consentement.

Le moteur (`PaymentService::maybeCreateMandate`, `BillingScheduler`) n'a pas à être modifié. Un mandat n'est créé
que si les trois conditions sont réunies : consentement, prestataire `RecurringGateway` et moyen de paiement
éligible.

## Échecs, relances, résiliation

| Situation | Comportement |
|---|---|
| Prélèvement refusé | 3 tentatives au plus, espacées de 3 jours ; le participant est notifié à chaque échec |
| Échéance impayée | Statut « échéance impayée », puis suspension de l'accès après le délai de grâce |
| Paiement reçu après suspension | Abonnement et accès réactivés automatiquement |
| Résiliation par le participant | Plus aucune échéance ; mandat révoqué ; accès jusqu'à la fin du trimestre payé |
| Candidature non retenue | Abonnement annulé ; remboursement intégral placé en file pour la comptabilité |
| Transaction restée en attente | Rapprochement automatique par `bin/cron.php` après 30 minutes ; abandon après 7 jours |

## Remboursements

1. Une demande est créée, soit automatiquement en cas de refus de candidature, soit par un utilisateur ayant le
   droit `billing.manage`.
2. La comptabilité (droit `billing.refund`) exécute le remboursement **dans l'espace marchand du prestataire**,
   puis l'enregistre dans **Remboursements** avec la référence fournie.
3. La transaction et la facture passent en « remboursé » une fois le montant total restitué.

## Environnement de démonstration (`PAYMENT_PROVIDER=sandbox`)

`SandboxGateway` sert uniquement aux démonstrations et aux tests.

- Il est **refusé si `APP_ENV=production`** : l'exception est levée dès sa construction.
- Toute transaction est marquée `is_test = 1` et signalée « Test » dans l'espace participant, l'administration,
  les factures (tampon « Test, sans valeur ») et les rapports. Elle est exclue par défaut des montants affichés.
- La page `/paiement/test/<référence>` permet d'accepter, de refuser ou d'annuler. Elle émet une notification
  signée traitée par le même code que la production.
- Il émule des mandats pour « Carte » et « Orange Money » seulement, afin de pouvoir démontrer les deux parcours :
  prélèvement autorisé et paiement manuel.
- `SANDBOX_RECURRING_OUTCOME=decline` permet de répéter un échec de prélèvement.
