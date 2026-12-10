# Gestion des états civils d'une commune — Projet SIMAC P12 (UNCHK 2025-2026)

## Contenu

| Dossier | Contenu |
| --- | --- |
| `sql/etat_civil.sql` | Script MySQL complet : 12 tables, contraintes, 2 déclencheurs, 1 vue, données de test, comptes d'accès |
| `sql/utilisateurs.sql` | Ajout seul de la table des comptes d'accès (pour une base déjà installée) |
| `app/` | Application web PHP/MySQL (déclarations, liste par année, extraits et attestations) |
| `diagrammes/` | MCD, GDF et MLD en PNG et SVG, avec leurs sources Graphviz (.dot) |

## Installation (XAMPP / WAMP)

1. Copier le dossier `app` dans `htdocs` (XAMPP) ou `www` (WAMP) et le renommer `etat_civil`.
2. Démarrer Apache et MySQL, ouvrir phpMyAdmin, onglet **Importer**, choisir `sql/etat_civil.sql`, puis **Exécuter**.
3. Si votre MySQL a un mot de passe, le renseigner dans `app/config.php` (`DB_USER`, `DB_PASS`).
4. Ouvrir http://localhost/etat_civil/ et se connecter (voir **Connexion** ci-dessous).

Base déjà installée avant l'ajout de la connexion ? Importer seulement `sql/utilisateurs.sql` :
il crée la table `UTILISATEUR` et les comptes de démonstration sans toucher aux actes existants.

Configuration requise : PHP 8.0 ou plus avec l'extension `pdo_mysql` (activée par défaut dans XAMPP), MySQL 8 ou MariaDB 10.4 ou plus.

## Connexion

**Par défaut, l'application est en accès libre : aucun identifiant ni mot de passe n'est demandé.**
Pour réserver l'accès aux utilisateurs connectés, mettre `CONNEXION_OBLIGATOIRE` à `true` dans `app/config.php`.

Quand la connexion est activée, comptes de démonstration :

| Identifiant | Mot de passe | Rôle |
| --- | --- | --- |
| `admin` | `Admin@2026` | Administrateur |
| `oec1001` | `Officier@2026` | Officier (Aminata DIOP, OEC-1001) |

À changer avant toute utilisation réelle. Les mots de passe sont stockés hachés (`password_hash`).
Pour créer un compte ou changer un mot de passe, générer le hash avec
`php -r "echo password_hash('NouveauMotDePasse', PASSWORD_DEFAULT);"` puis l'enregistrer dans la colonne `mot_de_passe`.

Sécurité : session régénérée à la connexion, cookie `HttpOnly`/`SameSite`, déconnexion après 30 min
d'inactivité, blocage de 5 min après 5 échecs, jeton anti-CSRF sur tous les formulaires POST,
redirection après connexion limitée aux pages de l'application.

## Pages

- `login.php` / `logout.php` : connexion et déconnexion
- `index.php` : tableau de bord
- `naissance.php` : déclaration d'une naissance
- `deces.php` : recherche de l'acte de naissance du défunt, puis déclaration du décès
- `liste.php` : liste des déclarations d'une année (filtres : type, bureau ; imprimable)
- `extrait.php?num=N` : extrait d'acte de naissance
- `attestation.php?num=N` : attestation de décès

## Données de test

- Officiers : OEC-1001 et OEC-1002 (Dakar-Plateau), OEC-2001 (Grand-Yoff), OEC-3001 (Thiès Nord).
- Actes de naissance n° 1 à 5 (dont n° 5, une naissance à Paris).
- Acte de décès n° 1 (concerne l'acte de naissance n° 1).
- Pour tester un décès : `deces.php`, rechercher « SECK » ou « 2 ».
