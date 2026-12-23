# Espace GPE

Back-office et espaces personnels (administration, professeurs, étudiants, candidats). PHP 8.1 ou plus et MySQL 8 ou MariaDB.

- `admin.php` : candidatures, messages, newsletters, étudiants, professeurs, cours, contenus du site, réglages.
- `cotes.php` : sessions, feuilles de cotes, jurys, résultats publiés. Règles de calcul : `inc/academique.php`.
- `memoires.php` : dépôt des sujets, directeurs, validation, recours. `imprimer.php` : bulletins, PV, fiches.
- `inc/schema.php` crée et met à jour la base à la première visite. Version dans la table `parametres`.

## Mise en ligne
1. Envoyer le site sur un hébergement PHP + MySQL (Netlify n'exécute pas PHP), avec HTTPS.
2. Créer une base vide, copier `inc/db.local.exemple.php` en `inc/db.local.php` et y mettre les accès. Ne jamais publier ce fichier.
3. Ouvrir `/espace/setup.php` et créer le compte administrateur.
4. Ne pas reprendre les comptes `@gpe.local`, réservés aux essais.
5. Vérifier l'adresse d'envoi et l'adresse du site dans Réglages, Paramètres.

## Cours en ligne payants

| Page | Rôle |
|---|---|
| `catalogue.php`, `cours.php` | Catalogue public et fiche d'un cours |
| `panier.php`, `paiement.php`, `commande.php` | Panier, paiement, confirmation |
| `paiement-test.php` | Faux prestataire, pour les essais seulement |
| `espace/mes-cours.php`, `espace/mes-commandes.php` | Cours achetés, commandes et reçus |
| `api/paiement.php` | Notifications du prestataire |
| Admin > Cours en ligne | Catalogue, leçons, commandes, avis |

Les prix et niveaux installés sont des **exemples**. Décochez « Prix d'exemple » dans chaque fiche quand le prix est confirmé : sans cela, le cours n'est pas vendu en production.

### Paiement en espèces (en attendant les paiements en ligne)
Seules les espèces sont ouvertes : la commande reste « En attente », le client règle au secrétariat avec la référence, puis un administrateur clique sur « Espèces reçues » dans la commande. Mobile Money et carte affichent « Disponible bientôt » et s'ouvrent seuls dès qu'un prestataire est choisi avec ses clés.

### Ouvrir les vrais paiements
1. Signer un contrat marchand RDC (CinetPay ou MaxiCash) et recevoir les clés.
2. Copier `espace/inc/paiement.local.exemple.php` en `espace/inc/paiement.local.php` sur le serveur et y mettre les clés. Ne jamais publier ce fichier.
3. Dans Admin > Paramètres : choisir le prestataire, rester en mode test et faire un achat avec un compte administrateur sur le site en ligne (https).
4. Passer en mode production. Les achats d'essai n'ouvrent alors plus aucun cours.

- CinetPay : un compte RDC encaisse en francs congolais, renseignez donc le taux USD / CDF. Le statut est redemandé à CinetPay avant d'ouvrir un cours.
- MaxiCash : ses retours ne sont pas signés. La commande passe « À vérifier » et un administrateur la valide.
- FreshPay : raccordement à écrire dès que sa documentation est remise avec le contrat.
- En mode test, seuls l'ordinateur local et les administrateurs peuvent payer. Les autres visiteurs sont invités à écrire au GPE.

### Application mobile
Le pied de page affiche « Bientôt disponible ». Dès que l'application existe, mettez son lien dans Admin > Paramètres.
