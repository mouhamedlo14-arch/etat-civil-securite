<?php
/**
 * Authentification — VERSION VOLONTAIREMENT VULNÉRABLE (projet de cybersécurité).
 * Chaque faille est marquée « VULNÉRABLE (Vx) ». À corriger par l'équipe après le projet.
 * La version sécurisée d'origine est conservée dans app_securisee_reference/.
 * Usage pédagogique en local uniquement : ne jamais mettre en ligne.
 */
require_once __DIR__ . '/db.php';

// VULNÉRABLE (V6) : les erreurs PHP et SQL s'affichent à l'écran (chemins, requêtes, structure de la base).
ini_set('display_errors', '1');
error_reporting(E_ALL);
// VULNÉRABLE (V6) : en-tête X-Powered-By laissé (version de PHP visible) et aucun en-tête de sécurité
// (pas de X-Frame-Options, X-Content-Type-Options, Referrer-Policy).

// VULNÉRABLE (V2) : cookie de session par défaut (PHPSESSID) lisible par JavaScript (pas HttpOnly),
// sans SameSite, et la session n'expire jamais par inactivité.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** Utilisateur connecté (tableau) ou null. */
function utilisateur(): ?array
{
    if (!CONNEXION_OBLIGATOIRE) {
        return ['id' => 0, 'login' => '', 'nom' => 'Accès libre', 'role' => 'PUBLIC', 'matricule' => null];
    }
    return $_SESSION['utilisateur'] ?? null;
}

function est_admin(): bool
{
    return (utilisateur()['role'] ?? '') === 'ADMIN';
}

// VULNÉRABLE (V5) : aucun jeton anti-CSRF. Les formulaires n'en contiennent pas
// et n'importe quel site peut envoyer un formulaire à la place d'un officier connecté.
function csrf_champ(): string
{
    return '';
}

function csrf_valide(): bool
{
    return true;
}

/** Adresse de retour après connexion (chemin local uniquement). */
function retour_sur(?string $url): string
{
    $url = (string)$url;
    if ($url === '' || !preg_match('#^/[^/\\\\]#', $url) || preg_match('#[\r\n]#', $url)) return 'index.php';
    return $url;
}

/** Vérifie les identifiants. Renvoie l'utilisateur, ou une chaîne d'erreur. */
function connecter(string $login, string $mdp)
{
    // VULNÉRABLE (V1/V2) : la requête est construite en collant la saisie.
    //   Identifiant « admin' -- » (avec un espace final) : connexion sans connaître le mot de passe.
    // VULNÉRABLE (V2) : le mot de passe est stocké et comparé EN CLAIR (pas de password_hash/password_verify).
    $u = sql("SELECT u.*, o.id_bureau FROM UTILISATEUR u LEFT JOIN OFFICIER o ON o.matricule = u.matricule
              WHERE u.login = '$login' AND u.mot_de_passe = '$mdp'")->fetch();

    if (!$u) {
        // VULNÉRABLE (V2) : deux messages différents, on devine quels comptes existent.
        // VULNÉRABLE (V2) : aucune limite d'essais, la force brute est possible sans blocage.
        $existe = sql("SELECT 1 FROM UTILISATEUR WHERE login = '$login'")->fetchColumn();
        return $existe ? 'Mot de passe incorrect pour ce compte.' : 'Ce compte n\'existe pas.';
    }

    sql("UPDATE UTILISATEUR SET derniere_connexion = NOW() WHERE id_utilisateur = " . $u['id_utilisateur']);

    // VULNÉRABLE (V2) : l'identifiant de session n'est pas renouvelé (pas de session_regenerate_id) :
    // fixation de session possible.
    $_SESSION['utilisateur'] = [
        'id'        => (int)$u['id_utilisateur'],
        'login'     => $u['login'],
        'nom'       => $u['nom_complet'],
        'role'      => $u['role'],
        'matricule' => $u['matricule'],
        'precedente_connexion' => $u['derniere_connexion'],
    ];
    return $_SESSION['utilisateur'];
}

function deconnecter(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Redirige vers la page de connexion si personne n'est connecté. */
function exiger_connexion(): void
{
    if (!CONNEXION_OBLIGATOIRE) return;
    if (!utilisateur()) {
        header('Location: login.php?retour=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    // VULNÉRABLE (V5) : aucun contrôle de jeton sur les formulaires POST.
}

// VULNÉRABLE (V4) : les pages qui définissent PAGE_PUBLIQUE (extrait, attestation, liste)
// sont accessibles sans connexion.
if (!defined('PAGE_PUBLIQUE')) {
    exiger_connexion();
}
