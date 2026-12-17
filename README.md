# AGIEC : Gestion des inscriptions · Université Adventiste Cosendai

Application PHP + MySQL : une page (un fichier) par fonctionnalité du cahier des charges.

## Installation (XAMPP, WAMP, Laragon ou hébergement Apache)

1. Copier le dossier `agiec/` dans `htdocs/` (XAMPP) ou `www/` (WAMP / Laragon).
2. Importer la base : phpMyAdmin > Importer > `sql/agiec.sql`
   (ou `mysql -u root -p < sql/agiec.sql`). Le script crée la base `agiec`.
3. Ouvrir `config/config.php` et vérifier `DB_USER` / `DB_PASS` (par défaut : `root`, mot de passe vide).
4. Vérifier que le dossier `uploads/` est accessible en écriture par le serveur web.
5. Ouvrir http://localhost/agiec/

Prérequis : PHP 8.1 ou plus, extensions `pdo_mysql`, `mbstring`, `fileinfo` (actives par défaut dans XAMPP).

## Comptes de démonstration (mot de passe : `Uac@2026`)

| Rôle | E-mail |
|---|---|
| Étudiant | etudiant@uac.test |
| Agent de comptabilité | comptable@uac.test |
| Agent de scolarité | scolarite@uac.test |
| Recteur | recteur@uac.test |
| Administrateur système | admin@uac.test |

À changer ou à supprimer avant toute mise en service réelle (page Administration).

## Fichiers et fonctionnalités

| Fichier | Fonctionnalité | Acteur |
|---|---|---|
| `creer_compte.php` | BF-01 Création de compte | Visiteur / étudiant |
| `connexion.php`, `deconnexion.php` | BF-02 Connexion | Tous |
| `inscription.php` | BF-03 Inscription (ouverture du dossier) | Étudiant |
| `depot_dossier.php` | BF-04 Dépôt des pièces et soumission | Étudiant |
| `paiement.php` | Déclaration du paiement (étape 6 du processus) | Étudiant |
| `verification_dossiers.php` | BF-05 Vérification des pièces | Agent de scolarité |
| `suivi_inscription.php` | BF-06 Suivi de l'inscription | Étudiant, Recteur |
| `verification_paiements.php` | BF-07 Vérification des paiements | Agent de comptabilité |
| `validation_dossiers.php` | BF-08 Validation / rejet / corrections | Agent de scolarité |
| `modifier_inscription.php` | BF-09 Modification de l'inscription | Étudiant |
| `admin_modification.php` | BF-10 Comptes, accès, filières | Administrateur |
| `telecharger_piece.php` | Téléchargement contrôlé des pièces | Étudiant, scolarité |
| `config/`, `includes/` | Configuration, fonctions, en-tête (menu par rôle), pied de page | |
| `assets/css/style.css` | Feuille de style commune | |
| `sql/agiec.sql` | Base de données et données de départ | |

## Parcours d'un dossier

`brouillon` > `soumis` > `paiement_confirme` > `en_examen` > `valide`
avec les sorties `correction_demandee` (l'étudiant corrige puis renvoie) et `rejete`.
Chaque changement de statut est enregistré dans `historique_statuts` (RG-11, BNF-09).

## Règles de gestion appliquées

RG-01 à RG-12 sont codées côté serveur : e-mail unique, champs et filière obligatoires, pièces obligatoires,
paiement vérifié avant la scolarité, rôles stricts (comptable / scolarité), dossier incomplet ou non conforme non validable,
statut consultable, historique des changements, données accessibles seulement aux utilisateurs autorisés.

## Points à adapter

- Les **filières, les frais et la liste des pièces** de `sql/agiec.sql` sont des exemples : remplacez-les
  (page Administration > Filières et frais, ou directement dans le script SQL).
- Les `.htaccess` ferment `config/`, `includes/`, `sql/` et `uploads/` (Apache). Avec Nginx, reproduire ces règles.
- En production : activer HTTPS et changer les mots de passe de démonstration.
