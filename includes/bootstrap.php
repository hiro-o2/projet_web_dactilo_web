<?php
// Charge la fonction de connexion PDO utilisée par les pages.
require __DIR__ . '/../config/database.php';

// Journalise les erreurs inattendues et renvoie un message générique au navigateur.
set_exception_handler(function (Throwable $exception): void {
    error_log('TYPEFLOW : ' . get_class($exception) . ' dans ' . basename($exception->getFile()) . ':' . $exception->getLine());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'TYPEFLOW est momentanément indisponible.';
});

// Démarre la session avec un cookie limité au chemin de l’application et sécurisé sous HTTPS.
// Le cookie contient l’identifiant de session. Les données de session restent côté serveur.
session_name('TYPEFLOW');
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_path' => str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
]);

// Échappe une valeur avant son affichage dans le HTML.
function e(string $valeur): string
{
    return htmlspecialchars($valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Crée le jeton de protection des formulaires à la première utilisation.
function csrf(): string
{
    if (!isset($_SESSION['csrf'])) {
        // Le jeton aléatoire reste dans la session et est envoyé dans les formulaires POST.
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Renvoie une chaîne vide pour les champs POST absents ou reçus sous forme de tableau.
function champ(string $nom): string
{
    if (isset($_POST[$nom]) && is_string($_POST[$nom])) {
        return $_POST[$nom];
    }
    return '';
}

// Vérifie la méthode et le jeton avant de traiter une action qui modifie des données.
function verifierPost(): void
{
    // HTTP 405 indique que cette action attend une requête POST.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Méthode non autorisée.');
    }
    // Compare le jeton envoyé à celui de la session. HTTP 403 indique que la vérification a échoué.
    if (!hash_equals(csrf(), champ('csrf'))) {
        http_response_code(403);
        exit('Formulaire expiré. Rechargez la page.');
    }
}

// Après un POST, le statut 303 ouvre la destination en GET et évite de renvoyer le formulaire lors d’un rafraîchissement.
function rediriger(string $page): never
{
    header('Location: ' . $page, true, 303);
    exit;
}
