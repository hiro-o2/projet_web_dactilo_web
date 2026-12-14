# Comment fonctionnent les formulaires POST de Typeflow

Ce document suit le parcours d’un joueur qui crée un compte, se connecte puis se déconnecte. Les trois actions sont traitées par PHP. Le navigateur envoie directement les formulaires HTML.

## 1. Du formulaire HTML à PHP

Quand tu ouvres [inscription.php](inscription.php) ou [connexion.php](connexion.php), le navigateur envoie une requête **GET**. PHP affiche alors la page et ses champs. Quand tu appuies sur le bouton, `<form method="post">` envoie une requête **POST**. Sans attribut `action`, cette requête revient à la page qui contient le formulaire. Le formulaire de déconnexion indique explicitement `action="deconnexion.php"`.

L’attribut `name` est le nom de la donnée envoyée. Par exemple, `name="email"` donne la valeur `$_POST['email']` côté PHP. Dans ce projet, `champ('email')` lit cette valeur et renvoie une chaîne vide si le champ manque ou si une autre forme de donnée a été envoyée. `required`, `maxlength` et les types HTML aident le joueur à remplir le formulaire. Les contrôles PHP vérifient ensuite les valeurs reçues.

Chaque formulaire ajoute un champ caché nommé `csrf`. [includes/bootstrap.php](includes/bootstrap.php) crée sa valeur aléatoire avec `csrf()` et la conserve en session. `verifierPost()` contrôle que la méthode est bien POST puis compare le jeton envoyé à celui de la session avec `hash_equals()`. Un jeton manquant ou différent produit une réponse **403** avec « Formulaire expiré. Rechargez la page. ». Une méthode incorrecte produit une réponse **405** si elle arrive à ce contrôle. Tu peux donc ouvrir la page de connexion normalement en GET. En revanche, ouvrir directement `deconnexion.php` en GET ne ferme pas la session.

## 2. Inscription

Dans [inscription.php](inscription.php), le navigateur transmet le pseudo, l’e-mail, le mot de passe, sa confirmation et le jeton CSRF.

1. PHP vérifie le jeton. Il retire les espaces autour du pseudo et de l’adresse, puis met l’adresse en minuscules.
2. Il vérifie que le pseudo contient de 3 à 30 lettres, marques d’accent, chiffres, tirets ou underscores. Il valide l’adresse, contrôle que le mot de passe contient de 8 à 72 **octets**, sans caractère nul, puis vérifie la confirmation. Un caractère accentué peut occuper plusieurs octets.
3. `password_hash($motDePasse, PASSWORD_DEFAULT)` crée une empreinte. PHP transmet le pseudo, l’e-mail et cette empreinte à PDO dans une requête préparée `INSERT INTO utilisateurs`. Les trois `?` reçoivent les trois valeurs dans l’ordre.
4. Dans [database.sql](database.sql), les contraintes `UNIQUE` couvrent le pseudo et l’e-mail. Si MariaDB signale un doublon avec le code 1062, la page affiche un message et laisse corriger le formulaire. Les autres erreurs SQL sont prises en charge par le gestionnaire commun.
5. Après une insertion réussie, PHP place `compte_cree` dans la session et redirige vers `connexion.php`. Cette page affiche la confirmation une fois, puis supprime le marqueur. Le joueur se connecte ensuite en saisissant ses identifiants.

Si la validation échoue, PHP réaffiche le pseudo et l’e-mail avec `e()`, qui échappe les caractères spéciaux pour le HTML. Les champs de mot de passe sont à ressaisir.

## 3. Connexion

Dans [connexion.php](connexion.php), PHP applique la même normalisation à l’e-mail qu’à l’inscription. Après avoir contrôlé le format de l’adresse et la taille du mot de passe, il recherche le compte.

```sql
SELECT id, mot_de_passe FROM utilisateurs WHERE email = ?
```

La colonne `mot_de_passe` contient l’empreinte enregistrée. `fetch()` récupère la ligne du compte si elle existe. `password_verify()` vérifie le mot de passe saisi à partir de cette empreinte. Une adresse inconnue et un mauvais mot de passe donnent le même message, « Adresse e-mail ou mot de passe incorrect. ».

Si la vérification réussit, `session_regenerate_id(true)` attribue un nouvel identifiant à la session. PHP remplace ensuite les données de session par un tableau contenant `utilisateur_id`, l’identifiant du compte dans la base. Il redirige vers [profil.php](profil.php).

Au chargement des pages suivantes, PHP retrouve la session avec son cookie. [includes/header.php](includes/header.php) vérifie que `utilisateur_id` existe et affiche alors les liens **Profil** et **Déconnexion**. Sans cet identifiant, la navigation propose **Connexion** et **Inscription**.

## 4. Déconnexion

Le bouton dans l’en-tête soumet un formulaire POST vers [deconnexion.php](deconnexion.php). Le formulaire envoie le jeton CSRF et la page le contrôle avant de modifier la session.

1. `$_SESSION = []` vide les données accessibles au script.
2. `setcookie()` renvoie le cookie de session avec une date d’expiration passée. Le chemin et le domaine reprennent ceux du cookie existant pour que le navigateur supprime le bon cookie.
3. `session_destroy()` détruit la session côté serveur. PHP redirige vers l’accueil. Les comptes et les scores restent en base.

## 5. Les fonctions communes à expliquer à l’oral

| Fonction | Rôle |
|---|---|
| `champ()` | Lit une valeur texte envoyée dans `$_POST`. |
| `csrf()` | Crée ou retrouve le jeton de la session. |
| `verifierPost()` | Vérifie la méthode POST et le jeton avant le traitement. |
| `e()` | Échappe une valeur au moment de l’afficher en HTML. |
| `db()` | Ouvre la connexion PDO à la première requête SQL de la page, avec la configuration privée du serveur. |
| `requete()` | Prépare le SQL et transmet les valeurs séparément. |
| `rediriger()` | Renvoie une réponse HTTP **303**, puis arrête le script. Le navigateur ouvre la page de destination en GET, ce qui évite de renvoyer le formulaire en l’actualisant. |

Les cinq fonctions HTTP et HTML sont dans [includes/bootstrap.php](includes/bootstrap.php). Les deux fonctions PDO sont dans [config/database.php](config/database.php).

**À retenir pour la présentation** — La base conserve le compte et l’empreinte du mot de passe. La session côté serveur contient l’identifiant du joueur connecté. Le cookie transporte l’identifiant de cette session. Le jeton CSRF sert à vérifier les formulaires reçus.
