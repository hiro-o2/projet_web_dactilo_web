<?php
require __DIR__ . '/includes/bootstrap.php';

// Réserve le profil au membre connecté et vérifie que son compte existe encore.
$id = $_SESSION['utilisateur_id'] ?? null;
if ($id === null) {
    rediriger('connexion.php');
}

// Récupère le pseudo associé à la session. Si le compte a disparu, demande une nouvelle connexion.
$compte = requete('SELECT pseudo FROM utilisateurs WHERE id = ?', [$id])->fetch();
if (!$compte) {
    unset($_SESSION['utilisateur_id']);
    rediriger('connexion.php');
}

// JOIN récupère le nom du niveau. Le tri place les parties les plus récentes en premier.
$historique = requete(
    'SELECT s.date_partie, n.nom, s.wpm, s.`precision`, s.erreurs, s.duree
     FROM scores s JOIN niveaux n ON n.id = s.niveau_id
     WHERE s.utilisateur_id = ? ORDER BY s.date_partie DESC, s.id DESC',
    [$id]
);

$titre = 'Profil';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1><?= e($compte['pseudo']) ?></h1>
    <h2>Historique</h2>
<?php // L’historique s’affiche dès que le joueur a enregistré une partie. ?>
    <?php $parties = $historique->fetchAll(); ?>
    <?php if (!$parties): ?>
        <p class="empty-state">Ta première partie enregistrée apparaîtra ici.</p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Parties enregistrées">
            <table aria-label="Historique des parties">
                <thead><tr><th scope="col">Date</th><th scope="col">Niveau</th><th scope="col">Mots/min</th><th scope="col">Précision</th><th scope="col">Erreurs</th><th scope="col">Durée</th></tr></thead>
                <tbody>
                <?php foreach ($parties as $partie): ?>
                    <tr>
                        <td><?= e(date('d/m/Y H:i', strtotime($partie['date_partie']))) ?></td>
                        <td><?= e($partie['nom']) ?></td>
                        <td><?= (int) $partie['wpm'] ?></td>
                        <td><?= (int) $partie['precision'] ?> %</td>
                        <td><?= (int) $partie['erreurs'] ?></td>
                        <td><?= e(str_replace('.', ',', $partie['duree'])) ?> s</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
