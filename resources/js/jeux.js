/**
 * Composants Alpine des exercices applicatifs (phase 10) : lettres, monnaie, horloge, tablette, compte est bon.
 * Comme ailleurs, la réponse part dans la séance par `$wire.$set(…, false)` (aucune requête avant « Valider »).
 */

const envoyer = (composant, modele, cle, valeur) => {
    if (modele) {
        composant.$wire.$set(`${modele}.${cle}`, valeur, false);
    }
};

/**
 * Lettres mélangées : toucher les lettres dans l'ordre ; « ⌫ » retire la dernière.
 */
export function lettres({ modele = null, lettres }) {
    return {
        lettres,
        utilisees: [],

        get mot() {
            return this.utilisees.map((i) => this.lettres[i]).join('');
        },

        prendre(i) {
            if (!this.utilisees.includes(i)) {
                this.utilisees.push(i);
                envoyer(this, modele, 'mot', this.mot);
            }
        },

        retirer() {
            this.utilisees.pop();
            envoyer(this, modele, 'mot', this.mot);
        },

        effacer() {
            this.utilisees = [];
            envoyer(this, modele, 'mot', '');
        },
    };
}

/**
 * Monnaie : toucher une pièce de la caisse la pose sur le comptoir ; la toucher sur le comptoir la reprend.
 */
export function monnaie({ modele = null }) {
    return {
        comptoir: [],

        poser(valeur) {
            if (this.comptoir.length < 40) {
                this.comptoir.push(valeur);
                envoyer(this, modele, 'pieces', [...this.comptoir]);
            }
        },

        reprendre(i) {
            this.comptoir.splice(i, 1);
            envoyer(this, modele, 'pieces', [...this.comptoir]);
        },

        get trie() {
            return this.comptoir.map((valeur, i) => ({ valeur, i })).sort((a, b) => b.valeur - a.valeur);
        },
    };
}

/**
 * Horloge : l'heure de la réponse se règle avec des boutons ; les aiguilles suivent.
 */
export function horloge({ modele = null, pas = 5 }) {
    return {
        minutes: 12 * 60,
        pas,

        changer(ecart) {
            this.minutes = (((this.minutes + ecart) % 1440) + 1440) % 1440;
            envoyer(this, modele, 'heure', this.texte);
        },

        get texte() {
            return `${String(Math.floor(this.minutes / 60)).padStart(2, '0')}:${String(this.minutes % 60).padStart(2, '0')}`;
        },

        get angleHeures() {
            return ((this.minutes % 720) / 720) * 360;
        },

        get angleMinutes() {
            return ((this.minutes % 60) / 60) * 360;
        },
    };
}

/**
 * Tablette : toucher une part la colorie (ou l'efface).
 */
export function tablette({ modele = null }) {
    return {
        cases: [],

        basculer(i) {
            this.cases = this.cases.includes(i) ? this.cases.filter((c) => c !== i) : [...this.cases, i];
            envoyer(this, modele, 'cases', [...this.cases]);
        },
    };
}

const CALCULS = {
    '+': (a, b) => a + b,
    '−': (a, b) => (a > b ? a - b : null),
    '×': (a, b) => a * b,
    ':': (a, b) => (b > 0 && a % b === 0 ? a / b : null),
};

/**
 * Le compte est bon : toucher un nombre, une opération, puis un autre nombre ; le résultat
 * remplace les deux nombres. Seuls les résultats entiers et positifs sont permis.
 */
export function compteEstBon({ modele = null, nombres, cible }) {
    let suivant = nombres.length;

    return {
        plaques: nombres.map((valeur, id) => ({ valeur, id })),
        historique: [],
        etapes: [],
        premier: null,
        operation: null,
        message: '',

        get trouve() {
            return this.plaques.some((plaque) => plaque.valeur === cible);
        },

        choisirPlaque(id) {
            if (this.trouve) {
                return;
            }

            this.message = '';

            if (this.premier === null || this.operation === null) {
                this.premier = this.premier === id ? null : id;

                return;
            }

            if (id === this.premier) {
                return;
            }

            const a = this.plaques.find((plaque) => plaque.id === this.premier);
            const b = this.plaques.find((plaque) => plaque.id === id);
            const resultat = CALCULS[this.operation](a.valeur, b.valeur);

            if (resultat === null) {
                this.message = this.operation === ':' ? 'Cette division ne tombe pas juste.' : 'Le résultat doit être plus grand que 0.';
                this.operation = null;

                return;
            }

            this.historique.push(this.plaques.map((plaque) => ({ ...plaque })));
            this.etapes.push([a.valeur, this.operation, b.valeur]);
            this.plaques = [...this.plaques.filter((plaque) => plaque.id !== a.id && plaque.id !== b.id), { valeur: resultat, id: suivant++ }];
            this.premier = null;
            this.operation = null;
            this.message = resultat === cible ? 'Le compte est bon ! Tu peux valider.' : '';
            envoyer(this, modele, 'etapes', this.etapes.map((etape) => [...etape]));
        },

        choisirOperation(operation) {
            if (this.premier !== null && !this.trouve) {
                this.operation = operation;
            }
        },

        annuler() {
            if (this.historique.length === 0) {
                return;
            }

            this.plaques = this.historique.pop();
            this.etapes.pop();
            this.premier = null;
            this.operation = null;
            this.message = '';
            envoyer(this, modele, 'etapes', this.etapes.map((etape) => [...etape]));
        },

        calcul(etape) {
            return `${etape[0]} ${etape[1]} ${etape[2]} = ${CALCULS[etape[1]](etape[0], etape[2])}`;
        },
    };
}
