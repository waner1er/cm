/**
 * Ardoise de dessin libre (phase 6) : traits lissés par perfect-freehand, peints sur un canvas.
 *
 * Outils : 8 couleurs, 3 épaisseurs, gomme (un trait blanc), annuler, tout effacer.
 * Après chaque trait, le dessin part dans la séance en PNG (`{modele}.image`, sans aller-retour serveur
 * avant « Valider ») ; une ardoise vide envoie null. Au stylet, la pression de la pointe compte.
 *
 * Les traits sont gardés hors de la réactivité d'Alpine (un canvas et des milliers de points
 * n'ont rien à faire dans un Proxy) ; seul leur nombre est réactif, pour les boutons.
 */
import { getStroke } from 'perfect-freehand';

const BLANC = '#ffffff';

const moyenne = (a, b) => (a + b) / 2;

/**
 * Contour renvoyé par perfect-freehand → chemin SVG (exemple de la documentation de la bibliothèque).
 */
function cheminSvg(points) {
    if (points.length < 4) {
        return '';
    }

    let [a, b] = points;
    const c = points[2];
    let chemin = `M${a[0].toFixed(2)},${a[1].toFixed(2)} Q${b[0].toFixed(2)},${b[1].toFixed(2)} ${moyenne(b[0], c[0]).toFixed(2)},${moyenne(b[1], c[1]).toFixed(2)} T`;

    for (let i = 2; i < points.length - 1; i++) {
        a = points[i];
        b = points[i + 1];
        chemin += `${moyenne(a[0], b[0]).toFixed(2)},${moyenne(a[1], b[1]).toFixed(2)} `;
    }

    return `${chemin}Z`;
}

export function dessinLibre({ modele = null, largeur, hauteur }) {
    const traits = [];
    let enCours = null;

    return {
        couleur: '#1f2937',
        epaisseur: 9,
        gomme: false,
        nombreTraits: 0,

        init() {
            this.dessiner();
        },

        choisirCouleur(couleur) {
            this.couleur = couleur;
            this.gomme = false;
        },

        point(evenement) {
            const cadre = this.$refs.ardoise.getBoundingClientRect();

            return [
                ((evenement.clientX - cadre.left) * largeur) / cadre.width,
                ((evenement.clientY - cadre.top) * hauteur) / cadre.height,
                evenement.pressure || 0.5,
            ];
        },

        appui(evenement) {
            this.$refs.ardoise.setPointerCapture(evenement.pointerId);
            enCours = {
                couleur: this.gomme ? BLANC : this.couleur,
                taille: this.gomme ? this.epaisseur * 2.5 : this.epaisseur,
                stylet: evenement.pointerType === 'pen',
                points: [this.point(evenement)],
            };
            this.dessiner();
        },

        mouvement(evenement) {
            if (!enCours) {
                return;
            }

            const evenements = evenement.getCoalescedEvents?.() ?? [evenement];
            evenements.forEach((e) => enCours.points.push(this.point(e)));
            this.dessiner();
        },

        relache() {
            if (!enCours) {
                return;
            }

            traits.push(enCours);
            enCours = null;
            this.apresModification();
        },

        annuler() {
            traits.pop();
            this.apresModification();
        },

        toutEffacer() {
            traits.length = 0;
            this.apresModification();
        },

        apresModification() {
            this.nombreTraits = traits.length;
            this.dessiner();
            this.synchroniser();
        },

        dessiner() {
            const contexte = this.$refs.ardoise.getContext('2d');
            contexte.fillStyle = BLANC;
            contexte.fillRect(0, 0, largeur, hauteur);

            [...traits, ...(enCours ? [enCours] : [])].forEach((trait) => {
                const contour = getStroke(trait.points, {
                    size: trait.taille,
                    thinning: trait.stylet ? 0.6 : 0.4,
                    smoothing: 0.5,
                    streamline: 0.4,
                    simulatePressure: !trait.stylet,
                });

                contexte.fillStyle = trait.couleur;
                contexte.fill(new Path2D(cheminSvg(contour)));
            });
        },

        synchroniser() {
            if (!modele) {
                return;
            }

            const dessine = traits.some((trait) => trait.couleur !== BLANC);

            this.$wire.$set(`${modele}.image`, dessine ? this.$refs.ardoise.toDataURL('image/png') : null, false);
        },
    };
}
