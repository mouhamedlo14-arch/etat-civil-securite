<?php
$titre = 'Tableau de bord — État civil';
require __DIR__ . '/inc/header.php';

$annee = (int)date('Y');
$prec  = $annee - 1;

// Indicateurs clés
$k = q("SELECT
    (SELECT COUNT(*) FROM ACTE_NAISSANCE) AS naissances,
    (SELECT COUNT(*) FROM ACTE_DECES) AS deces,
    (SELECT COUNT(*) FROM ACTE_NAISSANCE WHERE YEAR(date_enregistrement) = ?) AS naiss_an,
    (SELECT COUNT(*) FROM ACTE_DECES WHERE YEAR(date_enregistrement) = ?) AS deces_an,
    (SELECT COUNT(*) FROM V_DECLARATIONS WHERE YEAR(date_enregistrement) = ?) AS decl_an,
    (SELECT COUNT(*) FROM V_DECLARATIONS WHERE YEAR(date_enregistrement) = ?) AS decl_prec,
    (SELECT COUNT(*) FROM BUREAU) AS bureaux,
    (SELECT COUNT(*) FROM OFFICIER) AS officiers",
    [$annee, $annee, $annee, $prec])->fetch();

$evol = $k['decl_prec'] > 0 ? round(($k['decl_an'] - $k['decl_prec']) * 100 / $k['decl_prec']) : null;

// Déclarations par mois (année en cours)
$mois = array_fill(1, 12, ['N' => 0, 'D' => 0]);
foreach (q("SELECT MONTH(date_enregistrement) AS m, type_acte, COUNT(*) AS n
              FROM V_DECLARATIONS WHERE YEAR(date_enregistrement) = ?
             GROUP BY m, type_acte", [$annee]) as $r) {
    $mois[(int)$r['m']][$r['type_acte'] === 'NAISSANCE' ? 'N' : 'D'] = (int)$r['n'];
}
$maxMois = max(1, ...array_map(fn($m) => max($m['N'], $m['D']), $mois));

// Activité par bureau (année en cours)
// (le type est ventilé en PHP : comparer le libellé de la vue en SQL provoque un conflit de collation)
$bureaux = [];
foreach (q("SELECT id_bureau, nom_bureau FROM BUREAU ORDER BY nom_bureau") as $b) {
    $bureaux[$b['id_bureau']] = ['nom_bureau' => $b['nom_bureau'], 'n' => 0, 'd' => 0, 'total' => 0];
}
foreach (q("SELECT id_bureau, type_acte, COUNT(*) AS c FROM V_DECLARATIONS
             WHERE YEAR(date_enregistrement) = ? GROUP BY id_bureau, type_acte", [$annee]) as $r) {
    $bureaux[$r['id_bureau']][$r['type_acte'] === 'NAISSANCE' ? 'n' : 'd'] += (int)$r['c'];
    $bureaux[$r['id_bureau']]['total'] += (int)$r['c'];
}
usort($bureaux, fn($a, $b) => $b['total'] <=> $a['total']);
$maxBureau = max(1, ...array_map(fn($b) => (int)$b['total'], $bureaux));

// Répartition des naissances par sexe
$sexe = ['M' => 0, 'F' => 0];
foreach (q("SELECT sexe, COUNT(*) AS n FROM ACTE_NAISSANCE GROUP BY sexe") as $r) $sexe[$r['sexe']] = (int)$r['n'];
$totSexe = max(1, $sexe['M'] + $sexe['F']);
$pctM = round($sexe['M'] * 100 / $totSexe);

$dernieres = q("SELECT v.*, b.nom_bureau FROM V_DECLARATIONS v JOIN BUREAU b ON b.id_bureau = v.id_bureau
                 ORDER BY v.date_enregistrement DESC, v.num_acte DESC LIMIT 8")->fetchAll();

$moisCourts = ['', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
$nomBureau = fn(string $n) => preg_replace("/^Centre (principal )?d'état civil de /u", '', $n);
?>
<div class="page-head">
  <div>
    <h1>Tableau de bord</h1>
    <p class="lead">Vue d'ensemble de l'activité des centres d'état civil pour l'année <?= $annee ?>.</p>
  </div>
  <div class="page-actions">
    <a class="btn ghost" href="liste.php?annee=<?= $annee ?>"><?= icon('list') ?>Registre <?= $annee ?></a>
    <a class="btn ghost" href="deces.php"><?= icon('cross') ?>Déclarer un décès</a>
    <a class="btn" href="naissance.php"><?= icon('baby') ?>Déclarer une naissance</a>
  </div>
</div>

<section class="kpis">
  <article class="kpi">
    <span class="kpi-ic green"><?= icon('baby') ?></span>
    <div>
      <span class="kpi-label">Actes de naissance</span>
      <b class="kpi-value"><?= number_format($k['naissances'], 0, ',', ' ') ?></b>
      <span class="kpi-sub"><strong>+<?= $k['naiss_an'] ?></strong> en <?= $annee ?></span>
    </div>
  </article>
  <article class="kpi">
    <span class="kpi-ic violet"><?= icon('cross') ?></span>
    <div>
      <span class="kpi-label">Actes de décès</span>
      <b class="kpi-value"><?= number_format($k['deces'], 0, ',', ' ') ?></b>
      <span class="kpi-sub"><strong>+<?= $k['deces_an'] ?></strong> en <?= $annee ?></span>
    </div>
  </article>
  <article class="kpi">
    <span class="kpi-ic blue"><?= icon('doc') ?></span>
    <div>
      <span class="kpi-label">Déclarations <?= $annee ?></span>
      <b class="kpi-value"><?= $k['decl_an'] ?></b>
      <span class="kpi-sub">
        <?php if ($evol === null): ?>
          <?= $k['decl_prec'] ?> en <?= $prec ?>
        <?php else: ?>
          <strong class="<?= $evol >= 0 ? 'up' : 'down' ?>"><?= $evol >= 0 ? '▲' : '▼' ?> <?= abs($evol) ?> %</strong> par rapport à <?= $prec ?>
        <?php endif; ?>
      </span>
    </div>
  </article>
  <article class="kpi">
    <span class="kpi-ic amber"><?= icon('building') ?></span>
    <div>
      <span class="kpi-label">Centres d'état civil</span>
      <b class="kpi-value"><?= $k['bureaux'] ?></b>
      <span class="kpi-sub"><strong><?= $k['officiers'] ?></strong> officiers habilités</span>
    </div>
  </article>
</section>

<section class="dash-grid">
  <article class="panel span-2">
    <header class="panel-head">
      <div><h2>Déclarations par mois</h2><span>Enregistrements de l'année <?= $annee ?></span></div>
      <div class="legend"><i class="sw green"></i>Naissances <i class="sw violet"></i>Décès</div>
    </header>
    <div class="chart">
      <?php for ($ln = 4; $ln >= 0; $ln--): ?>
        <div class="chart-line" style="bottom: <?= $ln * 25 ?>%"><span><?= round($maxMois * $ln / 4, $maxMois < 4 ? 1 : 0) ?></span></div>
      <?php endfor; ?>
      <div class="chart-bars">
        <?php foreach ($mois as $m => $v): ?>
          <div class="chart-col <?= $m === (int)date('n') ? 'now' : '' ?>">
            <div class="chart-pair">
              <span class="bar green" style="height: <?= $v['N'] * 100 / $maxMois ?>%" title="<?= $moisCourts[$m] ?> : <?= $v['N'] ?> naissance(s)"></span>
              <span class="bar violet" style="height: <?= $v['D'] * 100 / $maxMois ?>%" title="<?= $moisCourts[$m] ?> : <?= $v['D'] ?> décès"></span>
            </div>
            <span class="chart-x"><?= $moisCourts[$m] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </article>

  <article class="panel">
    <header class="panel-head"><div><h2>Naissances par sexe</h2><span>Ensemble des actes</span></div></header>
    <div class="donut-wrap">
      <div class="donut" style="--p: <?= $pctM ?>">
        <div><b><?= $sexe['M'] + $sexe['F'] ?></b><span>naissances</span></div>
      </div>
      <ul class="donut-legend">
        <li><i class="sw blue"></i>Masculin<b><?= $sexe['M'] ?></b><em><?= $pctM ?> %</em></li>
        <li><i class="sw pink"></i>Féminin<b><?= $sexe['F'] ?></b><em><?= 100 - $pctM ?> %</em></li>
      </ul>
    </div>
  </article>

  <article class="panel">
    <header class="panel-head"><div><h2>Activité par centre</h2><span>Déclarations <?= $annee ?></span></div></header>
    <ul class="hbars">
      <?php foreach ($bureaux as $b): ?>
        <li>
          <div class="hbar-top"><span><?= e($nomBureau($b['nom_bureau'])) ?></span><b><?= (int)$b['total'] ?></b></div>
          <div class="hbar-track">
            <span class="green" style="width: <?= $b['n'] * 100 / $maxBureau ?>%"></span><span class="violet" style="width: <?= $b['d'] * 100 / $maxBureau ?>%"></span>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </article>

  <article class="panel span-2">
    <header class="panel-head">
      <div><h2>Dernières déclarations</h2><span>Les <?= count($dernieres) ?> derniers actes enregistrés</span></div>
      <a class="link-more" href="liste.php">Tout voir <?= icon('arrow') ?></a>
    </header>
    <div class="table-wrap">
      <table class="grid flat">
        <thead><tr><th>Type</th><th>N° acte</th><th>Nom et prénom</th><th>Événement</th><th>Centre</th><th>Officier</th><th>Enregistré le</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($dernieres as $d): $nais = $d['type_acte'] === 'NAISSANCE'; ?>
          <tr>
            <td><span class="badge <?= $nais ? 'naissance' : 'deces' ?>"><?= $nais ? 'Naissance' : 'Décès' ?></span></td>
            <td class="mono"><?= str_pad((string)$d['num_acte'], 6, '0', STR_PAD_LEFT) ?>/<?= $d['annee'] ?></td>
            <td><span class="avatar <?= $nais ? 'green' : 'violet' ?>"><?= e(mb_substr($d['prenom'], 0, 1) . mb_substr($d['nom'], 0, 1)) ?></span><?= e($d['prenom'] . ' ' . $d['nom']) ?></td>
            <td><?= fdate($d['date_evenement']) ?></td>
            <td><?= e($nomBureau($d['nom_bureau'])) ?></td>
            <td class="muted"><?= e($d['officier']) ?></td>
            <td><?= fdate($d['date_enregistrement']) ?></td>
            <td class="right"><a class="btn small ghost" href="<?= $nais ? 'extrait.php' : 'attestation.php' ?>?num=<?= $d['num_acte'] ?>"><?= $nais ? 'Extrait' : 'Attestation' ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </article>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
