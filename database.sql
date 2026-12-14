-- Initialise la base avec un encodage qui couvre les accents et les caractères spéciaux.
CREATE DATABASE IF NOT EXISTS typeflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE typeflow;

-- Comptes des joueurs. Le pseudo et l’adresse sont uniques, et le mot de passe est stocké sous forme de hachage.
-- La clé primaire identifie chaque compte. AUTO_INCREMENT attribue son identifiant à l’insertion.
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pseudo VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(254) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_inscription TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Niveaux disponibles avec leur durée maximale en secondes.
CREATE TABLE IF NOT EXISTS niveaux (
    id TINYINT UNSIGNED PRIMARY KEY,
    nom VARCHAR(40) NOT NULL UNIQUE,
    description VARCHAR(120) NOT NULL,
    -- La durée est exprimée en secondes. Pour un niveau existant, utilise un UPDATE ciblé par son id.
    duree SMALLINT UNSIGNED NOT NULL CHECK (duree > 0)
) ENGINE=InnoDB;

-- Chaque texte à recopier est associé à un niveau.
-- Un niveau peut proposer plusieurs textes. La clé étrangère rattache chaque texte à son niveau.
CREATE TABLE IF NOT EXISTS textes (
    id SMALLINT UNSIGNED PRIMARY KEY,
    niveau_id TINYINT UNSIGNED NOT NULL,
    contenu VARCHAR(500) NOT NULL CHECK (CHAR_LENGTH(contenu) > 0),
    FOREIGN KEY (niveau_id) REFERENCES niveaux(id)
) ENGINE=InnoDB;

-- Historique des résultats. La paire utilisateur et partie empêche les doublons.
-- Chaque ligne associe un joueur à un niveau et conserve les valeurs de sa partie.
CREATE TABLE IF NOT EXISTS scores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    niveau_id TINYINT UNSIGNED NOT NULL,
    -- La partie est identifiée par un préfixe de page et un numéro, transmis par JavaScript.
    partie VARCHAR(42) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    wpm SMALLINT UNSIGNED NOT NULL,
    `precision` TINYINT UNSIGNED NOT NULL CHECK (`precision` <= 100),
    erreurs SMALLINT UNSIGNED NOT NULL,
    duree DECIMAL(6,3) NOT NULL CHECK (duree >= 1),
    date_partie TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- La contrainte UNIQUE empêche un second enregistrement pour le même joueur et la même partie.
    UNIQUE (utilisateur_id, partie),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (niveau_id) REFERENCES niveaux(id)
) ENGINE=InnoDB;

-- Données initiales des six niveaux. INSERT IGNORE permet de relancer le chargement.
INSERT IGNORE INTO niveaux (id, nom, description, duree) VALUES
-- Pour changer les durées à la création de la base, modifie le dernier nombre de chaque ligne ci-dessous.
(1, 'Initiation', 'Mots courts et familiers', 30),
(2, 'Débutant', 'Phrases courtes et simples', 30),
(3, 'Intermédiaire', 'Phrases longues et accents', 45),
(4, 'Avancé', 'Ponctuation et majuscules', 45),
(5, 'Expert', 'Textes techniques et code', 60),
(6, 'Extrême', 'Chiffres et caractères spéciaux', 60);

-- Dix textes par niveau, des mots simples aux phrases avec des caractères spéciaux.
INSERT IGNORE INTO textes (id, niveau_id, contenu) VALUES
-- Chaque ligne suit l’ordre id du texte, id du niveau, contenu. Double les apostrophes dans les chaînes SQL.
(1, 1, 'chat chien table chaise salon porte jour nuit lune soleil tapis lit bol lampe mur toit'),
(2, 1, 'pomme poire prune melon tomate carotte salade soupe pain riz sel lait eau verre tasse rose'),
(3, 1, 'bateau mer vague sable plage phare roche port rame vent ciel pluie nuage perle ile barque'),
(4, 1, 'loup ours renard lapin poule canard souris hibou pie panda lion tigre zebu rat mule oie'),
(5, 1, 'main bras pied nez joue dos cou dent doigt jambe veine peau os front genou cheveu'),
(6, 1, 'bleu vert rouge noir gris blanc jaune brun rose mauve beige ocre olive cuivre or sable'),
(7, 1, 'livre page note stylo plume gomme cours ligne mot lettre carte plan cadre copie texte encre'),
(8, 1, 'matin midi soir nuit aube jour lundi mardi jeudi samedi hiver saison an mois date heure'),
(9, 1, 'arbre branche feuille herbe fleur mousse pin chene bouleau tige jardin terre champ fruit graine bois'),
(10, 1, 'vite lent doux dur grand petit rond plat court long haut bas chaud froid large mince'),
(11, 2, 'le chat dort sous la table. le chien attend dans le jardin. ils restent au soleil.'),
(12, 2, 'le train longe la mer. les passagers regardent les bateaux. le vent souffle sur le port.'),
(13, 2, 'la lampe reste sur le bureau. un livre est ouvert devant la tasse. la maison est calme.'),
(14, 2, 'nos amis arrivent ce soir. nous posons les verres sur la table. le pain sort du four.'),
(15, 2, 'la pluie tombe sur le toit. la rue devient sombre. mon voisin ferme la porte.'),
(16, 2, 'ce matin il fait doux. je marche dans le parc. mon sac contient un livre.'),
(17, 2, 'le ballon roule dans la cour. mon cousin court pour le prendre. il revient en riant.'),
(18, 2, 'nous coupons les pommes. le jus coule dans un verre. le repas sera simple ce soir.'),
(19, 2, 'une plume tombe sur le banc. le vent la porte vers la mare. personne ne la voit.'),
(20, 2, 'la porte du garage grince. le chat grimpe sur le mur. le jardin devient calme.'),
(21, 3, 'près de la rivière, les promeneurs observent les reflets dorés du soleil tandis que les feuilles dérivent doucement vers le vieux pont.'),
(22, 3, 'après une journée bien remplie, léa prépare un thé léger et écoute quelques mélodies pour retrouver un peu de sérénité.'),
(23, 3, 'le pâtissier étale la pâte sur le marbre, ajoute des poires mûres et réserve les épluchures pour le compost du jardin.'),
(24, 3, 'à la tombée du jour, les pêcheurs replient leurs filets mouillés et partagent les nouvelles du village près de la jetée.'),
(25, 3, 'la forêt est traversée par un sentier étroit qui mène à un belvédère, où le regard embrasse toute la vallée.'),
(26, 3, 'chaque élève prépare son exposé à partir de notes précises, puis s''exerce à parler avec clarté devant un petit groupe.'),
(27, 3, 'le musée présente une série de gravures anciennes et quelques objets prêtés par des habitants très attachés à leur histoire.'),
(28, 3, 'une légère brume recouvre les prés, mais les oiseaux continuent de chanter dès que les premières lueurs éclairent les haies.'),
(29, 3, 'pour réussir cette recette, mélange d''abord la crème et les œufs, puis verse le tout dans un moule légèrement beurré.'),
(30, 3, 'à l''approche de l''hiver, les jardiniers protègent les jeunes pousses et déplacent les plantes fragiles derrière la véranda.'),
(31, 4, 'Léa referma son carnet : « Nous partirons demain, si le ciel se dégage. » Hugo, perplexe, demanda : « À quelle heure ? »'),
(32, 4, 'Le panneau indiquait « Entrée libre » ; pourtant, la porte était fermée. Fallait-il attendre ou passer par la cour ?'),
(33, 4, 'Marseille, Lyon, Bordeaux : ces étapes jalonnaient son trajet. À chaque départ, Jules revérifiait sa valise.'),
(34, 4, '« Attention ! » cria Alice. Le plateau glissa, les verres vacillèrent, puis tout s''immobilisa (par chance).'),
(35, 4, 'Pourquoi ce silence ? Une minute auparavant, les couloirs résonnaient encore de pas, de rires et de discussions animées.'),
(36, 4, 'Le guide hésita : tourner à gauche, suivre la route, ou reprendre le sentier ? « Suivons la rivière », suggéra Inès.'),
(37, 4, 'Mardi prochain, le théâtre rouvrira ses portes. Au programme : comédie, musique et lectures (entrée sur réservation).'),
(38, 4, 'Les consignes étaient simples : observer, comparer, puis décrire. Pourtant, aucune équipe n''obtint exactement le même résultat.'),
(39, 4, 'À l''arrivée, Nora vérifia trois choses : sa montre, sa carte et ses clés. « Tout y est ! »'),
(40, 4, '« Le train part maintenant ? » demanda Malo. « Presque », répondit l''agente ; il restait juste assez de temps.'),
(41, 5, 'function total(prix, quantite) { return prix * quantite; } Chaque argument représente une donnée reçue par la fonction.'),
(42, 5, 'const noms = personnes.map(personne => personne.nom); Cette transformation renvoie un nouveau tableau de pseudonymes.'),
(43, 5, 'if (nombre % 2 === 0) { console.log("pair"); } Le reste de la division détermine ici la branche exécutée.'),
(44, 5, 'SELECT niveau_id, MAX(wpm) FROM scores GROUP BY niveau_id; Cette requête calcule un maximum pour chaque difficulté.'),
(45, 5, '$requete = $pdo->prepare("SELECT nom FROM niveaux WHERE id = ?"); Le marqueur reçoit ensuite une valeur séparée.'),
(46, 5, 'for (const mot of mots) { compteur += mot.length; } La boucle additionne les longueurs sans modifier le tableau.'),
(47, 5, 'const [premier, second] = valeurs; La décomposition rend les deux premières cases accessibles sous des noms distincts.'),
(48, 5, 'article { display: grid; gap: 12px; } Une grille CSS peut placer des éléments en lignes et en colonnes.'),
(49, 5, 'SELECT LOWER(pseudo) AS nom FROM utilisateurs ORDER BY pseudo ASC; Le tri utilise le pseudonyme d''origine.'),
(50, 5, 'try { ouvrir(); } finally { fermer(); } Le bloc final s''exécute même si la première opération échoue.'),
(51, 6, 'HTTP 200 OK - lot_id=42; progression += 17.5%; valeur = Math.max(0, entree ?? 0); Étape [3/8] validée.'),
(52, 6, 'Commande #4281 : articles=[12, 73, 101]; total=86,40 €; remise=12%; état="prêt"; référence=@atelier_2.'),
(53, 6, 'Coordonnées (48.8566, 2.3522) ; cap=135° ; vitesse=18,5 km/h ; précision=±0,2 m ; zone=A-07.'),
(54, 6, 'Pour tout x ∈ [0; 10], si x ≥ 3 alors f(x)=x²-2*x+1 ; sinon f(x)=0. Tester x={2, 3, 10}.'),
(55, 6, 'let flags = (0x0F & 0x03) | (1 << 4); const ok = flags !== 0 && flags <= 255; // test #071'),
(56, 6, 'Mesures : t=-12,5 °C ; P=1 013 hPa ; humidité=68% ; distance=3,7 km ; erreur < 0,03.'),
(57, 6, 'Adresse fictive : test+42@example.org ; fichier=rapport_03.csv ; paramètres ?tri=asc&limite=25 ; ancre #haut.'),
(58, 6, 'Inventaire [{id: 07, qté: 12}, {id: 19, qté: 3}] ; seuil > 10 ; catégorie="A/B" ; coût=7,50 €.'),
(59, 6, 'Equation : (3x+2)/(x-4) ≠ 0 ; intervalle ]-∞; 4[ ; delta=√25=5 ; tolérance=10^-3.'),
(60, 6, 'Calcul #9 : A={1, 2, 3}, B={2, 4}, A∩B={2}, A∪B={1, 2, 3, 4} ; résultat ≠ ∅.');
