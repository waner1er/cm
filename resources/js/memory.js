/**
 * Memory (type `paires`) : composant Alpine `memory`.
 * Deux cartes retournées à la fois ; si elles forment une paire, elles restent visibles, sinon elles se recachent.
 * Quand toutes les paires sont trouvées, le nombre de coups est envoyé dans la réponse (sans requête).
 */
const DUREE_AFFICHAGE = 1100;

export function memory({ modele = null, cartes, paires }) {
    return {
        cartes,
        retournees: [],
        trouvees: [],
        coups: 0,
        minuteur: null,

        visible(i) {
            return this.retournees.includes(i) || this.trouvees.includes(this.cartes[i].paire);
        },

        retourner(i) {
            if (this.visible(i) || this.retournees.length >= 2) {
                return;
            }

            this.retournees.push(i);

            if (this.retournees.length < 2) {
                return;
            }

            this.coups++;
            const [a, b] = this.retournees;

            if (this.cartes[a].paire === this.cartes[b].paire) {
                this.trouvees.push(this.cartes[a].paire);
                this.retournees = [];

                if (this.trouvees.length === paires && modele) {
                    this.$wire.$set(`${modele}.coups`, this.coups, false);
                }

                return;
            }

            this.minuteur = setTimeout(() => {
                this.retournees = [];
            }, DUREE_AFFICHAGE);
        },

        destroy() {
            clearTimeout(this.minuteur);
        },
    };
}
