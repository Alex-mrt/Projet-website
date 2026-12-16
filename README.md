# Projet-website

Site de réservation du Bureau des Arts. Les élèves peuvent consulter les cours
et séances de pratique, créer un compte confirmé par e-mail et réserver une
place. Les administrateurs gèrent les créneaux depuis le site.

## Prérequis

- PHP 8.1 ou plus récent.
- L'extension PHP PDO MySQL.
- Une base MySQL ou MariaDB.
- Un serveur web configuré pour PHP. Le fichier `.htaccess` nécessite Apache.
- Un compte Gmail avec la validation en deux étapes et un mot de passe
  d'application pour envoyer les e-mails.

Le projet n'utilise pas Composer ni de bibliothèque externe.

## Installation et configuration

1. Configure la base dans `config/config.php` avec les informations fournies
   par InfinityFree : `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASS`.
   Les variables d'environnement correspondantes sont prioritaires sur les
   valeurs de repli du fichier.
2. Configure `APP_URL` avec l'adresse publique du site, sans slash final.
   Cette adresse sert à construire le lien de confirmation par e-mail.
3. Configure l'envoi Gmail : `SMTP_HOTE` (`smtp.gmail.com`), `SMTP_PORT`
   (`587`), `SMTP_USER`, `SMTP_PASS` et `MAIL_EXPEDITEUR`. `SMTP_PASS` doit
   être un mot de passe d'application Google, pas le mot de passe habituel du
   compte.
4. Pour une base neuve, importe `database/schema.sql` dans phpMyAdmin.
   Le schéma crée les tables mais n'ajoute aucun créneau de démonstration.
5. Pour une base déjà existante, ne réimporte pas le schéma à l'aveugle :
   `CREATE TABLE IF NOT EXISTS` ne modifie pas les tables déjà créées. Vérifie
   notamment que `utilisateurs` possède la colonne `role` et que la table
   `creneaux` existe. Ce dépôt ne contient pas de fichier de migration.
6. Déploie les fichiers sur l'hébergement. Depuis la racine du projet, un
   serveur PHP local peut être lancé avec `php -S 127.0.0.1:8000`.

Les identifiants de base de données et de messagerie ne doivent pas être
publiés dans un dépôt public. Pour les environnements de production, préfère
les variables d'environnement lorsqu'elles sont disponibles. `index.php`
désactive l'affichage des erreurs PHP aux visiteurs.

## Utilisation du site

### Élèves

1. Créer un compte avec une adresse se terminant par `@isen-ouest.yncrea.fr`.
2. Cliquer sur le lien reçu par e-mail pour activer le compte. Sans cette
   confirmation, la connexion et les réservations ne sont pas autorisées.
3. Consulter le planning, choisir un créneau disponible et indiquer sa classe.
   Pour une séance de pratique libre, choisir aussi un instrument.
4. Gérer ou annuler ses réservations depuis « Mon compte ».

Un lien de confirmation expire après 24 heures. La connexion persistante dure
30 jours et est prolongée lors des visites. Après cinq échecs de connexion
dans la fenêtre prévue, le site impose une attente de 15 minutes.

### Administrateurs

1. Créer un compte élève et confirmer son adresse.
2. Dans phpMyAdmin, donner le rôle administrateur au compte confirmé :

   ```sql
   UPDATE utilisateurs
   SET role = 'admin'
   WHERE email = 'prenom.nom@isen-ouest.yncrea.fr'
     AND verifie_le IS NOT NULL;
   ```

3. Se connecter puis ouvrir « Administration ».
4. Ajouter un créneau en choisissant son type, sa date, son heure, son
   organisateur et sa capacité. Les noms d'organisateur sont saisis librement ;
   il n'y a pas de liste fixe de professeurs ou de jours.
5. Consulter les inscrits ou supprimer un créneau. La suppression retire
   également les réservations associées.

## Organisation des fichiers

### Racine du projet

- `index.php` — point d'entrée de toutes les pages. Charge la configuration,
  les modèles et les contrôleurs, démarre la session, traite les requêtes,
  vérifie l'accès aux pages et inclut l'en-tête, la page demandée et le pied de
  page.
- `.htaccess` — désactive l'affichage du contenu des dossiers et bloque
  l'accès web direct aux fichiers internes ainsi qu'aux fichiers cachés.
- `.gitignore` — indique à Git les éléments locaux à ne pas suivre, notamment
  les fichiers `.env*` et `.vercel`.
- `README.md` — guide d'installation, d'utilisation et description des
  fichiers du projet.
- `LICENSE` — conditions de réutilisation du projet (licence MIT).

### `config/`

- `config/config.php` — paramètres de connexion MySQL, URL du site, domaine
  e-mail autorisé, configuration SMTP Gmail et durées/limites de sécurité.
  Les variables d'environnement correspondantes remplacent les valeurs de
  repli.

### `controllers/`

- `controllers/controllers.php` — fonctions générales et traitement des
  formulaires : sessions, CSRF, inscription, connexion, confirmation
  d'adresse, réservation et annulation.
- `controllers/admin.php` — vérifie le rôle administrateur et traite l'ajout
  ou la suppression des créneaux.
- `controllers/mail.php` — construit les e-mails et les envoie au serveur
  SMTP configuré.

### `models/`

- `models/models.php` — connexion PDO à MySQL et requêtes de lecture/écriture
  pour les utilisateurs, jetons, réservations et créneaux.

### `data/`

- `data/creneaux.php` — liste des instruments proposés pour la pratique libre
  et fonction qui formate les dates en français. Les créneaux eux-mêmes sont
  stockés dans la base, pas dans ce fichier.

### `database/`

- `database/schema.sql` — structure initiale de la base : comptes, créneaux,
  confirmations e-mail, tokens de connexion, essais de connexion et
  réservations. Ce fichier ne contient pas de données de créneaux.

### `pages/`

Ces fichiers sont des vues PHP incluses par `index.php`. Ils affichent les
contenus et formulaires ; le traitement des actions se trouve dans
`controllers/`.

- `pages/home.php` — accueil et résumé des prochains créneaux.
- `pages/planning.php` — liste de tous les créneaux.
- `pages/cours.php` — liste filtrée des cours en groupe.
- `pages/pratique.php` — liste filtrée des séances de pratique libre.
- `pages/inscription.php` — détail d'un créneau et formulaire de réservation.
- `pages/confirmation.php` — récapitulatif d'une réservation réussie.
- `pages/connexion.php` — formulaire de connexion.
- `pages/creer-compte.php` — formulaire de création de compte.
- `pages/verifier.php` — information sur la confirmation e-mail et formulaire
  pour renvoyer le lien.
- `pages/compte.php` — profil, réservations personnelles et annulation.
- `pages/admin.php` — formulaire de gestion des créneaux et liste de leurs
  inscrits, réservée aux administrateurs.
- `pages/erreur-db.php` — page affichée lorsque la base de données est
  indisponible.

### `includes/`

- `includes/header.php` — début du document HTML, navigation, ressources
  CSS/JavaScript et messages temporaires.
- `includes/footer.php` — pied de page et fermeture du document HTML.
- `includes/liste.php` — affichage réutilisable des créneaux, filtré selon le
  type demandé par la page qui l'inclut.

### `assets/`

- `assets/css/style.css` — styles, couleurs, mise en page responsive et états
  visuels du site.
- `assets/js/script.js` — menu mobile, animations, validation visuelle des
  formulaires et confirmation avant certaines actions.
- `assets/img/logo-bda.png` — logo utilisé dans l'en-tête, le pied de page et
  les pages d'authentification.
