<?php
$titre = 'Attestation de décès';
// VULNÉRABLE (V4) : page accessible sans connexion.
define('PAGE_PUBLIQUE', true);
require_once __DIR__ . '/inc/auth.php';

$num = (int)($_GET['num'] ?? 0);
$a = q('SELECT ad.*, r.num_registre, r.annee, vd.nom_ville AS ville_deces, pd.nom_pays AS pays_deces,
               an.nom_enfant, an.prenom_enfant, an.sexe, an.date_naissance, an.prenom_pere, an.nom_pere,
               an.prenom_mere, an.nom_mere, vn.nom_ville AS ville_naiss, pn.nom_pays AS pays_naiss,
               b.nom_bureau, cvb.nom_ville AS ville_bureau, c.nom_commune, c.num_commune, dep.nom_departement, reg.nom_region,
               o.prenom_officier, o.nom_officier, d.prenom_declarant, d.nom_declarant
        FROM ACTE_DECES ad
        JOIN ACTE_NAISSANCE an ON an.num_acte_naissance = ad.num_acte_naissance
        JOIN REGISTRE r ON r.id_registre = ad.id_registre
        JOIN BUREAU b ON b.id_bureau = r.id_bureau
        JOIN VILLE cvb ON cvb.id_ville = b.id_ville
        JOIN COMMUNE c ON c.num_commune = b.num_commune
        JOIN DEPARTEMENT dep ON dep.id_departement = c.id_departement
        JOIN REGION reg ON reg.id_region = dep.id_region
        JOIN VILLE vd ON vd.id_ville = ad.id_ville_deces
        JOIN PAYS pd ON pd.code_pays = vd.code_pays
        JOIN VILLE vn ON vn.id_ville = an.id_ville_naissance
        JOIN PAYS pn ON pn.code_pays = vn.code_pays
        JOIN OFFICIER o ON o.matricule = ad.matricule
        JOIN DECLARANT d ON d.id_declarant = ad.id_declarant
        WHERE ad.num_acte_deces = ?', [$num])->fetch();

require __DIR__ . '/inc/header.php';
if (!$a): ?>
  <h1>Attestation introuvable</h1><p class="alert error">Aucun acte de décès n° <?= $num ?>.</p>
<?php require __DIR__ . '/inc/footer.php'; exit; endif;
$f = $a['sexe'] === 'F';
?>
<?php if (isset($_GET['nouveau'])): ?>
  <div class="alert ok no-print">Le décès a été enregistré sous le n° <?= $a['num_acte_deces'] ?>.</div>
<?php endif; ?>
<div class="toolbar no-print">
  <a href="liste.php?annee=<?= $a['annee'] ?>&type=DECES">&larr; Retour à la liste</a>
  <button class="btn" onclick="window.print()">Imprimer l'attestation</button>
</div>

<article class="doc">
  <div class="doc-head">
    <div>Région de <?= e($a['nom_region']) ?><br>Département de <?= e($a['nom_departement']) ?><br>
      Commune de <?= e($a['nom_commune']) ?> (n° <?= $a['num_commune'] ?>)</div>
    <div class="right"><?= e($a['nom_bureau']) ?><br><?= e($a['ville_bureau']) ?></div>
  </div>

  <h2 class="doc-title">Attestation de décès</h2>
  <p class="doc-ref"><?= fnum((int)$a['num_acte_deces'], $a['annee']) ?> — Registre n° <?= $a['num_registre'] ?> de l'année <?= $a['annee'] ?></p>

  <p class="doc-text">L'officier d'état civil soussigné atteste que :</p>
  <table class="doc-fields">
    <tr><th>Nom et prénom(s)</th><td><?= e($a['prenom_enfant'] . ' ' . $a['nom_enfant']) ?></td></tr>
    <tr><th>Né<?= $f ? 'e' : '' ?> le</th><td><?= fdate_long($a['date_naissance']) ?> à <?= e($a['ville_naiss']) ?> (<?= e($a['pays_naiss']) ?>)
        <small>Acte de naissance n° <?= $a['num_acte_naissance'] ?></small></td></tr>
    <tr><th>Filiation</th><td><?= $f ? 'Fille' : 'Fils' ?> de <?= e(trim(($a['prenom_pere'] ?? '') . ' ' . ($a['nom_pere'] ?? '')) ?: '—') ?>
        et de <?= e($a['prenom_mere'] . ' ' . $a['nom_mere']) ?></td></tr>
    <tr><th>Est décédé<?= $f ? 'e' : '' ?> le</th><td><?= fdate_long($a['date_deces']) ?><?= $a['heure_deces'] ? ' à ' . fheure($a['heure_deces']) : '' ?></td></tr>
    <tr><th>Lieu du décès</th><td><?= e($a['lieu_deces']) ?>, <?= e($a['ville_deces']) ?> (<?= e($a['pays_deces']) ?>)</td></tr>
  </table>

  <p class="doc-text">
    Décès déclaré le <?= fdate_long($a['date_enregistrement']) ?> par <?= e($a['prenom_declarant'] . ' ' . $a['nom_declarant']) ?>
    (<?= e(mb_strtolower($a['qualite_declarant'])) ?> du défunt), au vu du certificat n° <?= e($a['num_certificat_deces']) ?>
    établi le <?= fdate($a['date_certificat_deces']) ?> par <?= e($a['nom_medecin_legiste']) ?>, médecin légiste,
    et enregistré par <?= e($a['prenom_officier'] . ' ' . $a['nom_officier']) ?>.
  </p>

  <div class="doc-sign">
    <div>En foi de quoi la présente attestation est délivrée pour servir et valoir ce que de droit.<br>
      Délivrée le <?= fdate_long(date('Y-m-d')) ?></div>
    <div class="right">L'officier d'état civil<br><br><br>Signature et cachet</div>
  </div>
  <p class="doc-foot">Document généré par l'application de gestion de l'état civil — projet académique.</p>
</article>
<?php require __DIR__ . '/inc/footer.php'; ?>
