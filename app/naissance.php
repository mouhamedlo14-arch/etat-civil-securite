<?php
$titre = 'Déclaration de naissance';
require_once __DIR__ . '/inc/auth.php';

$erreurs = [];
$v = $_POST + [
    'matricule' => '', 'date_enregistrement' => date('Y-m-d'),
    'nom_enfant' => '', 'prenom_enfant' => '', 'sexe' => '', 'date_naissance' => '', 'heure_naissance' => '',
    'code_pays' => 'SEN', 'ville' => '', 'id_etablissement' => '', 'nouvel_etab' => '', 'type_etab' => 'HOPITAL',
    'num_certificat' => '', 'date_certificat' => '',
    'nom_pere' => '', 'prenom_pere' => '', 'nom_mere' => '', 'prenom_mere' => '',
    'gp_pat' => '', 'gm_pat' => '', 'gp_mat' => '', 'gm_mat' => '',
    'qualite' => 'PERE', 'd_piece' => '', 'd_nom' => '', 'd_prenom' => '', 'd_adresse' => '', 'd_tel' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- Contrôles de saisie ---
    $obligatoires = [
        'matricule' => 'officier', 'date_enregistrement' => 'date d\'enregistrement',
        'nom_enfant' => 'nom de l\'enfant', 'prenom_enfant' => 'prénom de l\'enfant', 'sexe' => 'sexe',
        'date_naissance' => 'date de naissance', 'ville' => 'ville de naissance',
        'num_certificat' => 'n° du certificat', 'date_certificat' => 'date du certificat',
        'nom_mere' => 'nom de la mère', 'prenom_mere' => 'prénom de la mère',
        'd_piece' => 'pièce d\'identité du déclarant', 'd_nom' => 'nom du déclarant', 'd_prenom' => 'prénom du déclarant',
    ];
    foreach ($obligatoires as $champ => $libelle) {
        if (trim($v[$champ]) === '') $erreurs[] = "Le champ « $libelle » est obligatoire.";
    }
    if ($v['id_etablissement'] === '' && trim($v['nouvel_etab']) === '') {
        $erreurs[] = 'Indiquez l\'établissement qui a délivré le certificat de naissance.';
    }
    if ($v['date_naissance'] && $v['date_naissance'] > $v['date_enregistrement']) {
        $erreurs[] = 'La date de naissance ne peut pas être postérieure à la date d\'enregistrement.';
    }
    if ($v['qualite'] === 'PERE' && trim($v['nom_pere']) === '') {
        $erreurs[] = 'Le déclarant est le père : renseignez le nom du père.';
    }

    if (!$erreurs) {
        try {
            db()->beginTransaction();
            $off = q('SELECT id_bureau FROM OFFICIER WHERE matricule=?', [$v['matricule']])->fetch();
            if (!$off) throw new RuntimeException('Officier inconnu.');
            $annee = (int)substr($v['date_enregistrement'], 0, 4);
            $idRegistre = registre_pour('NAISSANCE', (int)$off['id_bureau'], $annee);
            $idVille = ville_pour($v['ville'], $v['code_pays']);

            $idEtab = (int)$v['id_etablissement'];
            if (!$idEtab) {
                q('INSERT INTO ETABLISSEMENT_SANTE (nom_etablissement, type_etablissement, id_ville) VALUES (?,?,?)',
                  [trim($v['nouvel_etab']), $v['type_etab'], $idVille]);
                $idEtab = (int)db()->lastInsertId();
            }
            $idDecl = declarant_pour(['piece' => $v['d_piece'], 'nom' => $v['d_nom'], 'prenom' => $v['d_prenom'],
                                      'adresse' => $v['d_adresse'], 'tel' => $v['d_tel']]);
            $n = fn($x) => trim($x) === '' ? null : trim($x);
            $N = fn($x) => trim($x) === '' ? null : mb_strtoupper(trim($x));

            q('INSERT INTO ACTE_NAISSANCE (date_enregistrement, nom_enfant, prenom_enfant, sexe, date_naissance,
                   heure_naissance, nom_pere, prenom_pere, nom_mere, prenom_mere, prenom_gp_paternel,
                   prenom_gm_paternelle, prenom_gp_maternel, prenom_gm_maternelle, num_certificat_naiss,
                   date_certificat_naiss, qualite_declarant, id_registre, matricule, id_declarant,
                   id_ville_naissance, id_etablissement)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $v['date_enregistrement'], $N($v['nom_enfant']), $n($v['prenom_enfant']), $v['sexe'],
                $v['date_naissance'], $n($v['heure_naissance']), $N($v['nom_pere']), $n($v['prenom_pere']),
                $N($v['nom_mere']), $n($v['prenom_mere']), $n($v['gp_pat']), $n($v['gm_pat']),
                $n($v['gp_mat']), $n($v['gm_mat']), trim($v['num_certificat']), $v['date_certificat'],
                $v['qualite'], $idRegistre, $v['matricule'], $idDecl, $idVille, $idEtab,
            ]);
            $num = (int)db()->lastInsertId();
            db()->commit();
            header('Location: extrait.php?num=' . $num . '&nouveau=1');
            exit;
        } catch (PDOException $ex) {
            db()->rollBack();
            $erreurs[] = message_erreur($ex);
        } catch (RuntimeException $ex) {
            db()->rollBack();
            $erreurs[] = $ex->getMessage();
        }
    }
}

$officiers = q('SELECT o.matricule, o.prenom_officier, o.nom_officier, b.nom_bureau
                FROM OFFICIER o JOIN BUREAU b ON b.id_bureau = o.id_bureau
                ORDER BY b.nom_bureau, o.nom_officier')->fetchAll();
$pays = q('SELECT code_pays, nom_pays FROM PAYS ORDER BY code_pays<>"SEN", nom_pays')->fetchAll();
$villes = q('SELECT nom_ville, code_pays FROM VILLE ORDER BY nom_ville')->fetchAll();
$etabs = q('SELECT e.id_etablissement, e.nom_etablissement, v.nom_ville, v.code_pays
            FROM ETABLISSEMENT_SANTE e JOIN VILLE v ON v.id_ville = e.id_ville
            ORDER BY v.code_pays<>"SEN", v.nom_ville, e.nom_etablissement')->fetchAll();

require __DIR__ . '/inc/header.php';
?>
<h1>Déclaration de naissance</h1>
<p class="lead">Le déclarant (père, mère ou tuteur) présente le certificat de naissance délivré par l'établissement de santé.
Le registre de l'année est choisi automatiquement dans le bureau de l'officier.</p>

<?php if ($erreurs): ?>
  <div class="alert error"><b>La déclaration n'a pas été enregistrée :</b><ul>
    <?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<form method="post" class="form" autocomplete="off">
  <?= csrf_champ() ?>
  <fieldset>
    <legend>Enregistrement</legend>
    <div class="row">
      <label class="w2">Officier d'état civil *
        <select name="matricule" required>
          <option value="">— choisir —</option>
          <?php foreach ($officiers as $o): ?>
            <option value="<?= e($o['matricule']) ?>" <?= $v['matricule'] === $o['matricule'] ? 'selected' : '' ?>>
              <?= e($o['matricule'] . ' — ' . $o['prenom_officier'] . ' ' . $o['nom_officier'] . ' (' . $o['nom_bureau'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select></label>
      <label>Date d'enregistrement *
        <input type="date" name="date_enregistrement" value="<?= e($v['date_enregistrement']) ?>" required></label>
    </div>
  </fieldset>

  <fieldset>
    <legend>Nouveau-né</legend>
    <div class="row">
      <label>Nom *<input name="nom_enfant" value="<?= e($v['nom_enfant']) ?>" required></label>
      <label>Prénom(s) *<input name="prenom_enfant" value="<?= e($v['prenom_enfant']) ?>" required></label>
      <label>Sexe *
        <select name="sexe" required>
          <option value="">—</option>
          <option value="M" <?= $v['sexe'] === 'M' ? 'selected' : '' ?>>Masculin</option>
          <option value="F" <?= $v['sexe'] === 'F' ? 'selected' : '' ?>>Féminin</option>
        </select></label>
    </div>
    <div class="row">
      <label>Date de naissance *<input type="date" name="date_naissance" value="<?= e($v['date_naissance']) ?>" required></label>
      <label>Heure de naissance<input type="time" name="heure_naissance" value="<?= e($v['heure_naissance']) ?>"></label>
      <label>Pays de naissance *
        <select name="code_pays" id="code_pays">
          <?php foreach ($pays as $p): ?>
            <option value="<?= $p['code_pays'] ?>" <?= $v['code_pays'] === $p['code_pays'] ? 'selected' : '' ?>><?= e($p['nom_pays']) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label>Ville de naissance *
        <input name="ville" list="villes" value="<?= e($v['ville']) ?>" required>
        <datalist id="villes"><?php foreach ($villes as $vi): ?><option value="<?= e($vi['nom_ville']) ?>"><?php endforeach; ?></datalist>
      </label>
    </div>
  </fieldset>

  <fieldset>
    <legend>Certificat de naissance</legend>
    <div class="row">
      <label>N° du certificat *<input name="num_certificat" value="<?= e($v['num_certificat']) ?>" required></label>
      <label>Délivré le *<input type="date" name="date_certificat" value="<?= e($v['date_certificat']) ?>" required></label>
      <label class="w2">Établissement de santé
        <select name="id_etablissement" id="id_etablissement">
          <option value="">— nouvel établissement (saisir ci-dessous) —</option>
          <?php foreach ($etabs as $et): ?>
            <option value="<?= $et['id_etablissement'] ?>" <?= (string)$v['id_etablissement'] === (string)$et['id_etablissement'] ? 'selected' : '' ?>>
              <?= e($et['nom_etablissement'] . ' — ' . $et['nom_ville']) ?>
            </option>
          <?php endforeach; ?>
        </select></label>
    </div>
    <div class="row" id="bloc_nouvel_etab">
      <label class="w2">Nom du nouvel établissement<input name="nouvel_etab" value="<?= e($v['nouvel_etab']) ?>"
             placeholder="Situé dans la ville de naissance"></label>
      <label>Type
        <select name="type_etab">
          <?php foreach (['HOPITAL' => 'Hôpital', 'CLINIQUE' => 'Clinique', 'CENTRE_SANTE' => 'Centre de santé',
                          'POSTE_SANTE' => 'Poste de santé', 'MATERNITE' => 'Maternité'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= $v['type_etab'] === $k ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></label>
    </div>
  </fieldset>

  <fieldset>
    <legend>Filiation</legend>
    <div class="row">
      <label>Nom du père<input name="nom_pere" value="<?= e($v['nom_pere']) ?>"></label>
      <label>Prénom du père<input name="prenom_pere" value="<?= e($v['prenom_pere']) ?>"></label>
      <label>Nom de la mère *<input name="nom_mere" value="<?= e($v['nom_mere']) ?>" required></label>
      <label>Prénom de la mère *<input name="prenom_mere" value="<?= e($v['prenom_mere']) ?>" required></label>
    </div>
    <div class="row">
      <label>Grand-père paternel (prénom)<input name="gp_pat" value="<?= e($v['gp_pat']) ?>"></label>
      <label>Grand-mère paternelle (prénom)<input name="gm_pat" value="<?= e($v['gm_pat']) ?>"></label>
      <label>Grand-père maternel (prénom)<input name="gp_mat" value="<?= e($v['gp_mat']) ?>"></label>
      <label>Grand-mère maternelle (prénom)<input name="gm_mat" value="<?= e($v['gm_mat']) ?>"></label>
    </div>
  </fieldset>

  <fieldset>
    <legend>Déclarant</legend>
    <div class="row">
      <label>Qualité *
        <select name="qualite" id="qualite">
          <?php foreach (['PERE' => 'Père', 'MERE' => 'Mère', 'TUTEUR' => 'Tuteur'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= $v['qualite'] === $k ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></label>
      <label>N° pièce d'identité *<input name="d_piece" value="<?= e($v['d_piece']) ?>" required></label>
      <label>Nom *<input name="d_nom" value="<?= e($v['d_nom']) ?>" required></label>
      <label>Prénom *<input name="d_prenom" value="<?= e($v['d_prenom']) ?>" required></label>
    </div>
    <div class="row">
      <label class="w2">Adresse<input name="d_adresse" value="<?= e($v['d_adresse']) ?>"></label>
      <label>Téléphone<input name="d_tel" value="<?= e($v['d_tel']) ?>"></label>
    </div>
    <p class="hint">Si la pièce d'identité est déjà connue, le déclarant existant est réutilisé (et ses coordonnées mises à jour).</p>
  </fieldset>

  <div class="buttons"><button type="submit" class="btn">Enregistrer la naissance</button></div>
</form>

<script>
// Affiche la saisie d'un nouvel établissement seulement si aucun n'est choisi
const sel = document.getElementById('id_etablissement'), bloc = document.getElementById('bloc_nouvel_etab');
const maj = () => bloc.style.display = sel.value ? 'none' : '';
sel.addEventListener('change', maj); maj();
// Pré-remplit le déclarant avec le père ou la mère
document.getElementById('qualite').addEventListener('change', e => {
  const f = e.target.form, q = e.target.value;
  if (q === 'PERE') { f.d_nom.value = f.nom_pere.value; f.d_prenom.value = f.prenom_pere.value; }
  if (q === 'MERE') { f.d_nom.value = f.nom_mere.value; f.d_prenom.value = f.prenom_mere.value; }
});
</script>
<?php require __DIR__ . '/inc/footer.php'; ?>
