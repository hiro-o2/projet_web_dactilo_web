<?php
require __DIR__ . '/includes/bootstrap.php';

// Charge les niveaux et ignore le filtre si le niveau demandé est inconnu.
$niveaux = db()->query('SELECT id, nom FROM niveaux ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
// Le paramètre niveau vient de l’URL, par exemple ?niveau=3. Une valeur absente ou inconnue affiche tous les niveaux.
$filtre = filter_input(INPUT_GET, 'niveau', FILTER_VALIDATE_INT);
$filtre = isset($niveaux[$filtre]) ? $filtre : null;

// Le premier score de chaque joueur dans chaque niveau est son meilleur score pour ce niveau.
$sql = 'SELECT u.id AS joueur_id, u.pseudo, n.nom, s.niveau_id, s.wpm, s.`precision`
        FROM scores s
        JOIN utilisateurs u ON u.id = s.utilisateur_id
        JOIN niveaux n ON n.id = s.niveau_id';
// Si le joueur a choisi un niveau, ajoute le filtre et transmet sa valeur à PDO.
$parametres = [];
if ($filtre !== null) {
    $sql .= ' WHERE s.niveau_id = ?';
    $parametres[] = $filtre;
}
$sql .= ' ORDER BY s.wpm DESC, s.`precision` DESC, s.id ASC';

$scores = requete($sql, $parametres);
$joueurs = [];
// Mémorise les couples joueur et niveau déjà affichés.
$meilleursScores = [];
while ($score = $scores->fetch()) {
    $joueurId = $score['joueur_id'];
    $niveauId = $score['niveau_id'];
    if (!isset($meilleursScores[$joueurId][$niveauId])) {
        $joueurs[] = $score;
        $meilleursScores[$joueurId][$niveauId] = true;
    }
}

// Affiche une seule fois la confirmation déposée par le formulaire de score.
$message = $_SESSION['message_score'] ?? '';
unset($_SESSION['message_score']);
$titre = 'Classement';
require __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <h1>Classement</h1>
    <p class="muted">Le meilleur score de chaque joueur par niveau.</p>
    <?php if ($message): ?>
        <p class="message" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <form class="filter" method="get">
        <label class="field">Niveau
            <select name="niveau">
                <option value="">Tous les niveaux</option>
                <?php foreach ($niveaux as $id => $nom): ?>
                    <option value="<?= (int) $id ?>" <?= $id === $filtre ? 'selected' : '' ?>><?= e($nom) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Afficher</button>
    </form>
<?php // Affiche le classement ou un message si aucun joueur ne correspond au filtre. ?>
    <?php if (!$joueurs): ?>
        <p class="empty-state">Aucun score enregistré pour cette sélection.</p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Scores du classement">
            <table aria-label="Classement des joueurs">
                <thead><tr><th scope="col">Position</th><th scope="col">Pseudonyme</th><th scope="col">Mots/min</th><th scope="col">Précision</th><th scope="col">Niveau</th></tr></thead>
                <tbody>
                <?php foreach ($joueurs as $position => $joueur): ?>
                    <tr>
                        <td><span class="rank"><?= $position + 1 ?></span></td>
                        <td><?= e($joueur['pseudo']) ?></td>
                        <td><?= (int) $joueur['wpm'] ?></td>
                        <td><?= (int) $joueur['precision'] ?> %</td>
                        <td><?= e($joueur['nom']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
