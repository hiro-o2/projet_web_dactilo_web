<?php
require __DIR__ . '/includes/bootstrap.php';

// La liste alimente le menu déroulant. GET fournit le niveau choisi.
// Sans niveau valide, la page affiche seulement le menu.
$niveaux = db()->query('SELECT id, nom FROM niveaux ORDER BY id')->fetchAll();
$niveau = filter_input(INPUT_GET, 'niveau', FILTER_VALIDATE_INT);
$exercice = false;
if ($niveau > 0) {
    // Le niveau vient de l’URL. PDO le transmet séparément du SQL.
    $requete = db()->prepare(
        'SELECT t.id, t.contenu, n.nom, n.duree FROM textes t
         JOIN niveaux n ON n.id = t.niveau_id
         WHERE n.id = ? ORDER BY RAND() LIMIT 1'
    );
    $requete->execute([$niveau]);
    $exercice = $requete->fetch();
}

// Le titre est lu par l’en-tête commun avant l’affichage du formulaire.
$titre = 'Accueil';
require __DIR__ . '/includes/header.php';
?>
<section class="home-intro<?= $exercice ? ' home-intro-compact' : '' ?>" aria-labelledby="page-title">
    <h1 id="page-title">Test de dactylographie</h1>
    <?php if (!$exercice): ?>
        <p>Recopie un texte chronométré pour mesurer ta vitesse de frappe et ta précision.</p>
    <?php endif; ?>
</section>

<?php if ($exercice): ?>
    <section class="panel exercise" aria-labelledby="exercise-title">
        <div class="exercise-heading">
            <div>
                <h2 id="exercise-title">Texte à recopier</h2>
                <p class="muted"><?= e($exercice['nom']) ?></p>
            </div>
            <p class="timer"><span>Temps restant</span><strong><span id="temps"><?= (int) $exercice['duree'] ?></span> s</strong></p>
        </div>
        <p id="texte"><?= e($exercice['contenu']) ?></p>

        <?php // Le textarea fournit la copie. Les champs cachés identifient la partie et transmettent sa durée. ?>
        <form class="typing-form" method="post" action="enregistrer_score.php" id="form-score">
            <div class="field">
                <label for="saisie">Ta saisie</label>
                <p class="muted" id="saisie-aide">Le chronomètre démarre à la première saisie.</p>
                <textarea id="saisie" name="saisie" rows="3" aria-describedby="saisie-aide etat" maxlength="1000"
                          spellcheck="false" autocomplete="off" autocapitalize="off"></textarea>
            </div>
            <dl class="stats" id="resultat">
                <div><dt>Mots par minute</dt><dd id="score-wpm">0</dd></div>
                <div><dt>Précision</dt><dd><span id="score-precision">100</span> %</dd></div>
                <div><dt>Erreurs</dt><dd id="score-erreurs">0</dd></div>
            </dl>
            <p class="muted" id="etat" role="status"></p>
            <?php if (isset($_SESSION['utilisateur_id'])): ?>
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="texte" value="<?= (int) $exercice['id'] ?>">
                <input type="hidden" name="partie" value="<?= bin2hex(random_bytes(16)) ?>-1">
                <input type="hidden" name="duree_ms" id="duree">
                <button type="submit" id="enregistrer" disabled>Enregistrer et voir le classement</button>
            <?php endif; ?>
        </form>
    </section>
    <?php // Le bouton du bilan soumet form-score grâce à son attribut form. ?>
    <dialog id="bilan" aria-labelledby="titre-bilan">
        <h2 id="titre-bilan">Partie terminée</h2>
        <p class="muted" id="statistiques-finales"></p>
        <?php if (isset($_SESSION['utilisateur_id'])): ?>
            <button type="submit" form="form-score" id="enregistrer-bilan" disabled>
                Enregistrer et voir le classement
            </button>
        <?php endif; ?>
        <form method="dialog">
            <button class="button-secondary">Fermer</button>
        </form>
    </dialog>
    <?php // defer attend que le HTML existe. La date de modification actualise l’adresse en cas de nouveau script. ?>
    <script src="js/script.js?v=<?= filemtime(__DIR__ . '/js/script.js') ?>" defer></script>
<?php endif; ?>

<div<?= !$exercice ? ' class="home-grid"' : '' ?>>
    <section class="panel level-panel<?= $exercice ? ' level-panel-compact' : '' ?>" aria-labelledby="level-title">
        <div>
            <h2 id="level-title">Choisis ton niveau</h2>
            <?php if (!$exercice): ?>
                <p class="muted">Le chronomètre démarre quand tu tapes le premier caractère.</p>
            <?php endif; ?>
        </div>
        <form class="filter" method="get" action="index.php">
            <div class="field">
                <label for="niveau">Niveau</label>
                <select name="niveau" id="niveau">
                    <?php foreach ($niveaux as $option): ?>
                        <option value="<?= (int) $option['id'] ?>" <?php if ($option['id'] == $niveau) echo 'selected'; ?>>
                            <?= e($option['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit"><?= $exercice ? 'Changer de texte' : 'Commencer le test' ?></button>
        </form>
        <?php if (!$exercice && $niveau > 0): ?>
            <p class="message error" role="status">Aucun texte disponible pour ce niveau.</p>
        <?php endif; ?>
    </section>

<?php if (!$exercice): ?>
    <aside class="preview" aria-labelledby="preview-title">
        <p class="preview-label" id="preview-title"><span class="brand-icon" aria-hidden="true"><span></span></span> Aperçu de l’exercice</p>
        <p class="preview-text"><span>Les mots</span><span class="preview-caret" aria-hidden="true"></span> prennent forme, une lettre après l’autre.</p>
        <p class="preview-note">Les caractères corrects s’affichent en vert. Les erreurs sont soulignées.</p>
    </aside>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
