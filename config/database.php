<?php
// Ouvre une seule connexion PDO par requête HTTP, au premier appel.
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    // Les identifiants sont lus dans un fichier de configuration hors du dossier public.
    $config = require (getenv('TYPEFLOW_DB_CONFIG') ?: '/etc/typeflow/database.php');
    // PDO remonte les erreurs SQL, renvoie les résultats par nom de colonne et prépare le SQL côté serveur.
    $pdo = new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

// Les paramètres sont transmis à PDO séparément du texte SQL.
function requete(string $sql, array $parametres): PDOStatement
{
    $instruction = db()->prepare($sql);
    $instruction->execute($parametres);
    // L’appelant lit une ligne avec fetch() ou plusieurs lignes avec fetchAll().
    return $instruction;
}
