<?php
$titre = 'Déclaration de décès';
require_once __DIR__ . '/inc/auth.php';

$erreurs = [];
$num = (int)($_GET['num'] ?? $_POST['num_acte_naissance'] ?? 0);
$recherche = (string)($_GET['r'] ?? '');  // VULNÉRABLE (V1/V3) : aucune validation de la saisie

$v = $_POST + [
    'matricule' => '', 'date_enregistrement' => date('Y-m-d'),
    'date_deces' => '', 'heure_deces' => '', 'lieu_deces' => '', 'code_pays' => 'SEN', 'ville' => '',
    'num_certificat' => '', 'date_certificat' => '', 'medecin' => '',
    'qualite' => '', 'd_piece' => '', 'd_nom' => '', 'd_prenom' => '', 'd_adresse' => '', 'd_tel' => '',
];

// Personne concernée (acte de naissance)
$personne = null;
if ($num) {
    $personne = q('SELECT an.*, v.nom_ville, p.nom_pays, ad.num_acte_deces
                   FROM ACTE_NAISSANCE an
                   JOIN VILLE v ON v.id_ville = an.id_ville_naissance
                   JOIN PAYS p ON p.code_pays = v.code_pays
                   LEFT JOIN ACTE_DECES ad ON ad.num_acte_naissance = an.num_acte_naissance
                   WHERE an.num_acte_naissance = ?', [$num])->fetch();
    if (!$personne) $erreurs[] = "Aucun acte de naissance n° $num.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $personne) {
    $obligatoires = [
        'matricule' => 'officier', 'date_enregistrement' => 'date d\'enregistrement', 'date_deces' => 'date du décès',
        'lieu_deces' => 'lieu du décès', 'ville' => 'ville du décès', 'num_certificat' => 'n° du certificat',
        'date_certificat' => 'date du certificat', 'medecin' => 'médecin légiste', 'qualite' => 'lien de parenté',
        'd_piece' => 'pièce d\'identité du déclarant', 'd_nom' => 'nom du déclarant', 'd_prenom' => 'prénom du déclarant',
    ];
    foreach ($obligatoires as $champ => $libelle) {
        if (trim($v[$champ]) === '') $erreurs[] = "Le champ « $libelle » est obligatoire.";
    }
    if ($v['date_deces'] && $v['date_deces'] > $v['date_enregistrement']) {
        $erreurs[] = 'La date du décès ne peut pas être postérieure à la date d\'enregistrement.';
    }
    if ($personne['num_acte_deces']) $erreurs[] = 'Le décès de cette personne est déjà enregistré.';

    if (!$erreurs) {
        try {
            db()->beginTransaction();
            $off = q('SELECT id_bureau FROM OFFICIER WHERE matricule=?', [$v['matricule']])->fetch();
            if (!$off) throw new RuntimeException('Officier inconnu.');
            $annee = (int)substr($v['date_enregistrement'], 0, 4);
            $idRegistre = registre_pour('DECES', (int)$off['id_bureau'], $annee);
            $idVille = ville_pour($v['ville'], $v['code_pays']);
            $idDecl = declarant_pour(['piece' => $v['d_piece'], 'nom' => $v['d_nom'], 'prenom' => $v['d_prenom'],
                                      'adresse' => $v['d_adresse'], 'tel' => $v['d_tel']]);
            q('INSERT INTO ACTE_DECES (date_enregistrement, date_deces, heure_deces, lieu_deces, num_certificat_deces,
                   date_certificat_deces, nom_medecin_legiste, qualite_declarant, num_acte_naissance,
                   id_registre, matricule, id_declarant, id_ville_deces)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $v['date_enregistrement'], $v['date_deces'], $v['heure_deces'] ?: null, trim($v['lieu_deces']),
                trim($v['num_certificat']), $v['date_certificat'], trim($v['medecin']), trim($v['qualite']),
                $num, $idRegistre, $v['matricule'], $idDecl, $idVille,
            ]);
            $id = (int)db()->lastInsertId();
            db()->commit();
            header('Location: attestation.php?num=' . $id . '&nouveau=1');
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

// Recherche de l'acte de naissance
$resultats = [];
if (!$num && $recherche !== '') {
    // VULNÉRABLE (V1) : injection SQL, la saisie est collée telle quelle dans la requête.
    //   Essais : '  puis  ' OR '1'='1  puis  ' UNION SELECT id_utilisateur, login, mot_de_passe, role, 1, 1, 1, 1 FROM UTILISATEUR -- 
    $requete = "SELECT an.num_acte_naissance, an.nom_enfant, an.prenom_enfant, an.date_naissance, an.prenom_pere, an.prenom_mere, an.nom_mere, ad.num_acte_deces FROM ACTE_NAISSANCE an LEFT JOIN ACTE_DECES ad ON ad.num_acte_naissance = an.num_acte_naissance WHERE an.nom_enfant LIKE '%$recherche%' LIMIT 50";
    $resultats = sql($requete)->fetchAll();
}

$officiers = q('SELECT o.matricule, o.prenom_officier, o.nom_officier, b.nom_bureau
                FROM OFFICIER o JOIN BUREAU b ON b.id_bureau = o.id_bureau
                ORDER BY b.nom_bureau, o.nom_officier')->fetchAll();
$pays = q('SELECT code_pays, nom_pays FROM PAYS ORDER BY code_pays<>"SEN", nom_pays')->fetchAll();
$villes = q('SELECT nom_ville FROM VILLE ORDER BY nom_ville')->fetchAll();

require __DIR__ . '/inc/header.php';
?>
<h1>Déclaration de décès</h1>
<p class="lead">Un proche parent déclare le décès sur présentation du certificat du médecin légiste.
L'acte de décès est rattaché à l'acte de naissance du défunt.</p>

<?php if ($erreurs): ?>
  <div class="alert error"><b>La déclaration n'a pas été enregistrée :</b><ul>
    <?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
  </ul></div>
<?php endif; ?>

<?php if (!$personne): ?>
  <form method="get" class="form search">
    <fieldset>
      <legend>1. Retrouver l'acte de naissance du défunt</legend>
      <div class="row">
        <label class="w2">N° de l'acte de naissance, ou nom / prénom
          <input name="r" value="<?= $recherche /* VULNÉRABLE (V3) : XSS, pas d'échappement */ ?>" placeholder="ex. : 1 ou SECK" autofocus></label>
        <div class="buttons inline"><button class="btn">Rechercher</button></div>
      </div>
    </fieldset>
  </form>

  <?php if ($recherche !== ''): ?>
    <?php if (!$resultats): ?>
      <p class="alert">Aucun acte de naissance ne correspond à « <?= $recherche /* VULNÉRABLE (V3) : XSS */ ?> ».</p>
    <?php else: ?>
      <table class="grid">
        <thead><tr><th>N° acte</th><th>Nom et prénom</th><th>Né(e) le</th><th>Filiation</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($resultats as $r): ?>
          <tr>
            <td><?= $r['num_acte_naissance'] ?></td>
            <td><?= e($r['prenom_enfant'] . ' ' . $r['nom_enfant']) ?></td>
            <td><?= fdate($r['date_naissance']) ?></td>
            <td>de <?= e($r['prenom_pere'] ?: '—') ?> et de <?= e($r['prenom_mere'] . ' ' . $r['nom_mere']) ?></td>
            <td><?php if ($r['num_acte_deces']): ?>
                  <span class="badge deces">Décès déjà enregistré</span>
                <?php else: ?>
                  <a class="btn small" href="deces.php?num=<?= $r['num_acte_naissance'] ?>">Sélectionner</a>
                <?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endif; ?>

<?php else: ?>
  <div class="person">
    <div><small>Acte de naissance n° <?= $personne['num_acte_naissance'] ?></small>
      <b><?= e($personne['prenom_enfant'] . ' ' . $personne['nom_enfant']) ?></b>
      né<?= $personne['sexe'] === 'F' ? 'e' : '' ?> le <?= fdate($personne['date_naissance']) ?>
      à <?= e($personne['nom_ville']) ?> (<?= e($personne['nom_pays']) ?>)</div>
    <a href="deces.php">Changer de personne</a>
  </div>

  <?php if ($personne['num_acte_deces']): ?>
    <p class="alert">Le décès de cette personne est déjà enregistré :
      <a href="attestation.php?num=<?= $personne['num_acte_deces'] ?>">voir l'attestation</a>.</p>
  <?php else: ?>
  <form method="post" class="form" autocomplete="off">
    <?= csrf_champ() ?>
    <input type="hidden" name="num_acte_naissance" value="<?= $personne['num_acte_naissance'] ?>">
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
      <legend>Décès</legend>
      <div class="row">
        <label>Date du décès *<input type="date" name="date_deces" value="<?= e($v['date_deces']) ?>"
               min="<?= e($personne['date_naissance']) ?>" required></label>
        <label>Heure<input type="time" name="heure_deces" value="<?= e($v['heure_deces']) ?>"></label>
        <label>Pays *
          <select name="code_pays">
            <?php foreach ($pays as $p): ?>
              <option value="<?= $p['code_pays'] ?>" <?= $v['code_pays'] === $p['code_pays'] ? 'selected' : '' ?>><?= e($p['nom_pays']) ?></option>
            <?php endforeach; ?>
          </select></label>
        <label>Ville *
          <input name="ville" list="villes" value="<?= e($v['ville']) ?>" required>
          <datalist id="villes"><?php foreach ($villes as $vi): ?><option value="<?= e($vi['nom_ville']) ?>"><?php endforeach; ?></datalist>
        </label>
      </div>
      <div class="row">
        <label class="w2">Lieu précis du décès *<input name="lieu_deces" value="<?= e($v['lieu_deces']) ?>"
               placeholder="Domicile, hôpital, adresse…" required></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Certificat du médecin légiste</legend>
      <div class="row">
        <label>N° du certificat *<input name="num_certificat" value="<?= e($v['num_certificat']) ?>" required></label>
        <label>Délivré le *<input type="date" name="date_certificat" value="<?= e($v['date_certificat']) ?>" required></label>
        <label class="w2">Médecin légiste *<input name="medecin" value="<?= e($v['medecin']) ?>" placeholder="Dr …" required></label>
      </div>
    </fieldset>

    <fieldset>
      <legend>Déclarant (proche parent)</legend>
      <div class="row">
        <label>Lien de parenté *<input name="qualite" list="liens" value="<?= e($v['qualite']) ?>" required>
          <datalist id="liens"><option value="Fils"><option value="Fille"><option value="Époux"><option value="Épouse">
            <option value="Père"><option value="Mère"><option value="Frère"><option value="Sœur"></datalist></label>
        <label>N° pièce d'identité *<input name="d_piece" value="<?= e($v['d_piece']) ?>" required></label>
        <label>Nom *<input name="d_nom" value="<?= e($v['d_nom']) ?>" required></label>
        <label>Prénom *<input name="d_prenom" value="<?= e($v['d_prenom']) ?>" required></label>
      </div>
      <div class="row">
        <label class="w2">Adresse<input name="d_adresse" value="<?= e($v['d_adresse']) ?>"></label>
        <label>Téléphone<input name="d_tel" value="<?= e($v['d_tel']) ?>"></label>
      </div>
    </fieldset>

    <div class="buttons"><button type="submit" class="btn">Enregistrer le décès</button></div>
  </form>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
