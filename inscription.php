<?php
require __DIR__ . '/includes/bootstrap.php';

// Un membre connecté peut déjà accéder à son profil.
if (isset($_SESSION['utilisateur_id'])) {
    rediriger('profil.php');
}

// Garde le pseudo et l’adresse en cas d’erreur pour éviter de les ressaisir.
$pseudo = $email = $erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifie le jeton caché avant de lire les champs d’inscription.
    verifierPost();
    // Lit les champs envoyés par le formulaire et retire les espaces autour du pseudo et de l’adresse.
    $pseudo = trim(champ('pseudo'));
    $email = strtolower(trim(champ('email')));
    $motDePasse = champ('mot_de_passe');

    // PHP contrôle les valeurs reçues en plus des contrôles du formulaire HTML.
    if (!preg_match('/\A[\p{L}\p{M}\p{N}_-]{3,30}\z/u', $pseudo)) {
        $erreur = 'Choisissez un pseudo de 3 à 30 lettres, chiffres, tirets ou underscores.';
    } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Indiquez une adresse e-mail valide.';
    } elseif (strlen($motDePasse) < 8 || strlen($motDePasse) > 72 || str_contains($motDePasse, "\0")) {
        // strlen() compte les octets. Un caractère accentué peut donc occuper plusieurs octets.
        $erreur = 'Le mot de passe doit comporter entre 8 et 72 octets.';
    } elseif ($motDePasse !== champ('confirmation')) {
        $erreur = 'Les deux mots de passe doivent être identiques.';
    } else {
        // La base reçoit le hachage. Les contraintes UNIQUE détectent les doublons.
        try {
            $hachage = password_hash($motDePasse, PASSWORD_DEFAULT);
            requete(
                'INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (?, ?, ?)',
                [$pseudo, $email, $hachage]
            );
            // La page de connexion lit ce marqueur une fois pour confirmer la création.
            $_SESSION['compte_cree'] = true;
            rediriger('connexion.php');
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) !== 1062) {
                throw $exception;
            }
            $erreur = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
        }
    }
}

$titre = 'Inscription';
require __DIR__ . '/includes/header.php';
?>
<section class="panel account">
    <h1>Inscription</h1>
    <p class="muted">Crée ton compte pour enregistrer tes scores.</p>
    <?php if ($erreur): ?><p class="message error" role="alert"><?= e($erreur) ?></p><?php endif; ?>
    <form class="form-card" method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <label class="field">Pseudonyme
            <input name="pseudo" value="<?= e($pseudo) ?>" autocomplete="username" minlength="3" maxlength="30" required>
        </label>
        <label class="field">Adresse e-mail
            <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" maxlength="254" required>
        </label>
        <label class="field">Mot de passe
            <input type="password" name="mot_de_passe" autocomplete="new-password" minlength="8" maxlength="72" required>
        </label>
        <label class="field">Confirmation du mot de passe
            <input type="password" name="confirmation" autocomplete="new-password" minlength="8" maxlength="72" required>
        </label>
        <button type="submit">Créer mon compte</button>
    </form>
    <p class="account-link">Déjà un compte ? <a href="connexion.php">Se connecter</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
