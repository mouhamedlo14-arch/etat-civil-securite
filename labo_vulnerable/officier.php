<?php
require __DIR__ . '/inc.php';

// VULNÉRABLE (V4) : page d'administration sans contrôle de connexion.
// VULNÉRABLE (V5) : modification acceptée sans jeton anti-CSRF.
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mat = $_POST['matricule'] ?? '';
    $nom = $_POST['nom'] ?? '';
    db()->exec("UPDATE OFFICIER SET nom_officier = '$nom' WHERE matricule = '$mat'");   // V1 aussi
    $message = "Officier $mat modifié.";
}

haut('Gestion des officiers');
if ($message) echo '<p class="msg ok">' . $message . '</p>';
?>
<form method="post">
  <label>Matricule<input name="matricule" value="OEC-1001"></label>
  <label>Nouveau nom<input name="nom"></label>
  <button>Modifier</button>
</form>
<table><tr><th>Matricule</th><th>Nom</th><th>Prénom</th></tr>
<?php foreach (sql('SELECT matricule, nom_officier, prenom_officier FROM OFFICIER ORDER BY matricule') as $o): ?>
  <tr><td><?= $o['matricule'] ?></td><td><?= $o['nom_officier'] ?></td><td><?= $o['prenom_officier'] ?></td></tr>
<?php endforeach; ?>
</table>
<?php bas();
