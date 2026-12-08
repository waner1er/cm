/**
 * Programmation en blocs (type `programmation`) : composant Alpine `programmation`.
 *
 * Mode `construire` : la palette ajoute des blocs au programme (ou dans la boucle choisie), « Lancer »
 * anime le hamster pas à pas en surlignant le bloc en cours. Mode `predire` : toucher une case.
 * L'exécution reprend `App\Exercises\Programme::executer` ; seule celle du serveur fait foi.
 */

const VECTEURS = { haut: [0, -1], droite: [1, 0], bas: [0, 1], gauche: [-1, 0] };
const DIRECTIONS = ['haut', 'droite', 'bas', 'gauche'];
const ANGLES = { haut: -90, droite: 0, bas: 90, gauche: 180 };
const MAX_INSTRUCTIONS = 30;
const MAX_CORPS = 12;
const MAX_FOIS = 10;
const MAX_PAS = 400;
const DUREE_PAS = 380;

/**
 * Déroule le programme et renvoie chaque étape : position, direction, graines ramassées,
 * chemin du bloc exécuté (« 2 » ou « 2.1 »), et si le hamster s'est cogné.
 */
export function executer({ largeur, hauteur, murs, graines, depart }, programme) {
    const estMur = (x, y) => murs.some(([mx, my]) => mx === x && my === y);
    let { x, y, direction } = depart;
    const ramassees = [];
    const etapes = [];
    const blocs = [];

    programme.forEach((instruction, i) => {
        if (instruction.bloc !== 'repeter') {
            blocs.push([instruction.bloc, `${i}`]);

            return;
        }

        for (let tour = 0; tour < instruction.fois; tour++) {
            instruction.corps.forEach((sous, j) => blocs.push([sous.bloc, `${i}.${j}`]));
        }
    });

    for (const [bloc, chemin] of blocs.slice(0, MAX_PAS)) {
        if (bloc === 'tourner_gauche' || bloc === 'tourner_droite') {
            direction = DIRECTIONS[(DIRECTIONS.indexOf(direction) + (bloc === 'tourner_droite' ? 1 : 3)) % 4];
            etapes.push({ x, y, direction, ramassees: [...ramassees], chemin, bloque: false });

            continue;
        }

        if (bloc !== 'avancer') {
            direction = bloc;
        }

        const [dx, dy] = VECTEURS[direction];
        const [nx, ny] = [x + dx, y + dy];

        if (nx < 0 || ny < 0 || nx >= largeur || ny >= hauteur || estMur(nx, ny)) {
            etapes.push({ x, y, direction, ramassees: [...ramassees], chemin, bloque: true });

            break;
        }

        [x, y] = [nx, ny];
        const graine = graines.findIndex(([gx, gy]) => gx === x && gy === y);

        if (graine !== -1 && !ramassees.includes(graine)) {
            ramassees.push(graine);
        }

        etapes.push({ x, y, direction, ramassees: [...ramassees], chemin, bloque: false });
    }

    return etapes;
}

export function programmation({ modele = null, mode, grille, depart, maxBlocs = null, taille, marge, programme = [] }) {
    const plateau = { ...grille, depart };

    return {
        mode,
        programme: structuredClone(programme),
        historique: [],
        cible: null,
        x: depart.x,
        y: depart.y,
        direction: depart.direction,
        trajet: [[depart.x, depart.y]],
        ramassees: [],
        actif: null,
        enCours: false,
        cogne: false,
        message: '',
        choix: null,
        minuteur: null,

        get nombreBlocs() {
            return this.programme.reduce((total, instruction) => total + 1 + (instruction.corps?.length ?? 0), 0);
        },

        get tropDeBlocs() {
            return maxBlocs !== null && this.nombreBlocs > maxBlocs;
        },

        get transformHamster() {
            return `translate(${marge + this.x * taille}px, ${marge + this.y * taille}px)`;
        },

        get rotationFleche() {
            return `rotate(${ANGLES[this.direction]}deg)`;
        },

        get pointsTrajet() {
            return this.trajet.map(([px, py]) => `${marge + (px + 0.5) * taille},${marge + (py + 0.5) * taille}`).join(' ');
        },

        destroy() {
            clearTimeout(this.minuteur);
        },

        memoriser() {
            this.historique.push(structuredClone(window.Alpine.raw(this.programme)));
            this.historique = this.historique.slice(-30);
        },

        ajouter(bloc) {
            if (this.enCours) {
                return;
            }

            this.reinitialiser();

            if (bloc === 'repeter') {
                if (this.programme.length >= MAX_INSTRUCTIONS) {
                    return;
                }

                this.memoriser();
                this.programme.push({ bloc: 'repeter', fois: 2, corps: [] });
                this.cible = this.programme.length - 1;
            } else if (this.cible !== null && this.programme[this.cible]) {
                if (this.programme[this.cible].corps.length >= MAX_CORPS) {
                    return;
                }

                this.memoriser();
                this.programme[this.cible].corps.push({ bloc });
            } else {
                if (this.programme.length >= MAX_INSTRUCTIONS) {
                    return;
                }

                this.memoriser();
                this.programme.push({ bloc });
            }

            this.synchroniser();
        },

        retirer(i, j = null) {
            if (this.enCours) {
                return;
            }

            this.memoriser();
            this.reinitialiser();

            if (j === null) {
                this.programme.splice(i, 1);

                if (this.cible === i) {
                    this.cible = null;
                } else if (this.cible !== null && this.cible > i) {
                    this.cible--;
                }
            } else {
                this.programme[i].corps.splice(j, 1);
            }

            this.synchroniser();
        },

        changerFois(i, ecart) {
            if (this.enCours) {
                return;
            }

            const boucle = this.programme[i];
            const fois = Math.min(MAX_FOIS, Math.max(2, boucle.fois + ecart));

            if (fois !== boucle.fois) {
                this.memoriser();
                boucle.fois = fois;
                this.reinitialiser();
                this.synchroniser();
            }
        },

        viser(i) {
            this.cible = this.cible === i ? null : i;
        },

        annuler() {
            if (this.enCours || this.historique.length === 0) {
                return;
            }

            this.programme = this.historique.pop();
            this.cible = null;
            this.reinitialiser();
            this.synchroniser();
        },

        toutEffacer() {
            if (this.enCours || this.programme.length === 0) {
                return;
            }

            this.memoriser();
            this.programme = [];
            this.cible = null;
            this.reinitialiser();
            this.synchroniser();
        },

        reinitialiser() {
            clearTimeout(this.minuteur);
            this.enCours = false;
            this.x = depart.x;
            this.y = depart.y;
            this.direction = depart.direction;
            this.trajet = [[depart.x, depart.y]];
            this.ramassees = [];
            this.actif = null;
            this.cogne = false;
            this.message = '';
        },

        lancer() {
            if (this.enCours) {
                return;
            }

            this.reinitialiser();
            const programme = this.programmeComplet();

            if (programme.length === 0) {
                this.message = 'Ajoute des blocs à ton programme.';

                return;
            }

            const etapes = executer(plateau, programme);
            this.enCours = true;

            const jouer = (n) => {
                if (n >= etapes.length) {
                    this.terminer(etapes.at(-1));

                    return;
                }

                const etape = etapes[n];
                this.actif = etape.chemin;
                this.direction = etape.direction;
                this.ramassees = etape.ramassees;

                if (etape.bloque) {
                    this.cogne = true;
                    this.terminer(etape);

                    return;
                }

                if (etape.x !== this.x || etape.y !== this.y) {
                    this.trajet.push([etape.x, etape.y]);
                }

                this.x = etape.x;
                this.y = etape.y;
                this.minuteur = setTimeout(() => jouer(n + 1), DUREE_PAS);
            };

            jouer(0);
        },

        terminer(etape) {
            this.enCours = false;
            this.actif = null;
            const toutes = this.ramassees.length === grille.graines.length;
            const surArrivee = !grille.arrivee || (this.x === grille.arrivee[0] && this.y === grille.arrivee[1]);

            if (etape?.bloque) {
                this.message = 'Aïe ! Le hamster se cogne. Modifie ton programme et relance.';
            } else if (toutes && surArrivee) {
                this.message = this.tropDeBlocs
                    ? `Ça marche ! Mais il faudrait ${maxBlocs} blocs au plus : essaie le bloc « répéter ».`
                    : 'Ça marche ! Tu peux valider.';
            } else if (!toutes) {
                this.message = 'Il reste des graines à ramasser.';
            } else {
                this.message = 'Le hamster ne s’arrête pas sur l’arrivée.';
            }
        },

        /**
         * Programme envoyé : les boucles vides ne comptent pas.
         */
        programmeComplet() {
            return window.Alpine.raw(this.programme)
                .filter((instruction) => instruction.bloc !== 'repeter' || instruction.corps.length > 0)
                .map((instruction) => structuredClone(instruction));
        },

        choisir(x, y) {
            this.choix = [x, y];

            if (modele) {
                this.$wire.$set(`${modele}.case`, [x, y], false);
            }
        },

        synchroniser() {
            if (modele) {
                this.$wire.$set(`${modele}.programme`, this.programmeComplet(), false);
            }
        },
    };
}
