<?php
require __DIR__ . '/includes/bootstrap.php';

// Le formulaire doit provenir de la session en cours et le joueur doit être connecté.
verifierPost();
if (!isset($_SESSION['utilisateur_id'])) {
    rediriger('connexion.php');
}

// Lit les identifiants et la durée transmis par le formulaire.
// Convertit les fins de ligne du navigateur au format utilisé pour la comparaison.
$texte = filter_input(INPUT_POST, 'texte', FILTER_VALIDATE_INT);
$duree = filter_input(INPUT_POST, 'duree_ms', FILTER_VALIDATE_INT);
$partie = champ('partie');
$saisie = str_replace(["\r\n", "\r"], "\n", champ('saisie'));

if ($texte < 1 || $duree < 1000 || !preg_match('/\A[a-f0-9]{32}-1\z/', $partie)
    || strlen($saisie) > 4000 || !mb_check_encoding($saisie, 'UTF-8')) {
    http_response_code(422);
    exit('Partie invalide.');
}

// Relit le texte et la durée du niveau dans la base avant de calculer le score.
$exercice = requete(
    'SELECT t.contenu, t.niveau_id, n.duree FROM textes t
     JOIN niveaux n ON n.id = t.niveau_id WHERE t.id = ?',
    [$texte]
)->fetch();

if (!$exercice || $duree > $exercice['duree'] * 1000) {
    http_response_code(422);
    exit('Texte ou durée invalide.');
}

// Recalcule les compteurs à partir du texte original et de la copie reçue.
$original = mb_str_split(str_replace(["\r\n", "\r"], "\n", $exercice['contenu']), 1, 'UTF-8');
$copie = mb_str_split($saisie, 1, 'UTF-8');
$corrects = 0;
$erreurs = 0;
foreach ($copie as $position => $lettre) {
    if (isset($original[$position]) && $lettre === $original[$position]) {
        $corrects++;
    } else {
        $erreurs++;
    }
}

// Seule une copie exacte peut terminer une partie avant la durée maximale.
if ($duree < $exercice['duree'] * 1000 && ($corrects !== count($original) || $erreurs > 0)) {
    http_response_code(422);
    exit('La partie est incomplète.');
}

// Un mot correspond à cinq caractères. 60 000 millisecondes divisées par cinq donnent 12 000.
// La précision est la part de caractères corrects dans la copie.
$wpm = (int) round($corrects * 12000 / $duree);
$precision = 100;
if (count($copie) > 0) {
    $precision = (int) round($corrects * 100 / count($copie));
}

// La table scores conserve les compteurs calculés ici et la durée en secondes.
try {
    requete(
        'INSERT INTO scores (utilisateur_id, niveau_id, partie, wpm, `precision`, erreurs, duree)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$_SESSION['utilisateur_id'], $exercice['niveau_id'], $partie, $wpm, $precision, $erreurs, $duree / 1000]
    );
    $_SESSION['message_score'] = 'Score enregistré.';
} catch (PDOException $exception) {
    // La clé unique empêche d’enregistrer deux fois la même partie.
    if (($exception->errorInfo[1] ?? null) !== 1062) {
        throw $exception;
    }
    $_SESSION['message_score'] = 'Score déjà enregistré.';
}
// Ouvre le classement du niveau joué et affiche le message conservé en session.
rediriger('classement.php?niveau=' . (int) $exercice['niveau_id']);
