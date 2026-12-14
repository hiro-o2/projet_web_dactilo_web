// Récupère le texte produit par PHP. Chaque span correspond à une position dans le texte.
const modele = document.getElementById('texte');
const texte = Array.from(modele.textContent);
const lettres = [];

// Le modèle affiche les couleurs. Le textarea reste le champ de saisie.
modele.textContent = '';
for (let i = 0; i < texte.length; i++) {
    const lettre = document.createElement('span');
    lettre.textContent = texte[i];
    modele.appendChild(lettre);
    lettres.push(lettre);
}
// Récupère les éléments HTML qui évoluent pendant la partie.
const saisie = document.getElementById('saisie');
const temps = document.getElementById('temps');
const scoreVitesse = document.getElementById('score-wpm');
const scorePrecision = document.getElementById('score-precision');
const scoreErreurs = document.getElementById('score-erreurs');
const etat = document.getElementById('etat');
const bouton = document.getElementById('enregistrer');
// PHP affiche la durée en secondes. Le navigateur mesure la partie en millisecondes.
// debut vaut zéro tant que le joueur n’a pas tapé et chrono mémorise l’intervalle à arrêter.
const dureeMax = Number(temps.textContent) * 1000;
let debut = 0;
let chrono;
let termine = false;
let erreursCumulees = 0;

// Compare le texte saisi caractère par caractère. Array.from garde les emojis entiers.
function compter() {
    const caracteres = Array.from(saisie.value);
    let corrects = 0;
    let erreurs = 0;
    for (let i = 0; i < lettres.length; i++) {
        if (i >= caracteres.length) {
            lettres[i].className = '';
        } else if (caracteres[i] === texte[i]) {
            lettres[i].className = 'correct';
            corrects++;
        } else {
            // Compte la faute au moment où cette position devient rouge.
            if (lettres[i].className !== 'incorrect') {
                erreursCumulees++;
            }
            lettres[i].className = 'incorrect';
            erreurs++;
        }
    }
    if (caracteres.length > texte.length) {
        erreurs += caracteres.length - texte.length;
    }
    return {corrects, erreurs};
}

// Mesure le temps écoulé même si le navigateur retarde un rafraîchissement.
function actualiserChrono() {
    const duree = Date.now() - debut;
    const restant = dureeMax - duree;
    if (restant <= 0) {
        terminer(dureeMax, compter());
    } else {
        temps.textContent = Math.ceil(restant / 1000);
    }
}

// Affiche les statistiques en direct et au bilan.
function afficherScore(duree, score) {
    if (duree < 1000) {
        duree = 1000;
    }
    // Convertit en mots par minute. 12 000 correspond à 60 000 millisecondes divisées par cinq caractères.
    const wpm = Math.round(score.corrects * 12000 / duree);
    const total = score.corrects + score.erreurs;
    let precision = 100;
    // Une copie vide garde la précision initiale et évite une division par zéro.
    if (total > 0) {
        precision = Math.round(score.corrects * 100 / total);
    }
    scoreVitesse.textContent = wpm;
    scorePrecision.textContent = precision;
    scoreErreurs.textContent = erreursCumulees;
    return {wpm, precision};
}

// Fige la saisie. Le serveur recalculera les statistiques à l’enregistrement.
function terminer(duree, score) {
    clearInterval(chrono);
    termine = true;
    saisie.readOnly = true;
    if (duree < 1000) {
        duree = 1000;
    }
    temps.textContent = Math.ceil((dureeMax - duree) / 1000);
    const bilan = afficherScore(duree, score);
    etat.textContent = 'Partie terminée.';
    // Le bouton existe pour les membres. La durée est envoyée avec la copie par formulaire POST.
    if (bouton) {
        document.getElementById('duree').value = duree;
        bouton.disabled = false;
        document.getElementById('enregistrer-bilan').disabled = false;
    }
    document.getElementById('statistiques-finales').textContent =
        `${bilan.wpm} mots/min · ${bilan.precision} % de précision · Erreurs : ${erreursCumulees} · ${duree / 1000} s`;
    document.getElementById('bilan').showModal();
}

// La première saisie lance le chrono. Une copie exacte termine la partie.
function jouer() {
    if (termine) {
        return;
    }
    if (debut === 0) {
        debut = Date.now();
        etat.textContent = 'Partie en cours.';
        chrono = setInterval(actualiserChrono, 100);
    }
    // Garde la première faute visible, puis attend sa correction.
    const caracteres = Array.from(saisie.value);
    for (let i = 0; i < caracteres.length; i++) {
        if (caracteres[i] !== texte[i]) {
            if (i + 1 < caracteres.length) {
                saisie.value = caracteres.slice(0, i + 1).join('');
            }
            break;
        }
    }

    const duree = Date.now() - debut;
    const score = compter();
    if (duree >= dureeMax) {
        terminer(dureeMax, score);
    } else if (score.corrects === texte.length && score.erreurs === 0) {
        terminer(duree, score);
    } else {
        afficherScore(duree, score);
    }
}

// input se déclenche quand le contenu du textarea change.
saisie.addEventListener('input', jouer);
