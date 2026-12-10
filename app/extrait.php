<?php
$titre = 'Extrait d\'acte de naissance';
// VULNÉRABLE (V4) : page marquée publique, un extrait s'ouvre sans être connecté ;
// il suffit de changer ?num= pour lire tous les actes (IDOR).
define('PAGE_PUBLIQUE', true);
require_once __DIR__ . '/inc/auth.php';

// VULNÉRABLE (V1) : le numéro n'est pas converti en entier et il est collé dans la requête.
$num = $_GET['num'] ?? '0';
$a = sql("SELECT an.*, r.num_registre, r.annee, vn.nom_ville AS ville_naiss, pn.nom_pays AS pays_naiss,
               b.nom_bureau, cvb.nom_ville AS ville_bureau, c.nom_commune, c.num_commune, dep.nom_departement, reg.nom_region,
               o.prenom_officier, o.nom_officier, es.nom_etablissement,
               d.prenom_declarant, d.nom_declarant, ad.num_acte_deces, ad.date_deces
        FROM ACTE_NAISSANCE an
        JOIN REGISTRE r ON r.id_registre = an.id_registre
        JOIN BUREAU b ON b.id_bureau = r.id_bureau
        JOIN VILLE cvb ON cvb.id_ville = b.id_ville
        JOIN COMMUNE c ON c.num_commune = b.num_commune
        JOIN DEPARTEMENT dep ON dep.id_departement = c.id_departement
        JOIN REGION reg ON reg.id_region = dep.id_region
        JOIN VILLE vn ON vn.id_ville = an.id_ville_naissance
        JOIN PAYS pn ON pn.code_pays = vn.code_pays
        JOIN OFFICIER o ON o.matricule = an.matricule
        JOIN ETABLISSEMENT_SANTE es ON es.id_etablissement = an.id_etablissement
        JOIN DECLARANT d ON d.id_declarant = an.id_declarant
        LEFT JOIN ACTE_DECES ad ON ad.num_acte_naissance = an.num_acte_naissance
        WHERE an.num_acte_naissance = " . $num)->fetch();

require __DIR__ . '/inc/header.php';
if (!$a): ?>
  <h1>Extrait introuvable</h1><p class="alert error">Aucun acte de naissance n° <?= $num /* VULNÉRABLE (V3) : XSS */ ?>.</p>
<?php require __DIR__ . '/inc/footer.php'; exit; endif;
$f = $a['sexe'] === 'F';
?>
<?php if (isset($_GET['nouveau'])): ?>
  <div class="alert ok no-print">La naissance a été enregistrée sous le n° <?= $a['num_acte_naissance'] ?>.</div>
<?php endif; ?>
<div class="toolbar no-print">
  <a href="liste.php?annee=<?= $a['annee'] ?>">&larr; Retour à la liste</a>
  <button class="btn" onclick="window.print()">Imprimer l'extrait</button>
</div>

<article class="doc">
  <div class="doc-head">
    <div>Région de <?= e($a['nom_region']) ?><br>Département de <?= e($a['nom_departement']) ?><br>
      Commune de <?= e($a['nom_commune']) ?> (n° <?= $a['num_commune'] ?>)</div>
    <div class="right"><?= e($a['nom_bureau']) ?><br><?= e($a['ville_bureau']) ?></div>
  </div>

  <h2 class="doc-title">Extrait d'acte de naissance</h2>
  <p class="doc-ref"><?= fnum((int)$a['num_acte_naissance'], $a['annee']) ?> — Registre n° <?= $a['num_registre'] ?> de l'année <?= $a['annee'] ?></p>

  <table class="doc-fields">
    <tr><th>Nom</th><td><?= e($a['nom_enfant']) ?></td></tr>
    <tr><th>Prénom(s)</th><td><?= e($a['prenom_enfant']) ?></td></tr>
    <tr><th>Sexe</th><td><?= $f ? 'Féminin' : 'Masculin' ?></td></tr>
    <tr><th>Date de naissance</th><td>Le <?= fdate_long($a['date_naissance']) ?><?= $a['heure_naissance'] ? ' à ' . fheure($a['heure_naissance']) : '' ?></td></tr>
    <tr><th>Lieu de naissance</th><td><?= e($a['ville_naiss']) ?> (<?= e($a['pays_naiss']) ?>) — <?= e($a['nom_etablissement']) ?></td></tr>
    <tr><th>Père</th><td><?= $a['nom_pere'] ? e($a['prenom_pere'] . ' ' . $a['nom_pere']) : '—' ?>
        <?php if ($a['prenom_gp_paternel'] || $a['prenom_gm_paternelle']): ?>
          <small>fils de <?= e($a['prenom_gp_paternel'] ?: '—') ?> et de <?= e($a['prenom_gm_paternelle'] ?: '—') ?></small><?php endif; ?></td></tr>
    <tr><th>Mère</th><td><?= e($a['prenom_mere'] . ' ' . $a['nom_mere']) ?>
        <?php if ($a['prenom_gp_maternel'] || $a['prenom_gm_maternelle']): ?>
          <small>fille de <?= e($a['prenom_gp_maternel'] ?: '—') ?> et de <?= e($a['prenom_gm_maternelle'] ?: '—') ?></small><?php endif; ?></td></tr>
  </table>

  <p class="doc-text">
    Dressé le <?= fdate_long($a['date_enregistrement']) ?> sur la déclaration de
    <?= e($a['prenom_declarant'] . ' ' . $a['nom_declarant']) ?>
    (<?= ['PERE' => 'père', 'MERE' => 'mère', 'TUTEUR' => 'tuteur'][$a['qualite_declarant']] ?>),
    au vu du certificat de naissance n° <?= e($a['num_certificat_naiss']) ?> du <?= fdate($a['date_certificat_naiss']) ?>,
    par <?= e($a['prenom_officier'] . ' ' . $a['nom_officier']) ?>, officier d'état civil.
  </p>

  <?php if ($a['num_acte_deces']): ?>
    <p class="doc-mention"><b>Mention marginale :</b> décédé<?= $f ? 'e' : '' ?> le <?= fdate_long($a['date_deces']) ?>
      (acte de décès n° <?= $a['num_acte_deces'] ?>).</p>
  <?php endif; ?>

  <div class="doc-sign">
    <div>Pour extrait certifié conforme<br>Délivré le <?= fdate_long(date('Y-m-d')) ?></div>
    <div class="right">L'officier d'état civil<br><br><br>Signature et cachet</div>
  </div>
  <p class="doc-foot">Document généré par l'application de gestion de l'état civil — projet académique.</p>
</article>
<?php require __DIR__ . '/inc/footer.php'; ?>
