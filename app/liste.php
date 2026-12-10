<?php
$titre = 'Déclarations par année';
// VULNÉRABLE (V4) : page accessible sans connexion.
define('PAGE_PUBLIQUE', true);
require_once __DIR__ . '/inc/auth.php';

$annees = q('SELECT DISTINCT annee FROM REGISTRE ORDER BY annee DESC')->fetchAll(PDO::FETCH_COLUMN);
$annee  = (int)($_GET['annee'] ?? ($annees[0] ?? date('Y')));
$type   = in_array($_GET['type'] ?? '', ['NAISSANCE', 'DECES'], true) ? $_GET['type'] : '';
$bureau = (int)($_GET['bureau'] ?? 0);

$sql = 'SELECT v.*, b.nom_bureau FROM V_DECLARATIONS v JOIN BUREAU b ON b.id_bureau = v.id_bureau WHERE v.annee = ?';
$params = [$annee];
if ($type)   { $sql .= ' AND v.type_acte = ?'; $params[] = $type; }
if ($bureau) { $sql .= ' AND v.id_bureau = ?'; $params[] = $bureau; }
$sql .= ' ORDER BY v.date_enregistrement, v.type_acte, v.num_acte';
$lignes = q($sql, $params)->fetchAll();

$nbN = count(array_filter($lignes, fn($l) => $l['type_acte'] === 'NAISSANCE'));
$nbD = count($lignes) - $nbN;
$bureaux = q('SELECT id_bureau, nom_bureau FROM BUREAU ORDER BY nom_bureau')->fetchAll();

require __DIR__ . '/inc/header.php';
?>
<h1>Déclarations de l'année <?= $annee ?></h1>

<form method="get" class="filters no-print">
  <label>Année
    <select name="annee" onchange="this.form.submit()">
      <?php foreach ($annees as $a): ?><option <?= (int)$a === $annee ? 'selected' : '' ?>><?= $a ?></option><?php endforeach; ?>
    </select></label>
  <label>Type
    <select name="type" onchange="this.form.submit()">
      <option value="">Naissances et décès</option>
      <option value="NAISSANCE" <?= $type === 'NAISSANCE' ? 'selected' : '' ?>>Naissances</option>
      <option value="DECES" <?= $type === 'DECES' ? 'selected' : '' ?>>Décès</option>
    </select></label>
  <label>Bureau
    <select name="bureau" onchange="this.form.submit()">
      <option value="0">Tous les bureaux</option>
      <?php foreach ($bureaux as $b): ?>
        <option value="<?= $b['id_bureau'] ?>" <?= $bureau === (int)$b['id_bureau'] ? 'selected' : '' ?>><?= e($b['nom_bureau']) ?></option>
      <?php endforeach; ?>
    </select></label>
  <noscript><button class="btn">Afficher</button></noscript>
  <button type="button" class="btn ghost" onclick="window.print()">Imprimer la liste</button>
</form>

<p class="summary"><b><?= count($lignes) ?></b> déclaration(s) : <?= $nbN ?> naissance(s), <?= $nbD ?> décès.</p>

<?php if (!$lignes): ?>
  <p class="alert">Aucune déclaration pour ces critères.</p>
<?php else: ?>
<table class="grid">
  <thead><tr>
    <th>Type</th><th>N° acte</th><th>Registre</th><th>Enregistré le</th><th>Nom et prénom</th>
    <th>Date de l'événement</th><th>Déclarant</th><th>Officier</th><th>Bureau</th><th class="no-print"></th>
  </tr></thead>
  <tbody>
  <?php foreach ($lignes as $l): $n = $l['type_acte'] === 'NAISSANCE'; ?>
    <tr>
      <td><span class="badge <?= $n ? 'naissance' : 'deces' ?>"><?= $n ? 'Naissance' : 'Décès' ?></span></td>
      <td><?= $l['num_acte'] ?></td>
      <td><?= $l['num_registre'] ?>/<?= $l['annee'] ?></td>
      <td><?= fdate($l['date_enregistrement']) ?></td>
      <td><?= e($l['prenom'] . ' ' . $l['nom']) ?></td>
      <td><?= fdate($l['date_evenement']) ?></td>
      <td><?= e($l['declarant']) ?></td>
      <td><?= e($l['officier']) ?></td>
      <td><?= e($l['nom_bureau']) ?></td>
      <td class="no-print"><a href="<?= $n ? 'extrait.php' : 'attestation.php' ?>?num=<?= $l['num_acte'] ?>">
        <?= $n ? 'Extrait' : 'Attestation' ?></a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
