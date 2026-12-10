<?php
define('PAGE_PUBLIQUE', true);
require_once __DIR__ . '/inc/auth.php';

// Déconnexion uniquement par formulaire POST avec jeton (un simple lien externe ne peut pas déconnecter).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valide()) {
    deconnecter();
    header('Location: login.php?sortie=1');
    exit;
}
header('Location: ' . (utilisateur() ? 'index.php' : 'login.php'));
