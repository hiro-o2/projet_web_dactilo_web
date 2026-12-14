# Réviser Typeflow Minimal

## Le parcours d’une partie

Le choix d’un niveau envoie son identifiant par GET. PHP demande à MariaDB un texte de ce niveau avec `WHERE n.id = ? ORDER BY RAND() LIMIT 1`. Le texte apparaît dans un paragraphe. Le joueur le recopie dans un `textarea`. Le script place chaque caractère du modèle dans un `span` pour le colorer individuellement. Une lettre correcte s’affiche en vert. La première erreur reste en rouge et les caractères suivants sont ignorés jusqu’à sa correction. Le chronomètre continue. La première saisie lance le chrono. La partie finit à la copie exacte ou à l’expiration du temps. Le bilan s’ouvre dans une boîte `dialog` native. Son formulaire `method="dialog"` ferme la fenêtre.

Une erreur correspond à un caractère qui diffère du caractère à la même position. Les caractères supplémentaires comptent comme des erreurs. Corriger la copie efface donc l’erreur du résultat. La vitesse vaut `caractères corrects × 12 000 ÷ durée en ms`. La précision vaut `caractères corrects × 100 ÷ caractères saisis`, ou 100 % lorsque la saisie est vide. Un mot conventionnel vaut cinq caractères. La durée retenue pour le score est d’au moins une seconde.

Un membre clique sur **Enregistrer et voir le classement** dans le bilan. Le formulaire transmet la copie, la durée, l’identifiant du texte, l’identifiant de la partie et le jeton CSRF. PHP relit le texte en base, compare les caractères, recalcule les statistiques et enregistre la ligne. PHP redirige ensuite vers le classement du niveau joué. La durée vient du navigateur. Le serveur vérifie ses bornes et exige une copie exacte pour une fin anticipée. Un invité voit son résultat directement.

## Les fichiers

| Fichier | Rôle |
|---|---|
| `index.php` | Lit le niveau dans l’URL, choisit un texte et affiche le formulaire, le paragraphe et la zone de copie. |
| `js/script.js` | Chronomètre la copie et affiche le résultat. |
| `css/style.css` | Centre la page, met en forme les formulaires et permet de faire défiler les tableaux étroits. |
| `config/database.php` | `db()` ouvre une connexion PDO lors du premier appel. `requete()` prépare et exécute le SQL avec ses paramètres. |
| `includes/bootstrap.php` | Démarre la session, journalise les erreurs inattendues et définit les fonctions communes. |
| `includes/header.php` et `includes/footer.php` | Contiennent la navigation et la structure commune des pages. |
| `inscription.php` | Valide les champs, hache le mot de passe puis insère le compte. La contrainte d’unicité couvre l’e-mail et le pseudo. |
| `connexion.php` | Recherche l’e-mail, utilise `password_verify()` et renouvelle l’identifiant de session. |
| `deconnexion.php` | Vérifie le POST, expire le cookie puis détruit la session. |
| `enregistrer_score.php` | Vérifie l’identité, le jeton, l’identifiant de partie et la durée. Recalcule les valeurs et insère le score. La contrainte unique gère le double envoi. |
| `profil.php` | Charge le compte et affiche les parties du membre, de la plus récente à la plus ancienne. |
| `classement.php` | Trie les scores par vitesse, précision puis ancienneté. PHP garde le meilleur score de chaque joueur dans chaque niveau. Un joueur peut donc apparaître plusieurs fois dans la vue générale. Le filtre limite les scores au niveau choisi. La page affiche la confirmation après l’enregistrement. |
| `database.sql` | Définit les quatre tables `utilisateurs`, `niveaux`, `textes` et `scores` ainsi que les textes initiaux. |
| `README.md` et `REVISION.md` | Décrivent l’installation et le code. |

## Les fonctions JavaScript

| Fonction | Rôle |
|---|---|
| `compter()` | Utilise `Array.from()` pour découper la copie en points de code Unicode, puis compare les caractères avec une boucle `for`, colore les lettres du modèle et compte les caractères en trop. |
| `actualiserChrono()` | Calcule le temps restant avec `Date.now()`. L’intervalle rafraîchit l’affichage toutes les 100 ms. |
| `afficherScore(duree, score)` | Affiche immédiatement les statistiques de la copie. |
| `terminer(duree, score)` | Arrête l’intervalle, fige le champ, affiche les statistiques, active le bouton des membres et ouvre le bilan. |
| `jouer()` | Répond à l’événement `input`, lance le chrono au premier appel et termine si le temps est écoulé ou la copie exacte. |

## Notions à expliquer

- `$_SESSION` garde l’identifiant du joueur côté serveur. Les paramètres du cookie sont définis dans `bootstrap.php`.
- `csrf()` produit un jeton associé à la session. `verifierPost()` contrôle le mode POST et le jeton. `champ()` rejette les valeurs qui ne sont pas des chaînes. `rediriger()` crée une nouvelle requête GET après le POST.
- `e()` applique `htmlspecialchars()` aux données intégrées dans le HTML. PDO utilise des paramètres SQL avec `prepare()` et `execute()`.
- `password_hash()` stocke une empreinte et `password_verify()` vérifie le mot de passe saisi. Le formulaire transmet la saisie via HTTPS.
- `JOIN` relie un score à son niveau et à son joueur. La paire joueur et identifiant de partie est unique en base.

## Modifications à montrer devant le professeur

- Changer la couleur de la zone à recopier dans `css/style.css`, règle `#texte`.
- Augmenter la hauteur du champ dans `index.php`, attribut `rows` du `textarea`.
- Changer la vitesse de rafraîchissement dans `js/script.js`, ligne avec `setInterval`. La mesure réelle reste calculée par `Date.now()`.
- Modifier la durée du niveau Initiation sur une base de test avec `UPDATE niveaux SET duree = 35 WHERE id = 1`. Dans `database.sql`, modifier la ligne Initiation agit sur une installation neuve.
- Ajouter une colonne au tableau dans `profil.php`. Ajouter la donnée à la requête SQL, puis à l’en-tête et aux lignes du tableau.
