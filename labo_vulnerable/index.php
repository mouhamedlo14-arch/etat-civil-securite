<?php
require __DIR__ . '/inc.php';
haut('Laboratoire de vulnérabilités');
?>
<p>Cette copie de l'application d'état civil contient des failles <b>volontaires</b>, pour les détecter puis comparer
avec la version corrigée (<code>app/</code>). Elle utilise une base séparée, <code>etat_civil_labo</code>.</p>
<div class="cards">
  <div class="card"><b>V1 · Injection SQL</b><small>recherche.php : le texte saisi est collé dans la requête SQL.</small></div>
  <div class="card"><b>V2 · Authentification faible</b><small>login.php : mots de passe en clair, admin/admin, contournement par injection, aucune limite d'essais.</small></div>
  <div class="card"><b>V3 · XSS (Cross-Site Scripting)</b><small>recherche.php : le texte recherché est réaffiché sans échappement.</small></div>
  <div class="card"><b>V4 · Contrôle d'accès absent</b><small>extrait.php et officier.php : accessibles sans connexion, numéro d'acte modifiable dans l'URL.</small></div>
  <div class="card"><b>V5 · CSRF</b><small>officier.php : la modification n'exige aucun jeton, un autre site peut l'envoyer.</small></div>
  <div class="card"><b>V6 · Mauvaise configuration</b><small>Erreurs SQL affichées, root MySQL sans mot de passe, version PHP exposée et non maintenue.</small></div>
</div>
<?php bas();
