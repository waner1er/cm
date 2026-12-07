/**
 * Outil de géométrie sur quadrillage (type `geometrie_guidee`), sans dépendance.
 *
 * Coordonnées en carreaux, y vers le bas ; chaque appui est aimanté sur le nœud le plus proche.
 * Le dessin de l'enfant est reconstruit dans le calque `x-ref="calque"` à chaque changement,
 * et envoyé à Livewire sans requête (`$wire.$set(…, false)`) : il part avec la validation.
 */

export const TAILLE = 40;
export const MARGE = 20;

const GOMME_DISTANCE = 0.4;
const COULEUR = '#0369a1';

const AIDES = {
    point: () => 'Touche un nœud du quadrillage pour placer un point.',
    segment: (debut) => (debut ? 'Touche l’autre bout du segment.' : 'Touche le premier bout du segment.'),
    droite: (debut) => (debut ? 'Touche un deuxième point de la droite.' : 'Touche un premier point de la droite.'),
    cercle: (debut) => (debut ? 'Touche un point du cercle : le compas s’ouvre jusque-là.' : 'Touche le centre du cercle (la pointe du compas).'),
    regle: (debut) => (debut ? 'Touche le deuxième point à mesurer.' : 'Touche deux points pour mesurer la distance.'),
    equerre: (debut, reference) => (reference ? 'Touche le point par où doit passer l’angle droit.' : 'Touche le trait sur lequel poser l’équerre.'),
    gomme: () => 'Touche un tracé pour l’effacer.',
};

const px = (valeur) => MARGE + valeur * TAILLE;

const distance = (p, q) => Math.hypot(q[0] - p[0], q[1] - p[1]);

const distanceASegment = (p, a, b) => {
    const dx = b[0] - a[0];
    const dy = b[1] - a[1];
    const carre = dx * dx + dy * dy;
    const t = carre === 0 ? 0 : Math.max(0, Math.min(1, ((p[0] - a[0]) * dx + (p[1] - a[1]) * dy) / carre));

    return distance(p, [a[0] + t * dx, a[1] + t * dy]);
};

const distanceADroite = (p, a, b) => {
    const longueur = distance(a, b);

    return longueur === 0 ? distance(p, a) : Math.abs((b[0] - a[0]) * (a[1] - p[1]) - (a[0] - p[0]) * (b[1] - a[1])) / longueur;
};

/**
 * Longueur écrite pour l'enfant, comme côté PHP (`Geometrie::ecrireLongueur`).
 */
export function ecrireLongueur(longueur) {
    const arrondi = Math.round(longueur);

    if (Math.abs(longueur - arrondi) <= 0.05) {
        return `${arrondi} carreau${arrondi > 1 ? 'x' : ''}`;
    }

    return `environ ${String(Math.round(longueur * 10) / 10).replace('.', ',')} carreaux`;
}

/**
 * Deux points éloignés sur la droite (ab), pour la tracer d'un bord à l'autre.
 */
const prolonger = (a, b) => {
    const longueur = distance(a, b) || 1;
    const u = [(b[0] - a[0]) / longueur, (b[1] - a[1]) / longueur];

    return [
        [a[0] - u[0] * 100, a[1] - u[1] * 100],
        [a[0] + u[0] * 100, a[1] + u[1] * 100],
    ];
};

const ligne = (a, b, attributs = '') =>
    `<line x1="${px(a[0])}" y1="${px(a[1])}" x2="${px(b[0])}" y2="${px(b[1])}" ${attributs} />`;

const rond = (p, rayon, attributs = '') => `<circle cx="${px(p[0])}" cy="${px(p[1])}" r="${rayon}" ${attributs} />`;

function dessinerObjet(objet, couleur = COULEUR) {
    const trait = `stroke="${couleur}" stroke-width="3" stroke-linecap="round" fill="none"`;

    switch (objet.type) {
        case 'point':
            return rond([objet.x, objet.y], 5, `fill="${couleur}"`);
        case 'segment':
            return ligne(objet.a, objet.b, trait) + rond(objet.a, 4, `fill="${couleur}"`) + rond(objet.b, 4, `fill="${couleur}"`);
        case 'droite':
            return ligne(...prolonger(objet.a, objet.b), trait) + rond(objet.a, 4, `fill="${couleur}"`) + rond(objet.b, 4, `fill="${couleur}"`);
        case 'cercle':
            return rond(objet.centre, distance(objet.centre, objet.point) * TAILLE, trait) + rond(objet.centre, 3, `fill="${couleur}"`);
        default:
            return '';
    }
}

export function geometrie({ modele = null, largeur, hauteur, objets = [], figure = [], outils = [] }) {
    return {
        outils,
        outil: outils.includes('segment') ? 'segment' : outils[0],
        objets: JSON.parse(JSON.stringify(objets)),
        historique: [],
        debut: null,
        survol: null,
        reference: null,
        guide: null,
        mesure: null,

        get aide() {
            if (this.mesure && this.outil === 'regle' && !this.debut) {
                return `Distance mesurée : ${this.mesure}.`;
            }

            return AIDES[this.outil](this.debut, this.reference);
        },

        init() {
            this.dessiner();
        },

        choisir(outil) {
            this.outil = outil;
            this.debut = null;
            this.reference = null;
            this.mesure = null;

            if (outil !== 'equerre') {
                this.guide = null;
            }

            this.dessiner();
        },

        /**
         * Position sous le doigt, en carreaux, sans aimantation.
         */
        position(evenement) {
            const svg = this.$refs.svg;
            const point = svg.createSVGPoint();
            point.x = evenement.clientX;
            point.y = evenement.clientY;
            const { x, y } = point.matrixTransform(svg.getScreenCTM().inverse());

            return [(x - MARGE) / TAILLE, (y - MARGE) / TAILLE];
        },

        noeud(evenement) {
            const [x, y] = this.position(evenement);

            return [Math.min(largeur, Math.max(0, Math.round(x))), Math.min(hauteur, Math.max(0, Math.round(y)))];
        },

        appui(evenement) {
            evenement.preventDefault();
            const noeud = this.noeud(evenement);

            switch (this.outil) {
                case 'point':
                    if (!this.objets.some((objet) => objet.type === 'point' && objet.x === noeud[0] && objet.y === noeud[1])) {
                        this.ajouter({ type: 'point', x: noeud[0], y: noeud[1] });
                    }
                    break;
                case 'segment':
                case 'droite':
                case 'cercle':
                    this.tracer(noeud);
                    break;
                case 'regle':
                    if (!this.debut) {
                        this.debut = noeud;
                        this.mesure = null;
                    } else {
                        this.mesure = ecrireLongueur(distance(this.debut, noeud));
                        this.guide = { type: 'mesure', a: this.debut, b: noeud };
                        this.debut = null;
                    }
                    break;
                case 'equerre':
                    this.poserEquerre(evenement, noeud);
                    break;
                case 'gomme':
                    this.gommer(this.position(evenement));
                    break;
            }

            this.dessiner();
        },

        mouvement(evenement) {
            this.survol = this.noeud(evenement);
            this.dessiner();
        },

        quitter() {
            this.survol = null;
            this.dessiner();
        },

        tracer(noeud) {
            if (!this.debut) {
                this.debut = noeud;

                return;
            }

            if (noeud[0] === this.debut[0] && noeud[1] === this.debut[1]) {
                return;
            }

            this.ajouter(
                this.outil === 'cercle'
                    ? { type: 'cercle', centre: this.debut, point: noeud }
                    : { type: this.outil, a: this.debut, b: noeud },
            );
            this.debut = null;
        },

        poserEquerre(evenement, noeud) {
            if (!this.reference) {
                const lignes = [...figure, ...this.objets].filter((objet) => ['segment', 'droite'].includes(objet.type));
                const position = this.position(evenement);
                const proche = lignes
                    .map((objet) => ({ objet, ecart: objet.type === 'droite' ? distanceADroite(position, objet.a, objet.b) : distanceASegment(position, objet.a, objet.b) }))
                    .sort((p, q) => p.ecart - q.ecart)[0];

                if (proche && proche.ecart <= GOMME_DISTANCE) {
                    this.reference = proche.objet;
                }

                return;
            }

            const { a, b } = this.reference;
            this.guide = { type: 'guide', a: noeud, b: [noeud[0] - (b[1] - a[1]), noeud[1] + (b[0] - a[0])] };
            this.reference = null;
        },

        gommer(position) {
            const ecart = (objet) => {
                switch (objet.type) {
                    case 'point':
                        return distance(position, [objet.x, objet.y]);
                    case 'segment':
                        return distanceASegment(position, objet.a, objet.b);
                    case 'droite':
                        return distanceADroite(position, objet.a, objet.b);
                    case 'cercle':
                        return Math.abs(distance(position, objet.centre) - distance(objet.centre, objet.point));
                }
            };
            const rangs = this.objets.map((objet, rang) => ({ rang, ecart: ecart(objet) })).sort((p, q) => p.ecart - q.ecart);

            if (rangs.length && rangs[0].ecart <= GOMME_DISTANCE) {
                this.memoriser();
                this.objets.splice(rangs[0].rang, 1);
                this.synchroniser();
            }
        },

        ajouter(objet) {
            this.memoriser();
            this.objets.push(objet);
            this.synchroniser();
        },

        memoriser() {
            this.historique.push(JSON.parse(JSON.stringify(this.objets)));
        },

        annuler() {
            if (this.debut || this.reference) {
                this.debut = null;
                this.reference = null;
            } else if (this.historique.length) {
                this.objets = this.historique.pop();
                this.synchroniser();
            }

            this.dessiner();
        },

        toutEffacer() {
            if (!this.objets.length) {
                return;
            }

            this.memoriser();
            this.objets = [];
            this.guide = null;
            this.synchroniser();
            this.dessiner();
        },

        synchroniser() {
            if (modele) {
                this.$wire.$set(`${modele}.objets`, JSON.parse(JSON.stringify(this.objets)), false);
            }
        },

        dessiner() {
            if (!this.$refs.calque) {
                return;
            }

            let svg = '';

            if (this.guide?.type === 'guide') {
                svg += ligne(...prolonger(this.guide.a, this.guide.b), 'stroke="#f59e0b" stroke-width="2" stroke-dasharray="8 6"');
                svg += `<rect x="${px(this.guide.a[0])}" y="${px(this.guide.a[1]) - 14}" width="14" height="14" fill="none" stroke="#f59e0b" stroke-width="2" transform="rotate(${(Math.atan2(this.guide.b[1] - this.guide.a[1], this.guide.b[0] - this.guide.a[0]) * 180) / Math.PI + 90} ${px(this.guide.a[0])} ${px(this.guide.a[1])})" />`;
            }

            if (this.guide?.type === 'mesure') {
                svg += ligne(this.guide.a, this.guide.b, 'stroke="#16a34a" stroke-width="2" stroke-dasharray="4 4"');
            }

            if (this.reference) {
                svg += ligne(this.reference.a, this.reference.b, 'stroke="#f59e0b" stroke-width="6" stroke-opacity="0.5" stroke-linecap="round"');
            }

            svg += this.objets.map((objet) => dessinerObjet(objet)).join('');

            if (this.debut && this.survol) {
                const apercu = 'stroke="#64748b" stroke-width="2" stroke-dasharray="6 5" fill="none"';

                if (this.outil === 'cercle') {
                    svg += rond(this.debut, distance(this.debut, this.survol) * TAILLE, apercu);
                } else if (this.outil === 'droite') {
                    svg += ligne(...prolonger(this.debut, this.survol), apercu);
                } else {
                    svg += ligne(this.debut, this.survol, apercu);
                }
            }

            if (this.debut) {
                svg += rond(this.debut, 6, `fill="none" stroke="${COULEUR}" stroke-width="2"`);
            }

            if (this.survol) {
                svg += rond(this.survol, 7, 'fill="#0ea5e9" fill-opacity="0.25"');
            }

            this.$refs.calque.innerHTML = svg;
        },
    };
}
