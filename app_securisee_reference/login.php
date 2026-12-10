<?php
define('PAGE_PUBLIQUE', true);
require_once __DIR__ . '/inc/auth.php';

$retour = retour_sur($_POST['retour'] ?? $_GET['retour'] ?? '');
if (!CONNEXION_OBLIGATOIRE || utilisateur()) {
    header('Location: ' . $retour);
    exit;
}

$erreur = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = (string)($_POST['login'] ?? '');
    if (!csrf_valide()) {
        $erreur = 'La page a expiré. Merci de vous reconnecter.';
    } elseif (trim($login) === '' || ($_POST['mdp'] ?? '') === '') {
        $erreur = 'Saisissez votre identifiant et votre mot de passe.';
    } else {
        $res = connecter($login, (string)$_POST['mdp']);
        if (is_array($res)) {
            header('Location: ' . $retour);
            exit;
        }
        $erreur = $res;
    }
}
$info = isset($_GET['expire']) ? 'Votre session a expiré après 30 minutes d\'inactivité.'
      : (isset($_GET['sortie']) ? 'Vous êtes déconnecté.' : '');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion — État civil</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth">
<div class="auth-wrap">
  <section class="auth-side">
    <div class="auth-brand">
      <span class="sb-logo"><svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/></svg></span>
      <span>État civil<small>Administration communale</small></span>
    </div>
    <div class="auth-pitch">
      <h2>Registres d'état civil, tenus avec rigueur.</h2>
      <p>Déclarations de naissance et de décès, registres annuels par centre, extraits et attestations prêts à imprimer.</p>
      <ul>
        <li>Accès réservé aux officiers habilités</li>
        <li>Numérotation des actes contrôlée par la base</li>
        <li>Traçabilité : chaque acte porte l'officier qui l'a dressé</li>
      </ul>
    </div>
    <p class="auth-legal">Projet SIMAC P12 — UNCHK 2025-2026</p>
  </section>

  <section class="auth-main">
    <form method="post" class="auth-card" novalidate>
      <h1>Connexion</h1>
      <p class="lead">Identifiez-vous pour accéder à l'espace d'administration.</p>

      <?php if ($erreur): ?><div class="alert error" role="alert"><?= e($erreur) ?></div><?php endif; ?>
      <?php if ($info && !$erreur): ?><div class="alert ok"><?= e($info) ?></div><?php endif; ?>

      <?= csrf_champ() ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">

      <label class="field">Identifiant
        <input name="login" value="<?= e($login) ?>" autocomplete="username" autocapitalize="none" required autofocus>
      </label>
      <label class="field">Mot de passe
        <span class="pwd">
          <input type="password" name="mdp" id="mdp" autocomplete="current-password" required>
          <button type="button" class="pwd-toggle" onclick="var i=document.getElementById('mdp');var v=i.type==='password';i.type=v?'text':'password';this.textContent=v?'Masquer':'Afficher';">Afficher</button>
        </span>
      </label>

      <button class="btn block" type="submit">Se connecter</button>
      <p class="hint center">Mot de passe oublié ? Adressez-vous à l'administrateur de la commune.</p>
    </form>
  </section>
</div>
</body>
</html>
