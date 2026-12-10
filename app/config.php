<?php
// Paramètres de connexion à MySQL (à adapter : XAMPP/WAMP => root sans mot de passe)
define('DB_HOST', getenv('EC_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('EC_DB_NAME') ?: 'etat_civil');
define('DB_USER', getenv('EC_DB_USER') ?: 'root');
define('DB_PASS', getenv('EC_DB_PASS') !== false ? getenv('EC_DB_PASS') : '');

// VERSION VOLONTAIREMENT VULNÉRABLE (projet de cybersécurité) : la connexion est demandée,
// mais elle est faible (voir inc/auth.php). Comptes : admin / admin, oec1001 / Officier@2026.
// EC_CONNEXION_OBLIGATOIRE=0 permet de revenir à l'accès libre sans modifier ce fichier.
// VULNÉRABLE (V6) : MySQL utilisé avec le compte root sans mot de passe (voir plus haut).
define('CONNEXION_OBLIGATOIRE', getenv('EC_CONNEXION_OBLIGATOIRE') === '0' ? false : true);

define('APP_TITLE', 'État civil — Gestion des actes');
