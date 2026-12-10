<?php
require __DIR__ . '/inc.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'] ?? '';
    $mdp   = $_POST['mdp'] ?? '';

    // VULNÉRABLE (V2 + V1) : requête construite par concaténation,
    // mot de passe comparé en clair, aucune limite de tentatives.
    $comptes = sql("SELECT * FROM COMPTE WHERE login = '$login' AND mot_de_passe = '$mdp'");

    if ($comptes) {
        $_SESSION['compte'] = $comptes[0];          // VULNÉRABLE (V2) : pas de session_regenerate_id()
        header('Location: index.php');
        exit;
    }
    // VULNÉRABLE (V2) : le message révèle si l'identifiant existe (énumération des comptes)
    $existe = sql("SELECT 1 FROM COMPTE WHERE login = '$login'");
    $message = $existe ? 'Mot de passe incorrect pour ce compte.' : 'Ce compte n\'existe pas.';
}

haut('Connexion');
if ($message) echo '<p class="msg">' . $message . '</p>';
?>
<form method="post">
  <label>Identifiant<input name="login"></label>
  <label>Mot de passe<input type="password" name="mdp"></label>
  <button>Se connecter</button>
</form>
<?php bas();
