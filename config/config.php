<?php
// =====================================================================
//  CONFIGURATION DU SITE — C'EST ICI QUE TU METS TES IDENTIFIANTS
// =====================================================================
//
// Les secrets doivent être fournis via l'environnement, jamais ajoutés au dépôt.
// =====================================================================


// ---------- BASE DE DONNÉES MYSQL ----------
define('DB_HOST', getenv('DB_HOST') ?: 'sql110.infinityfree.com');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'if0_43707234_BDA');
define('DB_USER', getenv('DB_USER') ?: 'if0_43707234');
define('DB_PASS', getenv('DB_PASS') ?: 'aQA1cIFul5Os3m5');//mdp vpannel


// ---------- ADRESSE DU SITE ----------
// URL complète du site, SANS slash à la fin. Sert à construire le lien de
// confirmation envoyé par e-mail.
define('APP_URL', getenv('APP_URL') ?: 'https://bureaudesarts.site.je');


// ---------- RESTRICTION DES ADRESSES ----------
// Domaines autorisés pour la création d'un compte.
define('DOMAINE_AUTORISE', 'isen-ouest.yncrea.fr');
define('DOMAINES_AUTORISES', ['isen-ouest.yncrea.fr']);


// ---------- E-MAILS DE CONFIRMATION (SMTP Gmail) ----------
define('MAIL_EXPEDITEUR', getenv('MAIL_EXPEDITEUR') ?: 'bureaudesarts3@gmail.com');
define('MAIL_NOM',      'Bureau des Arts');

define('SMTP_HOTE',     getenv('SMTP_HOTE')     ?: 'smtp.gmail.com');
define('SMTP_PORT',     getenv('SMTP_PORT')     ?: '587');
define('SMTP_USER',     getenv('SMTP_USER')     ?: 'bureaudesarts3@gmail.com');
// Avec la validation en deux étapes Google, utiliser un mot de passe d'application.
define('SMTP_PASS',     getenv('SMTP_PASS')     ?: '');


// ---------- SESSIONS ----------
// Durée de la connexion "se souvenir de moi". Chaque visite remet le compteur à 30 jours.
define('DUREE_TOKEN_JOURS', 30);

// Durée de validité du lien de confirmation envoyé par e-mail.
define('DUREE_LIEN_CONFIRMATION_HEURES', 24);

// Anti-bruteforce : nombre d'essais de connexion ratés autorisés en 15 minutes.
define('MAX_ESSAIS_CONNEXION', 5);
