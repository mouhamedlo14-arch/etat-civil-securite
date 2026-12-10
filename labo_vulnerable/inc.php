<?php
/*
 * LABORATOIRE VOLONTAIREMENT VULNÉRABLE — projet de cybersécurité (UNCHK).
 * Chaque faille est marquée « VULNÉRABLE (Vx) ». La version corrigée est le dossier ../app.
 * À lancer uniquement en local : php -S 127.0.0.1:8081 -t labo_vulnerable
 */
session_start();                                    // VULNÉRABLE (V2) : cookie de session sans HttpOnly/SameSite

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        // VULNÉRABLE (V6) : compte root sans mot de passe
        $pdo = new PDO('mysql:host=127.0.0.1;dbname=etat_civil_labo;charset=utf8mb4', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

/** VULNÉRABLE (V6) : l'erreur SQL complète (requête comprise) est montrée à l'utilisateur. */
function sql(string $requete): array
{
    try {
        return db()->query($requete)->fetchAll();
    } catch (PDOException $e) {
        echo '<pre class="err">Erreur SQL : ' . $e->getMessage() . "\nRequête : " . $requete . '</pre>';
        return [];
    }
}

function haut(string $titre): void
{
    $u = $_SESSION['compte'] ?? null;
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>' . $titre . ' — Labo</title>'
       . '<link rel="stylesheet" href="labo.css"></head><body>'
       . '<div class="danger">LABORATOIRE VOLONTAIREMENT VULNÉRABLE — usage pédagogique en local uniquement</div>'
       . '<header><b>État civil</b> <small>version vulnérable</small><nav>'
       . '<a href="index.php">Accueil</a><a href="recherche.php">Recherche</a><a href="extrait.php?num=1">Extrait</a>'
       . '<a href="officier.php">Officiers</a>'
       . ($u ? '<span>Connecté : ' . $u['nom_complet'] . '</span><a href="logout.php">Sortir</a>' : '<a href="login.php">Connexion</a>')
       . '</nav></header><main><h1>' . $titre . '</h1>';
}

function bas(): void
{
    echo '</main></body></html>';
}
