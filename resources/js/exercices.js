/**
 * Composants Alpine des exercices interactifs (phase 5).
 *
 * Alpine est fourni par Livewire : on n'importe pas Alpine, on enregistre nos composants
 * sur l'événement `alpine:init` (Livewire démarre Alpine au DOMContentLoaded, après ce module).
 *
 * Les réponses sont poussées dans la séance avec `$wire.$set(…, false)` : rien ne part au serveur
 * avant le clic sur « Valider ». Sans `modele` (aperçu admin), rien n'est synchronisé.
 */
import Sortable from 'sortablejs';
import { dessinLibre } from './dessin';
import { geometrie } from './geometrie';
import { compteEstBon, horloge, lettres, monnaie, tablette } from './jeux';
import { memory } from './memory';
import { programmation } from './programmation';
import { scene } from './scenes';

/**
 * Glisser-déposer entre des zones `[data-zone]` contenant des éléments `[data-element="{id}"]`.
 *
 * - `data-cible="ordre"` : chemin de la réponse alimenté par la zone (liste des ids dans l'ordre).
 * - `data-unique` : la zone ne garde qu'un élément (un dépôt sur une zone pleine échange les éléments)
 *   et la réponse vaut l'id seul (ou null).
 * - Une zone sans `data-cible` (la réserve) n'alimente rien.
 */
function glisserDeposer({ modele = null } = {}) {
    return {
        sortables: [],

        init() {
            const groupe = `glisser-${Math.random().toString(36).slice(2)}`;

            this.sortables = [...this.$el.querySelectorAll('[data-zone]')].map((zone) =>
                Sortable.create(zone, {
                    group: groupe,
                    draggable: '[data-element]',
                    animation: 150,
                    ghostClass: 'opacity-40',
                    onAdd: (evenement) => this.echanger(evenement),
                    onSort: () => this.synchroniser(),
                }),
            );

            this.synchroniser();
        },

        destroy() {
            this.sortables.forEach((sortable) => sortable.destroy());
        },

        /**
         * Sur une zone `data-unique` déjà occupée, l'ancien élément part là d'où vient le nouveau.
         */
        echanger({ to, from, item }) {
            if (!('unique' in to.dataset)) {
                return;
            }

            to.querySelectorAll('[data-element]').forEach((element) => {
                if (element !== item) {
                    from.appendChild(element);
                }
            });
        },

        synchroniser() {
            if (!modele) {
                return;
            }

            this.$el.querySelectorAll('[data-zone][data-cible]').forEach((zone) => {
                const ids = [...zone.querySelectorAll('[data-element]')].map((element) => Number(element.dataset.element));

                this.$wire.$set(`${modele}.${zone.dataset.cible}`, 'unique' in zone.dataset ? (ids[0] ?? null) : ids, false);
            });
        },
    };
}

/**
 * Point à placer sur une droite graduée (clic, glisser ou flèches du clavier), aimanté à `precision`.
 */
function droiteGraduee({ modele = null, min, max, precision, valeur = null, x0, x1 }) {
    return {
        valeur,
        glisse: false,

        get x() {
            return this.valeur === null ? null : x0 + ((this.valeur - min) / (max - min)) * (x1 - x0);
        },

        placer(evenement) {
            const svg = this.$refs.svg;
            const point = svg.createSVGPoint();
            point.x = evenement.clientX;
            point.y = evenement.clientY;
            const { x } = point.matrixTransform(svg.getScreenCTM().inverse());

            this.fixer(min + ((x - x0) / (x1 - x0)) * (max - min));
        },

        deplacer(pas) {
            this.fixer((this.valeur ?? min) + pas * precision);
        },

        fixer(brute) {
            const bornee = Math.min(max, Math.max(min, brute));
            const aimantee = min + Math.round((bornee - min) / precision) * precision;

            this.valeur = Number(aimantee.toFixed(6));

            if (modele) {
                this.$wire.$set(`${modele}.valeur`, this.valeur, false);
            }
        },
    };
}

/**
 * Lecture à voix haute par la synthèse vocale du navigateur (Web Speech API), sans aucun service distant.
 */
function lectureAVoixHaute({ texte, langue }) {
    return {
        disponible: 'speechSynthesis' in window,
        enCours: false,

        lire(vitesse = 1) {
            if (!this.disponible) {
                return;
            }

            const enonce = new SpeechSynthesisUtterance(texte);
            enonce.lang = langue;
            enonce.rate = vitesse;
            enonce.voice = window.speechSynthesis.getVoices().find((voix) => voix.lang.replace('_', '-').startsWith(langue)) ?? null;
            enonce.onend = () => (this.enCours = false);
            enonce.onerror = () => (this.enCours = false);

            window.speechSynthesis.cancel();
            this.enCours = true;
            window.speechSynthesis.speak(enonce);
        },

        destroy() {
            if (this.disponible) {
                window.speechSynthesis.cancel();
            }
        },
    };
}

/**
 * Opération posée : après un chiffre tapé, le curseur passe à la case de gauche (on calcule de droite à gauche).
 * La virgule du résultat se place en touchant l'espace entre deux cases (un second toucher l'enlève).
 */
function calculPose({ modele = null, virgule = null } = {}) {
    return {
        virgule,

        suivante(evenement) {
            const champ = evenement.target;

            if (champ.value.length === 0) {
                return;
            }

            const ligne = [...champ.closest('[data-ligne]').querySelectorAll('input[data-case]')];
            const precedente = ligne[ligne.indexOf(champ) - 1];

            precedente?.focus();
            precedente?.select();
        },

        placerVirgule(colonne) {
            this.virgule = this.virgule === colonne ? null : colonne;

            if (modele) {
                this.$wire.$set(`${modele}.virgule`, this.virgule, false);
            }
        },
    };
}

/**
 * Fond SVG à zones (carte, schéma). Mode `cliquer` : la zone touchée est la réponse.
 * Mode `etiquettes` : toucher une étiquette, puis sa zone ; une zone ne garde qu'une étiquette
 * (l'ancienne retourne dans la réserve) ; toucher une étiquette posée la reprend.
 */
function zonesSvg({ modele = null, mode, actives, etiquettes = [], ordre = [], positions, noms }) {
    return {
        etiquettes,
        positions,
        zone: null,
        choisie: null,
        placements: etiquettes.map(() => null),

        get reserve() {
            return ordre.filter((rang) => this.placements[rang] === null);
        },

        get aide() {
            if (mode === 'cliquer') {
                return this.zone === null ? 'Touche la bonne zone.' : `Tu as choisi ${noms[this.zone]}. Tu peux encore changer.`;
            }

            if (this.choisie !== null) {
                return `Où va « ${etiquettes[this.choisie]} » ? Touche la bonne zone.`;
            }

            return this.reserve.length > 0 ? 'Touche une étiquette, puis la zone où elle va.' : '';
        },

        choisir(rang) {
            this.choisie = this.choisie === rang ? null : rang;
        },

        reprendre(rang) {
            this.placements[rang] = null;
            this.choisie = rang;
            this.synchroniser();
        },

        toucher(evenement) {
            const zone = evenement.target.closest('[data-zone]')?.dataset.zone;

            if (!zone || !actives.includes(zone)) {
                return;
            }

            if (mode === 'cliquer') {
                this.zone = zone;
            } else {
                const occupante = this.placements.indexOf(zone);

                if (this.choisie === null) {
                    if (occupante !== -1) {
                        this.reprendre(occupante);
                    }

                    return;
                }

                if (occupante !== -1) {
                    this.placements[occupante] = null;
                }

                this.placements[this.choisie] = zone;
                this.choisie = null;
            }

            this.synchroniser();
        },

        synchroniser() {
            const choisies = mode === 'cliquer' ? [this.zone] : this.placements;

            this.$refs.fond.querySelectorAll('[data-zone]').forEach((groupe) => {
                if (groupe.dataset.etat === 'inactif') {
                    return;
                }

                if (choisies.includes(groupe.dataset.zone)) {
                    groupe.dataset.etat = 'choisi';
                } else {
                    delete groupe.dataset.etat;
                }
            });

            if (!modele) {
                return;
            }

            if (mode === 'cliquer') {
                this.$wire.$set(`${modele}.zone`, this.zone, false);
            } else {
                this.$wire.$set(`${modele}.placements`, [...this.placements], false);
            }
        },
    };
}

/**
 * Hamster animé. Chaque humeur est une bande de 12 frames ; selon l'humeur, l'animation boucle,
 * se joue une fois puis boucle sur ses dernières frames, se fige sur la dernière, ou enchaîne sur une autre humeur.
 *
 * Avec `attentif` (question en cours) : après 20 s sans geste il réfléchit, après 60 s il s'endort ;
 * le moindre geste le réveille en sursaut puis il revient au neutre.
 */
const ANIMATIONS = {
    neutre: { boucle: 0 },
    succes: { boucle: 8 },
    erreur: { jusqua: 7, ensuite: 'neutre' },
    'game-over': { fige: true },
    reflexion: { boucle: 0 },
    encouragement: { boucle: 2 },
    deception: { boucle: 0 },
    surprise: { ensuite: 'neutre' },
    attente: { boucle: 8 },
    stress: { boucle: 0 },
    calme: { ensuite: 'neutre' },
    celebration: { boucle: 3 },
};
const FRAMES = 12;
const IMAGES_PAR_SECONDE = 6;
const REFLEXION_APRES = 20_000;
const SOMMEIL_APRES = 60_000;

function hamster({ humeur, attentif = false, dossier }) {
    return {
        humeur,
        frame: 0,
        minuterie: null,
        inactivite: [],

        get style() {
            return `background-image: url('${dossier}/${this.humeur}.webp'); background-size: ${FRAMES * 100}% 100%; background-position: ${(this.frame / (FRAMES - 1)) * 100}% 0`;
        },

        init() {
            Object.keys(ANIMATIONS).forEach((nom) => (new Image().src = `${dossier}/${nom}.webp`));

            this.jouer(this.humeur);

            if (attentif) {
                this.reveil = () => this.geste();
                ['pointerdown', 'keydown'].forEach((evenement) => window.addEventListener(evenement, this.reveil, { passive: true }));
                this.surveiller();
            }
        },

        destroy() {
            clearInterval(this.minuterie);
            this.inactivite.forEach(clearTimeout);

            if (this.reveil) {
                ['pointerdown', 'keydown'].forEach((evenement) => window.removeEventListener(evenement, this.reveil));
            }
        },

        jouer(nom) {
            const animation = ANIMATIONS[nom] ?? ANIMATIONS.neutre;
            const derniere = animation.jusqua ?? FRAMES - 1;

            clearInterval(this.minuterie);
            this.humeur = nom;
            this.frame = 0;

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.frame = animation.boucle === undefined ? derniere : 0;

                return;
            }

            this.minuterie = setInterval(() => {
                if (this.frame < derniere) {
                    this.frame++;
                } else if (animation.boucle !== undefined) {
                    this.frame = animation.boucle;
                } else if (animation.ensuite) {
                    this.jouer(animation.ensuite);
                } else {
                    clearInterval(this.minuterie);
                }
            }, 1000 / IMAGES_PAR_SECONDE);
        },

        surveiller() {
            this.inactivite.forEach(clearTimeout);
            this.inactivite = [
                setTimeout(() => this.humeur === 'neutre' && this.jouer('reflexion'), REFLEXION_APRES),
                setTimeout(() => ['neutre', 'reflexion'].includes(this.humeur) && this.jouer('attente'), SOMMEIL_APRES),
            ];
        },

        geste() {
            if (this.humeur === 'attente') {
                this.jouer('surprise');
            } else if (this.humeur === 'reflexion') {
                this.jouer('neutre');
            }

            this.surveiller();
        },
    };
}

/**
 * Chrono d'une manche de jeu : compte à rebours de `secondes`, puis émet `chrono-fini` (le serveur vérifie le temps).
 */
function chrono(secondes) {
    return {
        reste: secondes,
        part: 1,
        minuterie: null,

        init() {
            const fin = Date.now() + secondes * 1000;

            this.minuterie = setInterval(() => {
                const restant = Math.max(0, fin - Date.now());
                this.part = restant / (secondes * 1000);
                this.reste = Math.ceil(restant / 1000);

                if (restant === 0) {
                    clearInterval(this.minuterie);
                    this.$dispatch('chrono-fini');
                }
            }, 200);
        },

        destroy() {
            clearInterval(this.minuterie);
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('chrono', chrono);
    window.Alpine.data('glisserDeposer', glisserDeposer);
    window.Alpine.data('droiteGraduee', droiteGraduee);
    window.Alpine.data('lectureAVoixHaute', lectureAVoixHaute);
    window.Alpine.data('calculPose', calculPose);
    window.Alpine.data('hamster', hamster);
    window.Alpine.data('geometrie', geometrie);
    window.Alpine.data('zonesSvg', zonesSvg);
    window.Alpine.data('dessinLibre', dessinLibre);
    window.Alpine.data('programmation', programmation);
    window.Alpine.data('memory', memory);
    window.Alpine.data('lettres', lettres);
    window.Alpine.data('monnaie', monnaie);
    window.Alpine.data('horloge', horloge);
    window.Alpine.data('tablette', tablette);
    window.Alpine.data('compteEstBon', compteEstBon);
    window.Alpine.data('scene', scene);
});
