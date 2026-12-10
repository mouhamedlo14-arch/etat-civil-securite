<?php
require_once __DIR__ . '/auth.php';
$page = basename($_SERVER['SCRIPT_NAME'], '.php');
$titre = $titre ?? APP_TITLE;

/** Icônes SVG (trait) utilisées dans l'interface d'administration. */
function icon(string $nom): string
{
    $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'baby'      => '<circle cx="12" cy="7" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
        'cross'     => '<path d="M12 3v18M7 8h10"/>',
        'list'      => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/>',
        'building'  => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10M3 21h18M8 7h4M8 11h4M8 15h4"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'doc'       => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'shield'    => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($p[$nom] ?? '') . '</svg>';
}

$menu = [
    'Pilotage' => [
        ['index', 'Tableau de bord', 'dashboard'],
        ['liste', 'Déclarations par année', 'list'],
    ],
    'Enregistrement' => [
        ['naissance', 'Déclarer une naissance', 'baby'],
        ['deces', 'Déclarer un décès', 'cross'],
    ],
];
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$aujourdhui = ucfirst($jours[(int)date('w')]) . ' ' . fdate_long(date('Y-m-d'));
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="admin">
<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">
<aside class="sidebar no-print">
  <a class="sb-brand" href="index.php">
    <span class="sb-logo"><?= icon('shield') ?></span>
    <span>État civil<small>Administration</small></span>
  </a>
  <?php foreach ($menu as $section => $liens): ?>
    <div class="sb-section"><?= e($section) ?></div>
    <nav class="sb-nav">
      <?php foreach ($liens as [$cle, $libelle, $ic]): ?>
        <a href="<?= $cle ?>.php" class="<?= $page === $cle ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e($libelle) ?></span></a>
      <?php endforeach; ?>
    </nav>
  <?php endforeach; ?>
  <?php
    $u = utilisateur() ?? ['nom' => 'Visiteur non connecté', 'role' => 'PUBLIC', 'matricule' => null];
    $initiales = implode('', array_map(fn($m) => mb_strtoupper(mb_substr($m, 0, 1)), array_slice(preg_split('/\s+/u', trim($u['nom'])), 0, 2)));
  ?>
  <div class="sb-foot">
    <span class="sb-avatar"><?= e($initiales) ?></span>
    <span class="sb-user"><?= e($u['nom']) ?><small><?= match ($u['role']) {
        'ADMIN'  => 'Administrateur',
        'PUBLIC' => 'Non connecté',
        default  => 'Officier · ' . e($u['matricule']),
    } ?></small></span>
    <?php if (CONNEXION_OBLIGATOIRE && utilisateur()): ?>
    <form method="post" action="logout.php">
      <?= csrf_champ() ?>
      <button type="submit" class="sb-logout" title="Se déconnecter" aria-label="Se déconnecter"><?= icon('logout') ?></button>
    </form>
    <?php endif; ?>
  </div>
</aside>
<label for="nav-toggle" class="nav-backdrop no-print"></label>
<div class="shell">
  <header class="appbar no-print">
    <label for="nav-toggle" class="nav-btn" title="Menu"><?= icon('menu') ?></label>
    <div class="appbar-title"><?= e(preg_replace('/\s+—\s+.*$/u', '', $titre)) ?></div>
    <div class="appbar-right">
      <span class="appbar-date"><?= icon('calendar') ?><?= e($aujourdhui) ?></span>
      <a class="btn small" href="naissance.php"><?= icon('plus') ?>Nouvelle déclaration</a>
    </div>
  </header>
  <main>
