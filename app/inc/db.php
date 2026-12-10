<?php
require_once __DIR__ . '/../config.php';

/** Connexion PDO unique (patron singleton simple). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/** Exécute une requête préparée et renvoie le PDOStatement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/**
 * VULNÉRABLE (V1/V6) : exécute une requête SQL brute, construite en collant les saisies.
 * En cas d'erreur, l'erreur MySQL et la requête complète sont affichées à l'écran.
 */
function sql(string $requete): PDOStatement
{
    try {
        return db()->query($requete);
    } catch (PDOException $ex) {
        echo '<pre class="alert error">Erreur SQL : ' . $ex->getMessage() . "\nRequête : " . $requete . '</pre>';
        return db()->query('SELECT NULL LIMIT 0');
    }
}

/** Échappement HTML. */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Date AAAA-MM-JJ -> JJ/MM/AAAA. */
function fdate(?string $d): string
{
    if (!$d) return '';
    $t = DateTime::createFromFormat('Y-m-d', substr($d, 0, 10));
    return $t ? $t->format('d/m/Y') : $d;
}

/** Date en toutes lettres (ex. : 12 mai 2026). */
function fdate_long(?string $d): string
{
    if (!$d) return '';
    $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
             'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    [$y, $m, $j] = array_map('intval', explode('-', substr($d, 0, 10)));
    return ($j === 1 ? '1er' : $j) . ' ' . $mois[$m] . ' ' . $y;
}

/** Heure HH:MM:SS -> 14 h 20. */
function fheure(?string $h): string
{
    if (!$h) return '';
    [$hh, $mm] = explode(':', $h);
    return (int)$hh . ' h ' . $mm;
}

/** Numéro d'acte formaté : N° 000123/2026. */
function fnum(int $num, $annee): string
{
    return 'N° ' . str_pad((string)$num, 6, '0', STR_PAD_LEFT) . '/' . $annee;
}

/**
 * Renvoie l'id du registre (type, bureau, année), en le créant au besoin.
 * Le numéro d'un nouveau registre est le suivant disponible dans le bureau pour l'année.
 */
function registre_pour(string $type, int $idBureau, int $annee): int
{
    $id = q('SELECT id_registre FROM REGISTRE WHERE type_registre=? AND id_bureau=? AND annee=?',
            [$type, $idBureau, $annee])->fetchColumn();
    if ($id) return (int)$id;
    $num = (int)q('SELECT COALESCE(MAX(num_registre),0)+1 FROM REGISTRE WHERE id_bureau=? AND annee=?',
                  [$idBureau, $annee])->fetchColumn();
    q('INSERT INTO REGISTRE (num_registre, annee, type_registre, id_bureau) VALUES (?,?,?,?)',
      [$num, $annee, $type, $idBureau]);
    return (int)db()->lastInsertId();
}

/** Renvoie l'id de la ville (nom, pays), en la créant au besoin. */
function ville_pour(string $nom, string $codePays): int
{
    $nom = trim($nom);
    $id = q('SELECT id_ville FROM VILLE WHERE nom_ville=? AND code_pays=?', [$nom, $codePays])->fetchColumn();
    if ($id) return (int)$id;
    q('INSERT INTO VILLE (nom_ville, code_pays) VALUES (?,?)', [$nom, $codePays]);
    return (int)db()->lastInsertId();
}

/** Renvoie l'id du déclarant (par pièce d'identité), en le créant ou le mettant à jour. */
function declarant_pour(array $d): int
{
    $id = q('SELECT id_declarant FROM DECLARANT WHERE num_piece_identite=?', [trim($d['piece'])])->fetchColumn();
    if ($id) {
        q('UPDATE DECLARANT SET nom_declarant=?, prenom_declarant=?, adresse_declarant=?, tel_declarant=?
           WHERE id_declarant=?',
          [mb_strtoupper(trim($d['nom'])), trim($d['prenom']), $d['adresse'] ?: null, $d['tel'] ?: null, $id]);
        return (int)$id;
    }
    q('INSERT INTO DECLARANT (num_piece_identite, nom_declarant, prenom_declarant, adresse_declarant, tel_declarant)
       VALUES (?,?,?,?,?)',
      [trim($d['piece']), mb_strtoupper(trim($d['nom'])), trim($d['prenom']), $d['adresse'] ?: null, $d['tel'] ?: null]);
    return (int)db()->lastInsertId();
}

/** Message d'erreur lisible à partir d'une exception PDO (triggers, doublons). */
function message_erreur(PDOException $ex): string
{
    $info = $ex->errorInfo;
    if (($info[0] ?? '') === '45000') return $info[2];
    if (($info[1] ?? 0) == 1062) {
        if (str_contains($info[2], 'certificat')) return 'Ce numéro de certificat est déjà enregistré.';
        if (str_contains($info[2], 'uq_deces_naissance')) return 'Le décès de cette personne est déjà enregistré.';
        return 'Doublon : cet enregistrement existe déjà.';
    }
    if (($info[1] ?? 0) == 4025) return 'Une date est incohérente (événement postérieur à l\'enregistrement).';
    // VULNÉRABLE (V6) : le message technique complet de MySQL est affiché à l'utilisateur.
    return 'Erreur SQL : ' . $ex->getMessage();
}
