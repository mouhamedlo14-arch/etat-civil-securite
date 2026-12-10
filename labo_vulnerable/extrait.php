<?php
require __DIR__ . '/inc.php';
// VULNÉRABLE (V4) : aucune vérification de connexion ni de droit.
// N'importe qui peut lire n'importe quel acte en changeant ?num= dans l'adresse (IDOR).
$num = $_GET['num'] ?? '1';
haut('Extrait d\'acte de naissance n° ' . $num);

$a = sql("SELECT an.*, CONCAT(d.prenom_declarant,' ',d.nom_declarant) AS declarant, d.num_piece_identite, d.tel_declarant
          FROM ACTE_NAISSANCE an JOIN DECLARANT d ON d.id_declarant = an.id_declarant
          WHERE an.num_acte_naissance = $num");          // VULNÉRABLE (V1) : valeur non convertie en entier
if (!$a) { echo '<p class="msg">Acte introuvable.</p>'; bas(); exit; }
$a = $a[0];
?>
<table>
  <tr><th>Enfant</th><td><?= $a['prenom_enfant'] . ' ' . $a['nom_enfant'] ?> (<?= $a['sexe'] ?>)</td></tr>
  <tr><th>Né(e) le</th><td><?= $a['date_naissance'] ?> à <?= $a['heure_naissance'] ?></td></tr>
  <tr><th>Père</th><td><?= $a['prenom_pere'] . ' ' . $a['nom_pere'] ?></td></tr>
  <tr><th>Mère</th><td><?= $a['prenom_mere'] . ' ' . $a['nom_mere'] ?></td></tr>
  <tr><th>Déclarant</th><td><?= $a['declarant'] ?> — pièce n° <?= $a['num_piece_identite'] ?> — tél. <?= $a['tel_declarant'] ?></td></tr>
</table>
<p><a href="extrait.php?num=<?= (int)$num + 1 ?>">Acte suivant →</a></p>
<?php bas();
