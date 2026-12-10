<?php
// Paramètres de connexion à MySQL (à adapter : XAMPP/WAMP => root sans mot de passe)
define('DB_HOST', getenv('EC_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('EC_DB_NAME') ?: 'etat_civil');
define('DB_USER', getenv('EC_DB_USER') ?: 'root');
define('DB_PASS', getenv('EC_DB_PASS') !== false ? getenv('EC_DB_PASS') : '');

// false : tout le monde accède à l'application sans identifiant ni mot de passe.
// true  : la page de connexion (login.php) est exigée avant toute page.
// La variable d'environnement EC_CONNEXION_OBLIGATOIRE=1 l'active sans modifier ce fichier.
define('CONNEXION_OBLIGATOIRE', getenv('EC_CONNEXION_OBLIGATOIRE') === '1' ? true : false);

define('APP_TITLE', 'État civil — Gestion des actes');
