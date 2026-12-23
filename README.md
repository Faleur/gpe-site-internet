# Site Officiel GPE Kinshasa (GPE New Look)
**Programme de formation en Gestion de la Politique Économique — Université de Kinshasa**

Site web institutionnel conçu selon le Guide d'intégration officiel (Kinshasa, Septembre 2026), développé en **JavaScript moderne**, déployé pour **WampServer**, et connecté à la base de données MySQL **`gpe_data`**.

---

## 🏛 Structure et fonctionnalités du site

1. **Charte graphique officielle (Section A)** :
   - Palette : Bleu nuit (`#0F1A6E` et `#0A1150`), Bleu roi (`#1C2FB5`), Jaune d'or (`#FFD60A`), Rouge institutionnel (`#C8161D`), Bleu très clair (`#E9EBFB`), Encre (`#12152E`).
   - Typographie officielle : **Sora** (Titres, chiffres, boutons) et **Source Sans 3** (Textes courants et formulaires).
   - Motif identitaire aux trois carrés (bleu, jaune, rouge).
   - Disposition "Mobile First", conteneur centré de 1200 px, boutons pastilles de 52 px de haut.

2. **Arborescence complète (10 pages conformes à la Section B)** :
   - **Accueil** : Héros, Inscriptions en cours, Chiffres clés (30 ans), 4 Fonctions, 10 Parcours, Pour qui ?, 4 Masterclass vidéo, Réseau des anciens, Actualités, Soutiens historiques, FAQ avec accordéon, Lettre d'information.
   - **Le GPE** : Histoire (frise chronologique 1994 - 2026), Vision 2035, Mission & 5 valeurs, 5 ruptures stratégiques, Gouvernance (4 organes & ISO 21001), Mot du Directeur (Professeur André BONA KABAMBA).
   - **Formations** : Master LMD en 2 ans (M1 socle commun 60 crédits, M2 spécialisation 60 crédits), Grille détaillée des 10 parcours, 10 Certificats exécutifs de 3 à 10 jours, Pédagogie de l'action, École doctorale 2030-2031.
   - **10 Fiches Parcours dédiées (P1 à P10)** :
     - P1 : Gestion de la politique économique
     - P2 : Finances publiques et gestion budgétaire par programme
     - P3 : Passation des marchés publics
     - P4 : Partenariats public-privé (PPP) et infrastructures
     - P5 : Économie de l'énergie et des grands projets
     - P6 : Économie des transports, logistique et corridors
     - P7 : Numérique, IA et transformation de l'administration publique
     - P8 : Économie minière, minerais critiques et industrialisation
     - P9 : Gouvernance économique environnementale
     - P10 : Intelligence économique et ingénierie financière
     *Chaque fiche détaille les 4 compétences clés, les modules et crédits du Semestre 3 (30 crédits), les débouchés réels et la navigation vers les 9 autres parcours.*
   - **Admissions** : Candidater en 4 étapes, Calendrier 2027 & profils, Frais, bourses et passerelle DESS.
   - **Recherche & Innovation** : 7 Laboratoires thématiques, Incubateur de politiques publiques et d'entreprises, 3 Premières publications avec alertes.
   - **Partenaires** : 4 façons de s'associer, les 3 cercles de partenaires (visuel interactif), Charte du partenariat, Table ronde 2027.
   - **Alumni** : Carte et drapeaux des 15 pays d'Afrique représentés, 3 façons de s'engager, formulaire officiel de recensement des anciens connecté à MySQL.
   - **Actualités** : À la une (Installation de la nouvelle direction le 21 septembre 2026) avec lecteur modal d'article, flux d'actualités et événements.
   - **Contact** : Formulaire orienté vers les 4 services (`admission@`, `direction@`, `secretariat@`, `communication@`) + Plan interactif OpenStreetMap du Campus de Mont-Amba.
   - **Espace Candidat** : Dossier de pré-candidature interactif générant un numéro officiel (ex: `GPE-2027-0042`) relié à la base `gpe_data`.
   - **Console WAMP / Admin (`#/admin`)** : Vérification en direct de la connexion MySQL, visualiseur des candidatures et bouton d'installation/réinitialisation de la base en 1 clic.

3. **Bilinguisme intégral Français / Anglais (Section C)** :
   - Commutateur instantané `FR | EN` dans la barre supérieure, l'en-tête et le menu mobile.
   - Dictionnaire bilingue conforme aux spécifications C4 et C5 du guide.

4. **Chatbot Intelligent "Assistant GPE" (Section D)** :
   - Bouton rond flottant de 56 px bleu roi en bas à droite avec bulle d'appel « Une question ? ».
   - Fenêtre de chat 380 × 600 px (adaptative mobile).
   - Scénarios types intégrés :
     - Aiguillage pour cadres de ministères (ex: Ministère du Budget -> Parcours 2 & 3).
     - Titulaires de l'ancien DESS GPE (Passerelle crédits & VAE).
     - Grille des frais 2027 et bourses.
     - Formations d'entreprises aux marchés publics.
     - Bilinguisme et cours en anglais.
     - Mise en relation avec le secrétariat ou appel direct.
   - Historisation des échanges dans la table `chatbot_logs`.

---

## 🚀 Mise en service avec WampServer

### 1. Démarrer WampServer
- Lancez **WampServer** depuis le menu Démarrer de Windows.
- Vérifiez que l'icône WAMP dans la barre des tâches devient **verte** (Apache et MySQL démarrés).

### 2. Accéder au site
Ouvrez votre navigateur web et rendez-vous sur :
```
http://localhost/gpe_kinshasa/
```

### 3. Initialiser la base de données `gpe_data`
Vous avez **3 méthodes simples** :
- **Méthode 1 (Automatique via le site)** : Rendez-vous sur `http://localhost/gpe_kinshasa/#/admin` et cliquez sur **« Initialiser / Réinstaller gpe_data »**.
- **Méthode 2 (Via l'URL d'installation)** : Ouvrez `http://localhost/gpe_kinshasa/api/install.php` dans votre navigateur.
- **Méthode 3 (Via phpMyAdmin)** : 
  1. Ouvrez `http://localhost/phpmyadmin/`
  2. Cliquez sur l'onglet **Importer**
  3. Sélectionnez le fichier `C:\wamp64\www\gpe_kinshasa\sql\gpe_data.sql` et validez.

