# Guide de l'équipe — Projet cybersécurité (état civil)

Ce dépôt sert à **chercher et corriger ensemble les failles de sécurité** de l'application
de gestion de l'état civil. Chacun travaille **sur son propre PC, en local**.

> ⚠️ **Ne jamais mettre cette application en ligne.** Le dossier `app/` est
> **volontairement vulnérable** (injection SQL, authentification faible, erreurs
> affichées…). Elle est faite pour être attaquée en local, à des fins pédagogiques.

---

## 1. Ce que contient le projet

| Dossier / fichier | Contenu |
|---|---|
| `app/` | L'application **volontairement vulnérable** (les failles sont commentées `VULNÉRABLE (Vx)`). |
| `app_securisee_reference/` | La **version sécurisée d'origine** (pour comparer et s'inspirer des corrections). |
| `labo_vulnerable/` | Mini-laboratoire séparé qui isole chaque faille (V1 à V6). |
| `sql/` | Base de données : `etat_civil.sql` (structure + données de démo + comptes). |
| `Rapport_securite_application_etat_civil.pdf` | Le rapport : description des failles, méthode, solutions. |
| `Plan_reponse_incidents_etat_civil.pdf` | Le plan de réponse aux incidents. |
| `diagrammes/` | MCD, MLD, GDF. |

## 2. Installer et lancer en local

**Prérequis :** WAMP (ou XAMPP) — Apache + PHP 8 + MySQL.

1. **Récupérer le projet**
   ```
   git clone <URL-du-dépôt> etat_civil
   cd etat_civil
   ```
2. **Créer la base de données** — dans phpMyAdmin (http://localhost/phpmyadmin) :
   base `etat_civil` → onglet *Importer* → choisir `sql/etat_civil.sql`.
3. **Lancer l'application** (depuis le dossier du projet) :
   ```
   php -S localhost:8080 -t app
   ```
   Puis ouvrir http://localhost:8080

## 3. Comptes de démonstration

| Identifiant | Mot de passe | Rôle |
|---|---|---|
| `admin` | `admin` | Administrateur |
| `oec1001` | `Officier@2026` | Officier |

*(Mots de passe volontairement faibles et stockés en clair — c'est une des failles à corriger.)*

## 4. Les failles à traiter (détail dans le rapport PDF)

| N° | Faille | Où |
|---|---|---|
| V1 | Injection SQL | `app/inc/db.php` (`sql()`), `deces.php`, `extrait.php`, `inc/auth.php` |
| V2 | Authentification faible (mots de passe en clair, pas de blocage) | `app/inc/auth.php`, `sql/etat_civil.sql` |
| V3 | XSS (données réaffichées sans échappement) | `app/deces.php`, `extrait.php` |
| V4 | Accès sans connexion (IDOR) | `app/extrait.php`, `liste.php`, `attestation.php` |
| V5 | CSRF (formulaires sans jeton) | `app/inc/auth.php` |
| V6 | Mauvaise configuration (erreurs affichées, en-têtes, root sans mot de passe) | `app/inc/auth.php`, `inc/db.php`, `config.php` |

Dans le code, cherchez le mot-clé **`VULNÉRABLE`** pour trouver chaque point à corriger.
La **version sécurisée de référence** (`app_securisee_reference/`) montre comment chaque
point était corrigé à l'origine.

## 5. Travailler à plusieurs (règles simples)

- Chacun crée une **branche** pour sa correction : `git checkout -b correction-v1-injection`
- On **ne pousse pas** directement sur `main` : on ouvre une *pull request* pour relire à deux.
- Un message de commit clair : `Corrige V1 : requêtes préparées dans deces.php`.
- On teste **en local** que la faille ne marche plus avant de proposer la correction.
