<?php
// En-tête commun. Chaque page fournit son titre avant d’inclure ce fichier.
$pageCourante = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Typeflow Minimal — <?= e($titre) ?></title>
    <?php // La date de modification renouvelle l’adresse du CSS lorsque le fichier change. ?>
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>
<div class="app">
    <header class="site-header">
        <a class="brand" href="index.php" aria-label="Typeflow Minimal, accueil">
            <span class="brand-icon" aria-hidden="true"><span></span></span>
            <span>Typeflow <span class="brand-edition">Minimal</span></span>
        </a>
        <nav class="navigation" aria-label="Navigation principale">
            <a href="index.php"<?= $pageCourante === 'index.php' ? ' aria-current="page"' : '' ?>>Accueil</a>
            <a href="classement.php"<?= $pageCourante === 'classement.php' ? ' aria-current="page"' : '' ?>>Classement</a>
<?php // Les liens de compte changent selon l’état de connexion. ?>
            <?php if (isset($_SESSION['utilisateur_id'])): ?>
                <a href="profil.php"<?= $pageCourante === 'profil.php' ? ' aria-current="page"' : '' ?>>Profil</a>
                <?php // Ce formulaire envoie le jeton de la session à deconnexion.php par POST. ?>
                <form action="deconnexion.php" method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                    <button class="button-secondary" type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="connexion.php"<?= $pageCourante === 'connexion.php' ? ' aria-current="page"' : '' ?>>Connexion</a>
                <a class="nav-account" href="inscription.php"<?= $pageCourante === 'inscription.php' ? ' aria-current="page"' : '' ?>>Inscription</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
