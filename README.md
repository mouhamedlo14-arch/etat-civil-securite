# 🔐 État Civil — Labo de Cybersécurité Offensive & Défensive

> Application web de **gestion de l'état civil d'une commune**, conçue **volontairement vulnérable** à des fins pédagogiques. Un terrain d'entraînement pour apprendre à **identifier** puis **corriger** les failles web les plus courantes.

![Statut](https://img.shields.io/badge/usage-%C3%A9ducatif-blue) ![Langage](https://img.shields.io/badge/PHP-8.x-777bb4) ![BDD](https://img.shields.io/badge/MySQL%2FMariaDB-orange) ![Usage](https://img.shields.io/badge/d%C3%A9ploiement-local%20uniquement-red)

---

## ⚠️ Avertissement

Cette application contient des **failles de sécurité intentionnelles**.

- ✅ À utiliser **uniquement en local**, sur votre propre machine, dans un environnement isolé.
- ❌ **Ne jamais la déployer** sur un serveur accessible depuis Internet.
- 🎓 Destinée à l'**apprentissage** et à l'**entraînement** (étudiants, autoformation, CTF internes).

L'exploitation de systèmes sans autorisation est **illégale**. Entraînez-vous uniquement sur ce labo ou sur des cibles que vous avez le droit de tester.

---

## 🎯 Objectif

Le projet fournit **deux versions** de la même application pour comparer le « avant / après » :

| Version | Dossier | Rôle |
| --- | --- | --- |
| 🔴 **Vulnérable** | `app/` | La cible à attaquer. Chaque faille est commentée `VULNÉRABLE (Vx)` dans le code. |
| 🟢 **Sécurisée (référence)** | `app_securisee_reference/` | La même application corrigée : montre comment chaque faille doit être réparée. |
| 🧪 **Labo isolé** | `labo_vulnerable/` | Mini-pages isolées pour tester chaque faille une par une. |

---

## 🕳️ Les vulnérabilités à exploiter (V1 → V6)

| # | Faille | Où ? | Correction (version sécurisée) |
| --- | --- | --- | --- |
| **V1** | Injection SQL | `deces.php`, `extrait.php` | Requêtes préparées (paramètres `?`) |
| **V2** | Authentification faible (mots de passe en clair) | `inc/auth.php` | `password_hash()` / `password_verify()`, blocage après échecs |
| **V3** | XSS (Cross-Site Scripting) | champ de recherche | Échappement des sorties (`htmlspecialchars`) |
| **V4** | Accès non autorisé (IDOR) | `extrait.php?num=` | Contrôle de session + des droits |
| **V5** | CSRF | formulaires POST | Jeton anti-CSRF |
| **V6** | Mauvaise configuration | erreurs affichées, en-têtes, compte BDD | `display_errors=0`, en-têtes de sécurité, cookie `HttpOnly`, compte BDD restreint |

---

## 🗂️ Structure du dépôt

```
.
├── app/                        # 🔴 Application VULNÉRABLE (la cible)
├── app_securisee_reference/    # 🟢 Version corrigée (référence)
├── labo_vulnerable/            # 🧪 Pages isolées par faille
├── sql/
│   ├── etat_civil.sql          # Base complète : tables, triggers, vue, données de test
│   └── utilisateurs.sql        # Table des comptes seule
├── diagrammes/                 # MCD / MLD / GDF (PNG, SVG, sources .dot)
└── GUIDE_EQUIPE.md             # Guide interne de l'équipe
```

---

## 🚀 Installation

### Prérequis
- PHP 8.0+ avec les extensions `pdo_mysql` et `mbstring`
- MySQL 8+ ou MariaDB 10.4+

### Option A — XAMPP / WAMP (Windows, le plus simple)
1. Copier le dossier `app` dans `htdocs` (XAMPP) ou `www` (WAMP) et le renommer `etat_civil`.
2. Démarrer Apache + MySQL, ouvrir **phpMyAdmin** → onglet **Importer** → choisir `sql/etat_civil.sql` → **Exécuter**.
3. Ouvrir **http://localhost/etat_civil/**

### Option B — Serveur intégré de PHP (Linux / Kali / macOS)
```bash
# 1. Importer la base (nom de base : etat_civil)
mysql -u root -p < sql/etat_civil.sql

# 2. Lancer l'application vulnérable
php -S 127.0.0.1:8080 -t app
# puis ouvrir http://127.0.0.1:8080
```

Paramètres de connexion à la base (surchargés par variables d'environnement) :
`EC_DB_HOST` (déf. `127.0.0.1`), `EC_DB_NAME` (déf. `etat_civil`), `EC_DB_USER` (déf. `root`), `EC_DB_PASS` (déf. vide).

```bash
# Exemple avec un utilisateur dédié
EC_DB_HOST=127.0.0.1 EC_DB_USER=ec EC_DB_PASS='MonMotDePasse' php -S 127.0.0.1:8080 -t app
```

---

## 🔑 Comptes de démonstration

| Identifiant | Mot de passe | Rôle |
| --- | --- | --- |
| `admin` | `admin` | Administrateur |
| `oec1001` | `Officier@2026` | Officier (Aminata DIOP) |

> Dans la version **vulnérable**, les mots de passe sont stockés **en clair** (c'est la faille V2).
> Dans la version **sécurisée**, ils sont **hachés** avec `password_hash()` (bcrypt).

---

## 🧭 Comment s'entraîner

1. **Reconnaissance** — cartographier l'application (pages, paramètres, formulaires).
2. **Attaque** — exploiter chaque faille sur `app/` (V1 → V6).
3. **Analyse** — comprendre la cause dans le code (commentaires `VULNÉRABLE (Vx)`).
4. **Correction** — comparer avec `app_securisee_reference/` et appliquer le correctif.
5. **Contre-test** — rejouer l'attaque : elle ne doit plus fonctionner. ✅

### 🛠️ Outils suggérés
`Kali Linux` · `Burp Suite` / `OWASP ZAP` (web applicatif) · `sqlmap` (injection SQL) · `nmap` & `ffuf` (reconnaissance) · `Metasploit` (services réseau)

---

## 📄 Données de test

- Actes de naissance n° 1 à 5 (dont n° 5, une naissance à Paris) ; acte de décès n° 1.
- Pour tester un décès : page `deces.php`, rechercher « SECK » ou « 2 ».

---

## 👥 Auteurs

Projet réalisé par **Mouhamed LO**, **Bara SAMBE**, **Ramatoulaye FAYE** et **Omar PANÉ**
Université Numérique Cheikh Hamidou Kane (UNCHK) — Projet SIMAC P12, 2025-2026.

---

## 📜 Usage & responsabilité

Ce dépôt est fourni **à des fins éducatives uniquement**. Les auteurs déclinent toute responsabilité en cas d'usage malveillant ou hors d'un environnement de test autorisé. En l'utilisant, vous acceptez de ne l'exploiter que sur vos propres systèmes, en local.

💬 Vos retours, suggestions et *write-ups* sont les bienvenus via les *issues* !
