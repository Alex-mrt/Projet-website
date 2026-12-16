<?php
// =====================================================================
//  CONFIGURATION DU SITE — C'EST ICI QUE TU METS TES IDENTIFIANTS
// =====================================================================
//
//  Chaque valeur peut venir d'une variable d'environnement (recommandé en
//  production) OU être écrite directement à la place du texte '...'.
//
//  ATTENTION : si tu écris tes vrais mots de passe dans ce fichier,
//  ne le pousse PAS sur un dépôt GitHub public.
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
define('DOMAINES_AUTORISES', ['isen-ouest.yncrea.fr', 'gmail.com']);


// ---------- E-MAILS DE CONFIRMATION ----------
// MAIL_METHODE :
//   'resend' → API Resend
//   'smtp'   → serveur SMTP (Gmail, Outlook, Brevo, OVH, etc.)
//   'mail'   → fonction mail() de PHP (marche seulement si ton hébergeur l'autorise)
define('MAIL_METHODE',  getenv('MAIL_METHODE')  ?: 'smtp');
define('MAIL_EXPEDITEUR', getenv('MAIL_EXPEDITEUR') ?: 'bureaudesarts3@gmail.com');
define('MAIL_NOM',      'Bureau des Arts');
define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: '');

define('SMTP_HOTE',     getenv('SMTP_HOTE')     ?: 'smtp.gmail.com');
define('SMTP_PORT',     getenv('SMTP_PORT')     ?: '587');
define('SMTP_USER',     getenv('SMTP_USER')     ?: 'bureaudesarts3@gmail.com');
define('SMTP_PASS',     getenv('SMTP_PASS')     ?: 'dpbm iraq vnfx xmyt');


// ---------- SESSIONS ----------
// Durée de la connexion "se souvenir de moi". Chaque visite remet le compteur à 30 jours.
define('DUREE_TOKEN_JOURS', 30);

// Durée de validité du lien de confirmation envoyé par e-mail.
define('DUREE_LIEN_CONFIRMATION_HEURES', 24);

// Anti-bruteforce : nombre d'essais de connexion ratés autorisés en 15 minutes.
define('MAX_ESSAIS_CONNEXION', 5);


// ---------- MODE DÉVELOPPEMENT ----------
// true  = affiche les erreurs PHP (pratique pendant que tu construis le site)
// false = à mettre en production pour ne rien révéler aux visiteurs
define('MODE_DEV', true);
