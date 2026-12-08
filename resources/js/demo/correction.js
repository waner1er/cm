/**
 * Correction côté navigateur pour la démo statique (mode visiteur, sans serveur).
 *
 * Chaque fonction reprend la méthode `grade()` / `estRepondu()` du type PHP correspondant
 * (app/Exercises/Types). La parité est vérifiée par tests/Feature/Demo/CorrectionDemoTest.php,
 * qui fait corriger les mêmes réponses par PHP et par ce module.
 */
import { executer } from '../programmation.js';

const NBSP = ' ';

const juste = (feedback = null) => ({ correct: true, score: 1, feedback });
const faux = (feedback) => ({ correct: false, score: 0, feedback });
const partiel = (score, feedback) => {
    const borne = Math.max(0, Math.min(1, score));

    return { correct: borne >= 1, score: borne, feedback };
};

const entier = (valeur) => Number.parseInt(valeur, 10);
const estNumerique = (valeur) => valeur !== null && valeur !== undefined && String(valeur).trim() !== '' && !Number.isNaN(Number(valeur));
const liste = (valeur) => (Array.isArray(valeur) ? valeur : valeur && typeof valeur === 'object' ? Object.values(valeur) : valeur == null ? [] : [valeur]);
const uniques = (valeurs) => [...new Set(valeurs)];
const premiereMajuscule = (texte) => texte.charAt(0).toUpperCase() + texte.slice(1);

/* ---------- Normaliseur (App\Exercises\Normaliseur) ---------- */

const NOMBRE = /^-?\d{1,3}( ?\d{3})*([,.]\d+)?$|^-?\d+([,.]\d+)?$/;

export function normaliser(texte, ignorerAccents = false) {
    let resultat = String(texte).replaceAll('’', "'").replaceAll(' ', ' ').replaceAll(' ', ' ');
    resultat = resultat.replace(/\s+/gu, ' ').trim().toLowerCase();
    resultat = resultat.replace(/[ .!]+$/u, '');
    resultat = resultat.replace(/\s*\/\s*/gu, '/');

    if (ignorerAccents) {
        resultat = resultat.normalize('NFD').replace(/\p{M}/gu, '').replaceAll('œ', 'oe').replaceAll('æ', 'ae');
    }

    return NOMBRE.test(resultat) ? resultat.replaceAll(' ', '') : resultat;
}

export function correspond(saisie, attendues, ignorerAccents = false) {
    const donnee = normaliser(saisie, ignorerAccents);
    const versNombre = (texte) => Number.parseFloat(texte.replaceAll(' ', '').replace(',', '.'));

    return attendues.some((attendue) => {
        const normalisee = normaliser(String(attendue), ignorerAccents);

        return donnee === normalisee || (NOMBRE.test(donnee) && NOMBRE.test(normalisee) && Math.abs(versNombre(donnee) - versNombre(normalisee)) < 1e-9);
    });
}

const enumerer = (mots) => (mots.length <= 1 ? (mots[0] ?? '') : `${mots.slice(0, -1).join(', ')} et ${mots.at(-1)}`);

/* ---------- Types ---------- */

const types = {
    qcm: {
        grade(p, s, r) {
            return r.index != null && entier(r.index) === entier(s.index) ? juste() : faux(`La bonne réponse était : ${p.choix[s.index]}.`);
        },
        estRepondu: (p, r) => r.index != null && p.choix[entier(r.index)] !== undefined,
    },

    vrai_faux: {
        valeur(r) {
            const brute = r.valeur;

            if (brute === true || brute === false) {
                return brute;
            }

            const texte = String(brute ?? '').toLowerCase();

            return ['1', 'true', 'on', 'yes'].includes(texte) ? true : ['0', 'false', 'off', 'no', ''].includes(texte) && brute != null ? false : null;
        },
        grade(p, s, r) {
            return this.valeur(r) === Boolean(s.valeur) ? juste() : faux(`C’était ${s.valeur ? 'vrai' : 'faux'}.`);
        },
        estRepondu(p, r) {
            return this.valeur(r) !== null;
        },
    },

    saisie_courte: {
        grade(p, s, r) {
            return correspond(String(r.texte ?? ''), s.reponses, Boolean(s.ignorer_accents))
                ? juste()
                : faux(`La réponse attendue était : ${s.reponses[0]}${p.unite ? ` ${p.unite}` : ''}.`);
        },
        estRepondu: (p, r) => String(r.texte ?? '').trim() !== '',
    },

    texte_a_trous: {
        grade(p, s, r) {
            const trous = r.trous ?? {};
            const justes = s.trous.filter((acceptees, position) => correspond(String(trous[position] ?? ''), acceptees, Boolean(s.ignorer_accents))).length;
            const total = s.trous.length;

            return justes === total
                ? juste()
                : partiel(justes / total, `${justes} sur ${total}. Les réponses attendues : ${s.trous.map((acceptees) => acceptees[0]).join(', ')}.`);
        },
        estRepondu(p, r) {
            const trous = r.trous ?? {};
            const nombre = p.texte.split('___').length - 1;

            return Array.from({ length: nombre }, (_, i) => String(trous[i] ?? '').trim() !== '').every(Boolean);
        },
    },

    appariement: {
        grade(p, s, r) {
            const paires = r.paires ?? {};
            const erreurs = Object.entries(s.paires)
                .filter(([gauche, droite]) => paires[gauche] == null || entier(paires[gauche]) !== entier(droite))
                .map(([gauche, droite]) => `${p.gauche[gauche]} → ${p.droite[droite]}`);
            const total = Object.keys(s.paires).length;

            return erreurs.length === 0 ? juste() : partiel((total - erreurs.length) / total, `${total - erreurs.length} sur ${total}. À retenir : ${erreurs.join(' ; ')}.`);
        },
        estRepondu(p, r) {
            const paires = r.paires ?? {};
            const choisis = Object.keys(p.gauche).map((gauche) => paires[gauche]);

            return choisis.every((droite) => droite != null && p.droite[entier(droite)] !== undefined) && uniques(choisis.map(entier)).length === choisis.length;
        },
    },

    classement: {
        parCategories: (p) => Array.isArray(p.categories) && p.categories.length > 0,
        placement(r) {
            const placement = {};

            Object.entries(r.categories ?? {}).forEach(([categorie, elements]) => liste(elements).forEach((element) => (placement[entier(element)] = entier(categorie))));

            return placement;
        },
        grade(p, s, r) {
            if (this.parCategories(p)) {
                const placement = this.placement(r);
                const erreurs = Object.entries(s.affectation)
                    .filter(([element, categorie]) => placement[element] !== entier(categorie))
                    .map(([element, categorie]) => `« ${p.elements[element]} » va dans « ${p.categories[categorie]} »`);
                const total = p.elements.length;

                return erreurs.length === 0 ? juste() : partiel((total - erreurs.length) / total, `${total - erreurs.length} sur ${total}. ${premiereMajuscule(erreurs.join(' ; '))}.`);
            }

            const ordre = s.ordre.map(entier);
            const donne = liste(r.ordre).map(entier);
            const bonOrdre = ordre.map((element) => p.elements[element]).join(' → ');

            if (donne.length === ordre.length && donne.every((element, i) => element === ordre[i])) {
                return juste();
            }

            const rangs = donne.map((element) => ordre.indexOf(element)).filter((rang) => rang !== -1);
            const fins = [];

            rangs.forEach((valeur) => {
                let [bas, haut] = [0, fins.length];

                while (bas < haut) {
                    const milieu = (bas + haut) >> 1;
                    fins[milieu] < valeur ? (bas = milieu + 1) : (haut = milieu);
                }

                fins[bas] = valeur;
            });

            const total = ordre.length;

            return partiel(total > 1 ? Math.max(0, fins.length - 1) / (total - 1) : 0, `Le bon ordre : ${bonOrdre}.`);
        },
        estRepondu(p, r) {
            const attendus = p.elements.map((_, i) => i).join(',');

            if (this.parCategories(p)) {
                const places = Object.entries(r.categories ?? {}).flatMap(([categorie, elements]) =>
                    p.categories[entier(categorie)] === undefined ? [-1] : liste(elements).map(entier),
                );

                return places.sort((a, b) => a - b).join(',') === attendus;
            }

            return liste(r.ordre).map(entier).sort((a, b) => a - b).join(',') === attendus;
        },
    },

    conjugaison_tableau: {
        sansPronom(saisie, personne) {
            const texte = String(saisie).replaceAll('’', "'").trim();

            for (let pronom of personne.split('/').map((morceau) => morceau.trim())) {
                pronom = pronom.replaceAll('’', "'");

                for (const prefixe of pronom.endsWith("'") ? [pronom, `${pronom} `] : [`${pronom} `]) {
                    if (pronom !== '' && texte.toLowerCase().startsWith(prefixe.toLowerCase())) {
                        return texte.slice(prefixe.length).trim();
                    }
                }
            }

            return texte;
        },
        avecPronom(personne, forme) {
            const pronom = personne.split('/')[0].trim();

            return pronom.endsWith("'") || pronom.endsWith('’') ? `${pronom}${forme}` : `${pronom} ${forme}`;
        },
        grade(p, s, r) {
            const formes = r.formes ?? {};
            const erreurs = s.formes
                .map((acceptees, rang) => (correspond(this.sansPronom(formes[rang] ?? '', p.personnes[rang]), acceptees, Boolean(s.ignorer_accents)) ? null : this.avecPronom(p.personnes[rang], acceptees[0])))
                .filter(Boolean);
            const total = s.formes.length;

            return erreurs.length === 0 ? juste() : partiel((total - erreurs.length) / total, `${total - erreurs.length} sur ${total}. À retenir : ${erreurs.join(' ; ')}.`);
        },
        estRepondu: (p, r) => p.personnes.every((_, rang) => String((r.formes ?? {})[rang] ?? '').trim() !== ''),
    },

    bulles: {
        choisies: (r) => uniques(liste(r.choisies).map(entier)),
        grade(p, s, r) {
            const bonnes = s.bonnes.map(entier);
            const choisies = this.choisies(r);
            const oubliees = bonnes.filter((bonne) => !choisies.includes(bonne));
            const fausses = choisies.filter((choisie) => !bonnes.includes(choisie));

            if (oubliees.length === 0 && fausses.length === 0) {
                return juste();
            }

            const nom = (i) => `« ${p.bulles[i]} »`;
            const retours = [];

            if (oubliees.length) {
                retours.push(`Il fallait aussi toucher ${enumerer(oubliees.map(nom))}.`);
            }

            if (fausses.length) {
                retours.push(`${premiereMajuscule(enumerer(fausses.map(nom)))}${fausses.length > 1 ? ' ne conviennent pas.' : ' ne convient pas.'}`);
            }

            return partiel((bonnes.length - oubliees.length - fausses.length) / bonnes.length, retours.join(' '));
        },
        estRepondu(p, r) {
            const choisies = this.choisies(r);

            return choisies.length > 0 && choisies.every((i) => i >= 0 && i < p.bulles.length);
        },
    },

    paires: {
        grade(p, s, r) {
            const paires = p.paires.length;
            const coups = entier(r.coups);
            const appreciation = coups <= paires + 1 ? 'Quelle mémoire !' : coups <= 2 * paires ? 'Bien joué.' : 'Rejoue pour faire moins de coups.';

            return juste(`Les ${paires} paires en ${coups} coups. ${appreciation}`);
        },
        estRepondu: (p, r) => entier(r.coups ?? 0) >= p.paires.length,
    },

    lettres: {
        grade: (p, s, r) => (String(r.mot ?? '').toLowerCase() === s.mot.toLowerCase() ? juste() : faux(`Le mot était « ${s.mot} ».`)),
        estRepondu: (p, r) => [...String(r.mot ?? '')].length === p.lettres.length,
    },

    monnaie: {
        ecrire(centimes) {
            const [euros, reste] = [Math.trunc(centimes / 100), centimes % 100];

            return `${reste === 0 ? euros : `${euros},${String(reste).padStart(2, '0')}`}${NBSP}€`;
        },
        minimum(montant, valeurs) {
            let [reste, nombre] = [montant, 0];

            [...valeurs].sort((a, b) => b - a).forEach((valeur) => {
                nombre += Math.trunc(reste / valeur);
                reste %= valeur;
            });

            return reste === 0 ? nombre : null;
        },
        grade(p, s, r) {
            const pieces = liste(r.pieces).map(entier);
            const total = pieces.reduce((somme, piece) => somme + piece, 0);

            if (total !== entier(s.montant)) {
                return faux(`Tu as posé ${this.ecrire(total)}, il fallait ${this.ecrire(entier(s.montant))}.`);
            }

            if (p.max_pieces != null && pieces.length > p.max_pieces) {
                return partiel(0.5, `Le compte est juste, mais on peut le faire avec ${this.minimum(entier(s.montant), p.pieces)} pièces et billets seulement.`);
            }

            return juste();
        },
        estRepondu(p, r) {
            const pieces = liste(r.pieces).map(entier);

            return pieces.length > 0 && pieces.every((piece) => p.pieces.includes(piece));
        },
    },

    horloge: {
        minutes(heure) {
            const [h, m] = String(heure).split(':').map(entier);

            return (h || 0) * 60 + (m || 0);
        },
        grade(p, s, r) {
            const ecart = this.minutes(r.heure ?? '00:00') - this.minutes(s.heure);
            const minutes = this.minutes(s.heure);

            return ecart % 720 === 0
                ? juste()
                : faux(`Il fallait ${Math.trunc(minutes / 60)}${NBSP}h${NBSP}${String(minutes % 60).padStart(2, '0')}.`);
        },
        estRepondu: (p, r) => typeof r.heure === 'string' && /^\d{2}:\d{2}$/.test(r.heure),
    },

    tablette: {
        total: (p) => (p.forme === 'rectangle' ? p.lignes * p.colonnes : p.parts),
        grade(p, s, r) {
            const total = this.total(p);
            const coloriees = uniques(liste(r.cases).map(entier)).length;
            const attendues = Math.trunc((total * s.numerateur) / s.denominateur);

            return coloriees === attendues
                ? juste()
                : faux(`Tu as colorié ${coloriees} part${coloriees > 1 ? 's' : ''} ; il fallait en colorier ${attendues} sur ${total}.`);
        },
        estRepondu(p, r) {
            const cases = uniques(liste(r.cases).map(entier));

            return cases.length > 0 && Math.max(...cases) < this.total(p);
        },
    },

    carre_magique: {
        alignements: [[0, 1, 2], [3, 4, 5], [6, 7, 8], [0, 3, 6], [1, 4, 7], [2, 5, 8], [0, 4, 8], [2, 4, 6]],
        grille(p, r) {
            const cases = r.cases ?? {};

            return p.grille.map((valeur, i) => (valeur !== null ? valeur : estNumerique(cases[i]) ? entier(cases[i]) : null));
        },
        estMagique(grille) {
            return !grille.includes(null) && uniques(this.alignements.map((ligne) => ligne.reduce((somme, i) => somme + grille[i], 0))).length === 1;
        },
        grade(p, s, r) {
            const grille = this.grille(p, r);

            if (this.estMagique(grille)) {
                return juste();
            }

            const vides = p.grille.map((valeur, i) => (valeur === null ? i : null)).filter((i) => i !== null);
            const justes = vides.filter((i) => grille[i] === entier(s.grille[i])).length;
            const somme = s.grille.slice(0, 3).reduce((total, valeur) => total + entier(valeur), 0);

            return partiel(justes / vides.length, `Chaque ligne, chaque colonne et chaque diagonale doit faire ${somme}.`);
        },
        estRepondu(p, r) {
            return !this.grille(p, r).includes(null);
        },
    },

    pyramide: {
        vides: (p) => p.etages.flatMap((briques, etage) => briques.map((valeur, rang) => (valeur === null ? `${etage}-${rang}` : null)).filter(Boolean)),
        grade(p, s, r) {
            const cases = r.cases ?? {};
            const vides = this.vides(p);
            const fausses = vides.filter((cle) => {
                const [etage, rang] = cle.split('-').map(entier);

                return !estNumerique(cases[cle]) || entier(cases[cle]) !== entier(s.etages[etage][rang]);
            });

            return fausses.length === 0 ? juste() : partiel((vides.length - fausses.length) / vides.length, 'Chaque brique vaut la somme des deux briques posées dessous.');
        },
        estRepondu(p, r) {
            return this.vides(p).every((cle) => estNumerique((r.cases ?? {})[cle]));
        },
    },

    compte_est_bon: {
        calculer(a, operation, b) {
            return { '+': a + b, '−': a > b ? a - b : null, '×': a * b, ':': b > 0 && a % b === 0 ? a / b : null }[operation] ?? null;
        },
        rejouer(nombres, etapes) {
            let restants = [...nombres];

            for (const etape of etapes) {
                if (!Array.isArray(etape) || etape.length !== 3) {
                    return null;
                }

                const [a, operation, b] = [entier(etape[0]), String(etape[1]), entier(etape[2])];
                const ia = restants.indexOf(a);

                if (ia === -1) {
                    return null;
                }

                restants.splice(ia, 1);
                const ib = restants.indexOf(b);
                const resultat = this.calculer(a, operation, b);

                if (ib === -1 || resultat === null) {
                    return null;
                }

                restants.splice(ib, 1);
                restants = [...restants, resultat];
            }

            return restants;
        },
        grade(p, s, r) {
            const restants = this.rejouer(p.nombres.map(entier), liste(r.etapes));

            if (restants !== null && restants.includes(entier(p.cible))) {
                return juste();
            }

            return faux(`Une solution : ${s.etapes.map(([a, operation, b]) => `${a} ${operation} ${b} = ${this.calculer(entier(a), operation, entier(b))}`).join(' ; ')}.`);
        },
        estRepondu: (p, r) => liste(r.etapes).length > 0,
    },

    programmation: {
        nomCase: (c) => `${String.fromCharCode(65 + entier(c[0]))}${entier(c[1]) + 1}`,
        /** Programme de l'enfant limité aux blocs de la palette (Programmation::programmeDeLaPalette). */
        programme(p, r) {
            const palette = p.blocs ?? [];
            const garder = (instruction) => instruction && palette.includes(instruction.bloc);

            return liste(r.programme)
                .filter(garder)
                .map((instruction) =>
                    instruction.bloc === 'repeter'
                        ? { ...instruction, corps: liste(instruction.corps).filter((sous) => garder(sous) && sous.bloc !== 'repeter') }
                        : instruction,
                )
                .filter((instruction) => instruction.bloc !== 'repeter' || (instruction.corps.length > 0 && instruction.fois >= 2 && instruction.fois <= 10));
        },
        grade(p, s, r) {
            if (p.mode !== 'construire') {
                const donnee = liste(r.case).map(entier);

                return donnee[0] === entier(s.case[0]) && donnee[1] === entier(s.case[1]) ? juste() : faux(`Le hamster s’arrête en ${this.nomCase(s.case)}.`);
            }

            const programme = this.programme(p, r);
            const etapes = executer({ ...p.grille, murs: p.grille.murs ?? [], graines: p.grille.graines ?? [], depart: p.depart }, programme);
            const derniere = etapes.at(-1) ?? { x: p.depart.x, y: p.depart.y, ramassees: [], bloque: false };
            const bloque = derniere.bloque;
            const pas = etapes.filter((etape, i) => !etape.bloque && (i === 0 ? etape.x !== p.depart.x || etape.y !== p.depart.y : etape.x !== etapes[i - 1].x || etape.y !== etapes[i - 1].y)).length;
            const graines = (p.grille.graines ?? []).length;
            const ramassees = derniere.ramassees.length;
            const arrivee = p.grille.arrivee ?? null;
            const surArrivee = arrivee === null || (derniere.x === entier(arrivee[0]) && derniere.y === entier(arrivee[1]));
            const nombre = programme.reduce((total, instruction) => total + 1 + liste(instruction.corps).length, 0);

            if (!bloque && ramassees === graines && surArrivee) {
                return p.max_blocs != null && nombre > p.max_blocs
                    ? partiel(0.5, `Le hamster y arrive, mais avec ${nombre} blocs : on peut le faire en ${p.max_blocs} blocs au plus. Pense au bloc « répéter ».`)
                    : juste();
            }

            const retours = [];

            if (bloque) {
                retours.push(`Le hamster se cogne après ${pas} pas.`);
            }

            if (ramassees < graines) {
                const manque = graines - ramassees;
                retours.push(`Il manque ${manque} graine${manque > 1 ? 's' : ''}.`);
            }

            if (!bloque && !surArrivee) {
                retours.push(`Il s’arrête en ${this.nomCase([derniere.x, derniere.y])} au lieu de ${this.nomCase(arrivee)}.`);
            }

            return partiel(graines > 1 ? (0.5 * ramassees) / graines : 0, retours.join(' '));
        },
        estRepondu(p, r) {
            if (p.mode === 'construire') {
                return this.programme(p, r).length > 0;
            }

            const c = liste(r.case);

            return c.length === 2 && entier(c[0]) < p.grille.largeur && entier(c[1]) < p.grille.hauteur;
        },
    },
};

/** Types jouables dans la démo (les autres demandent le serveur ou un adulte). */
export const TYPES_DEMO = Object.keys(types);

export function estRepondu(type, payload, reponse) {
    return types[type].estRepondu(payload, reponse ?? {});
}

export function corriger(type, payload, solution, reponse) {
    return types[type].grade(payload, solution, reponse ?? {});
}
