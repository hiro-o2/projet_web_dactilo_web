<?php
require __DIR__ . '/includes/bootstrap.php';

// Une session avec un identifiant utilisateur permet déjà d’accéder au profil.
if (isset($_SESSION['utilisateur_id'])) {
    rediriger('profil.php');
}

// Le message de confirmation de l’inscription s’affiche une seule fois.
$email = $erreur = '';
$compteCree = $_SESSION['compte_cree'] ?? false;
unset($_SESSION['compte_cree']);

// Traite le formulaire après avoir vérifié son jeton de sécurité.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierPost();
    // Applique à l’e-mail la même normalisation qu’à l’inscription.
    $email = strtolower(trim(champ('email')));
    $motDePasse = champ('mot_de_passe');

    // PDO recherche le compte seulement si les identifiants saisis ont le format attendu.
    $compte = false;
    $emailValide = strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL);
    $motDePasseValide = strlen($motDePasse) <= 72 && !str_contains($motDePasse, "\0");
    if ($emailValide && $motDePasseValide) {
        // fetch() donne la ligne du compte ou false quand l’e-mail est inconnu.
        $compte = requete('SELECT id, mot_de_passe FROM utilisateurs WHERE email = ?', [$email])->fetch();
    }

    // Compare le mot de passe reçu au hachage enregistré.
    // Renouvelle l’identifiant de session avant d’y inscrire l’identifiant du membre.
    if ($compte && password_verify($motDePasse, $compte['mot_de_passe'])) {
        session_regenerate_id(true);
        // L’en-tête, le profil et l’enregistrement des scores utilisent cet identifiant.
        $_SESSION = ['utilisateur_id' => (int) $compte['id']];
        rediriger('profil.php');
    }
    // Un message commun couvre une adresse inconnue et un mot de passe incorrect.
    $erreur = 'Adresse e-mail ou mot de passe incorrect.';
}

$titre = 'Connexion';
require __DIR__ . '/includes/header.php';
?>
<section class="panel account">
    <h1>Connexion</h1>
    <?php if ($compteCree): ?><p class="message" role="status">Ton compte est créé. Tu peux te connecter.</p><?php endif; ?>
    <?php if ($erreur): ?><p class="message error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
    <form class="form-card" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <label class="field">Adresse e-mail
            <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" maxlength="254" required>
        </label>
        <label class="field">Mot de passe
            <input type="password" name="mot_de_passe" autocomplete="current-password" maxlength="72" required>
        </label>
        <button type="submit">Se connecter</button>
    </form>
    <p class="account-link">Première visite ? <a href="inscription.php">Créer un compte</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
