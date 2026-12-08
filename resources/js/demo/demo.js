/**
 * Démo statique (mode visiteur, GitHub Pages) : mêmes composants d'exercices que l'application,
 * mais sans serveur ni compte. Alpine vient du paquet Livewire (pas de dépendance en plus) ;
 * Livewire n'est pas démarré : `window.livewireScriptConfig` est posé dans la page avant ce module.
 *
 * Les composants poussent leur réponse avec `$wire.$set(…)` : ici, un faux `$wire` l'écrit dans la
 * réponse en cours. Les champs `wire:model` de l'application sont exportés en `data-modele` et lus au moment
 * de valider. Rien n'est enregistré : pas de parcours, pas de score, pas de progression.
 */
import { Alpine } from '../../../vendor/livewire/livewire/dist/livewire.esm';
import '../exercices';
import { corriger, estRepondu } from './correction.js';

const PAR_PARTIE = 8;
const CLE_UNIVERS = 'cm1-demo-univers';
const UNIVERS = ['explorateurs', 'enqueteurs', 'station', 'inventeurs'];

let reponseEnCours = {};

/**
 * Écrit `valeur` dans `cible` au chemin « a.b.c » (les objets intermédiaires sont créés).
 */
function poser(cible, chemin, valeur) {
    const cles = chemin.split('.');
    let objet = cible;

    cles.slice(0, -1).forEach((cle) => {
        if (typeof objet[cle] !== 'object' || objet[cle] === null) {
            objet[cle] = {};
        }

        objet = objet[cle];
    });

    objet[cles.at(-1)] = valeur;
}

const sansPrefixe = (chemin) => chemin.replace(/^reponse\./, '');

Alpine.magic('wire', () => ({
    $set(chemin, valeur) {
        poser(reponseEnCours, sansPrefixe(chemin), structuredClone(valeur));
    },
}));

const melanger = (liste) => {
    const copie = [...liste];

    for (let i = copie.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copie[i], copie[j]] = [copie[j], copie[i]];
    }

    return copie;
};

/**
 * Tirage d'une partie : types variés en tête, jamais deux fois le même exercice.
 */
function tirer(exercices, nombre) {
    const parType = new Map();

    melanger(exercices).forEach((exercice) => parType.set(exercice.t, [...(parType.get(exercice.t) ?? []), exercice]));

    const tirage = [];
    const files = melanger([...parType.values()]);

    while (tirage.length < nombre && files.some((file) => file.length)) {
        files.forEach((file) => file.length && tirage.length < nombre && tirage.push(file.shift()));
    }

    return melanger(tirage);
}

Alpine.data('demo', ({ matieres, base }) => ({
    matieres,
    ecran: 'accueil',
    matiere: null,
    donnees: null,
    notion: null,
    partie: [],
    position: 0,
    correction: null,
    indice: false,
    message: '',
    chargement: false,
    univers: document.body.dataset.univers,

    init() {
        const memorise = localStorage.getItem(CLE_UNIVERS);

        if (UNIVERS.includes(memorise)) {
            this.changerUnivers(memorise);
        }
    },

    /**
     * L'univers ne change que l'habillage (attribut sur <body>) ; il est retenu sur cet appareil.
     */
    changerUnivers(univers) {
        this.univers = univers;
        document.body.dataset.univers = univers;
        localStorage.setItem(CLE_UNIVERS, univers);
    },

    get exercice() {
        return this.partie[this.position] ?? null;
    },

    get html() {
        return this.correction ? this.exercice.c : this.exercice.h;
    },

    get titreRetour() {
        if (!this.correction) {
            return '';
        }

        return this.correction.correct ? 'Exact !' : this.correction.score > 0 ? 'Presque.' : 'Raté, mais maintenant tu sais.';
    },

    get etatRetour() {
        if (!this.correction) {
            return null;
        }

        return this.correction.correct ? 'juste' : this.correction.score > 0 ? 'moitie' : 'pasencore';
    },

    nomNotion(index) {
        return this.donnees?.notions[index]?.titre ?? '';
    },

    async choisirMatiere(matiere) {
        this.chargement = true;
        this.matiere = matiere;
        this.donnees = await fetch(`${base}donnees/${matiere.slug}.json`).then((reponse) => reponse.json());
        this.chargement = false;
        this.ecran = 'matiere';
        window.scrollTo({ top: 0 });
    },

    jouer(notion = null) {
        this.notion = notion;
        const candidats = this.donnees.exercices.filter((exercice) => notion === null || exercice.n === notion);
        this.partie = tirer(candidats, PAR_PARTIE);
        this.position = 0;
        this.ecran = 'jeu';
        this.preparer();
    },

    preparer() {
        reponseEnCours = {};
        this.correction = null;
        this.indice = false;
        this.message = '';
        this.hamster('neutre');
        window.scrollTo({ top: 0 });
    },

    /**
     * Lit les champs exportés en `data-modele` (saisie courte, trous, radios…) dans la réponse.
     */
    lireChamps() {
        this.$refs.zone.querySelectorAll('[data-modele]').forEach((champ) => {
            if ((champ.type === 'radio' || champ.type === 'checkbox') && !champ.checked) {
                return;
            }

            poser(reponseEnCours, sansPrefixe(champ.dataset.modele), champ.value);
        });
    },

    valider() {
        if (this.correction) {
            this.suivant();

            return;
        }

        this.lireChamps();
        const { t: type, p: payload, s: solution } = this.exercice;

        if (!estRepondu(type, payload, reponseEnCours)) {
            this.message = 'Termine l’exercice avant de valider.';

            return;
        }

        this.message = '';
        this.correction = corriger(type, payload, solution, reponseEnCours);
        this.hamster(this.correction.correct ? 'succes' : this.correction.score > 0 ? 'encouragement' : 'erreur');
    },

    suivant() {
        if (this.position + 1 >= this.partie.length) {
            this.ecran = 'fin';
            this.hamster('celebration');
            window.scrollTo({ top: 0 });

            return;
        }

        this.position++;
        this.preparer();
    },

    accueil() {
        this.ecran = 'accueil';
        this.matiere = null;
        this.donnees = null;
        this.hamster('neutre');
    },

    hamster(humeur) {
        this.$nextTick(() => {
            document.querySelectorAll('[data-demo-hamster] .hamster-sprite').forEach((sprite) => Alpine.$data(sprite).jouer?.(humeur));
        });
    },
}));

Alpine.start();
