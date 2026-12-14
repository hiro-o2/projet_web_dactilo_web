<?php
require __DIR__ . '/includes/bootstrap.php';
// La déconnexion exige un formulaire POST avec un jeton de sécurité valide.
verifierPost();

// Efface l’identifiant du joueur et les autres données de session utilisées par PHP.
$_SESSION = [];
// Expire le cookie dans le navigateur en gardant son chemin et son domaine.
$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $cookie['path'],
    'domain' => $cookie['domain'],
    'secure' => $cookie['secure'],
    'httponly' => true,
    'samesite' => $cookie['samesite'],
]);
// Détruit les données de session côté serveur après avoir demandé au navigateur de supprimer le cookie.
session_destroy();
// La redirection ouvre l’accueil en GET après le POST de déconnexion.
rediriger('index.php');
