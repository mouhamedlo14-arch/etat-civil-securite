<?php
/**
 * Authentification de l'espace d'administration.
 * Chaque page protégée commence par : require_once __DIR__ . '/inc/auth.php';
 * Les pages publiques (connexion) définissent PAGE_PUBLIQUE avant de l'inclure.
 */
require_once __DIR__ . '/db.php';

// Pas de détails techniques (chemins, requêtes SQL) à l'écran : ils vont dans le journal du serveur.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// En-têtes de sécurité : pas d'affichage dans une iframe d'un autre site (clickjacking),
// pas de devinette du type de fichier, pas de fuite de l'adresse vers d'autres sites, version PHP masquée.
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

const SESSION_INACTIVITE = 1800;   // déconnexion après 30 min sans activité
const MAX_ECHECS         = 5;      // tentatives de connexion avant blocage
const DUREE_BLOCAGE      = 300;    // blocage de 5 min

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('ETATCIVIL');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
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

/** Jeton anti-CSRF de la session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

/** Champ caché à placer dans chaque formulaire POST. */
function csrf_champ(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_valide(): bool
{
    return is_string($_POST['_csrf'] ?? null) && hash_equals(csrf_token(), $_POST['_csrf']);
}

/** Adresse de retour sûre (chemin local uniquement, pas de redirection vers un autre site). */
function retour_sur(?string $url): string
{
    $url = (string)$url;
    if ($url === '' || !preg_match('#^/[^/\\\\]#', $url) || preg_match('#[\r\n]#', $url)) return 'index.php';
    return $url;
}

/**
 * Vérifie les identifiants. Renvoie l'utilisateur, ou une chaîne d'erreur.
 * Les échecs sont comptés par session pour freiner les essais en série.
 */
function connecter(string $login, string $mdp)
{
    $bloque = ($_SESSION['bloque_jusqua'] ?? 0) - time();
    if ($bloque > 0) {
        return 'Trop de tentatives. Réessayez dans ' . ceil($bloque / 60) . ' min.';
    }

    $u = q('SELECT u.*, o.id_bureau FROM UTILISATEUR u LEFT JOIN OFFICIER o ON o.matricule = u.matricule
            WHERE u.login = ?', [trim($login)])->fetch();

    if (!$u || !password_verify($mdp, $u['mot_de_passe']) || !$u['actif']) {
        usleep(400000);
        $_SESSION['echecs'] = ($_SESSION['echecs'] ?? 0) + 1;
        if ($_SESSION['echecs'] >= MAX_ECHECS) {
            $_SESSION['bloque_jusqua'] = time() + DUREE_BLOCAGE;
            $_SESSION['echecs'] = 0;
            return 'Trop de tentatives. Compte temporairement bloqué pour 5 min.';
        }
        return ($u && !$u['actif'] && password_verify($mdp, $u['mot_de_passe']))
            ? 'Ce compte est désactivé. Contactez l\'administrateur.'
            : 'Identifiant ou mot de passe incorrect.';
    }

    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
        q('UPDATE UTILISATEUR SET mot_de_passe = ? WHERE id_utilisateur = ?',
          [password_hash($mdp, PASSWORD_DEFAULT), $u['id_utilisateur']]);
    }
    q('UPDATE UTILISATEUR SET derniere_connexion = NOW() WHERE id_utilisateur = ?', [$u['id_utilisateur']]);

    session_regenerate_id(true);
    unset($_SESSION['echecs'], $_SESSION['bloque_jusqua'], $_SESSION['csrf']);
    $_SESSION['utilisateur'] = [
        'id'        => (int)$u['id_utilisateur'],
        'login'     => $u['login'],
        'nom'       => $u['nom_complet'],
        'role'      => $u['role'],
        'matricule' => $u['matricule'],
        'precedente_connexion' => $u['derniere_connexion'],
    ];
    $_SESSION['activite'] = time();
    return $_SESSION['utilisateur'];
}

function deconnecter(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Redirige vers la page de connexion si personne n'est connecté (ou si la session a expiré). */
function exiger_connexion(): void
{
    if (!CONNEXION_OBLIGATOIRE) {
        // Accès libre : seul le jeton anti-CSRF des formulaires reste vérifié.
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valide()) {
            http_response_code(400);
            exit('Formulaire expiré ou invalide. Revenez en arrière, rechargez la page et recommencez.');
        }
        return;
    }
    if (utilisateur() && time() - ($_SESSION['activite'] ?? 0) > SESSION_INACTIVITE) {
        deconnecter();
        header('Location: login.php?expire=1');
        exit;
    }
    if (!utilisateur()) {
        header('Location: login.php?retour=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
    $_SESSION['activite'] = time();

    // Tout envoi de formulaire doit porter le jeton de la session.
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valide()) {
        http_response_code(400);
        exit('Formulaire expiré ou invalide. Revenez en arrière, rechargez la page et recommencez.');
    }
}

if (!defined('PAGE_PUBLIQUE')) {
    exiger_connexion();
}
