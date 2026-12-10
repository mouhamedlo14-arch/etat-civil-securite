<?php
require __DIR__ . '/inc.php';
haut('Recherche d\'un acte de naissance');

$r = $_GET['r'] ?? '';
?>
<form method="get">
  <label>Nom de l'enfant<input name="r" value="<?= $r /* VULNÉRABLE (V3) : non échappé */ ?>"></label>
  <button>Rechercher</button>
</form>
<?php
if ($r !== '') {
    // VULNÉRABLE (V3) : XSS réfléchi, le texte est réaffiché tel quel
    echo "<p>Résultats pour : <b>$r</b></p>";

    // VULNÉRABLE (V1) : injection SQL, la saisie est collée dans la requête
    $lignes = sql("SELECT num_acte_naissance, prenom_enfant, nom_enfant, date_naissance
                   FROM ACTE_NAISSANCE WHERE nom_enfant LIKE '%$r%' ORDER BY nom_enfant");

    echo '<table><tr><th>N°</th><th>Prénom</th><th>Nom</th><th>Né(e) le</th></tr>';
    foreach ($lignes as $l) {
        echo '<tr><td>' . $l['num_acte_naissance'] . '</td><td>' . $l['prenom_enfant'] . '</td><td>'
           . $l['nom_enfant'] . '</td><td>' . $l['date_naissance'] . '</td></tr>';
    }
    echo '</table><p><small>' . count($lignes) . ' ligne(s)</small></p>';
}
bas();
