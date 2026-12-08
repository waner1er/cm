/**
 * Scènes de jeu animées (voir App\Jeux\Scenes) : la fusée, le voilier ou l'oiseau file vers la cible choisie,
 * le ballon décrit sa courbe jusque dans le filet, le vaisseau tire et l'astéroïde éclate, la grenouille saute
 * et gobe la mouche. Tout est décoratif : la réponse reste celle des champs (radio, cases, texte) liés à Livewire.
 * Les positions sont mesurées à l'écran (sur téléphone, les cibles se rangent en lignes).
 * Les sprites en pixel art jouent la séquence nommée par leur `data-image` (voir « Sprites » dans scenes.css).
 *
 * La vue écoute `change` sur le plateau (un seul événement par choix, au doigt comme au clavier) et appelle `choisir`.
 * - `decor` : fusee, bateau, oiseau, paniers, tir ou glouton.
 * - `auto` : choix unique (QCM, vrai/faux) ; après un choix au doigt ou à la souris, la réponse part toute seule
 *   quand l'animation est finie. Au clavier (flèches), rien ne part avant « Valider ».
 * - `posee` : après correction, l'acteur attend près de la cible choisie (le ballon, sous son panier).
 * - `depart` : position de départ de l'acteur (vaisseau, grenouille), en pourcentage du plateau.
 * - `choisies` : cibles multiples (bulles), synchronisées par la vue avec `$wire.$set(…, false)`.
 */
export function scene({ decor = null, auto = false, posee = false, choisies = null, depart = null } = {}) {
    /** Vol du ballon en cours (animation Web). */
    let vol = null;
    /** Les gobages s'enchaînent : la grenouille finit une mouche avant de sauter sur la suivante. */
    let file = Promise.resolve();

    return {
        /** Position visée par l'acteur ({ x, y } en %, `cap` en degrés pour la fusée, `sens` ±1). */
        acteur: null,
        /** Séquence jouée par le sprite de l'acteur (null : celle de départ). */
        pose: null,
        choisies: choisies ?? [],
        parPointeur: false,

        init() {
            if (posee) {
                this.$nextTick(() => {
                    const choisie = this.$root.querySelector('.scene-cible:has(input:checked)');

                    if (choisie) {
                        this.acteur = decor === 'paniers' ? this.sousLePanier(choisie) : this.centre(choisie);
                    }
                });
            }
        },

        styleActeur() {
            if (!this.acteur) {
                return {};
            }

            return {
                '--ax': `${this.acteur.x}%`,
                '--ay': `${this.acteur.y}%`,
                '--cap': `${this.acteur.cap ?? 40}deg`,
                '--sens': this.acteur.sens ?? 1,
            };
        },

        choisir(evenement) {
            const champ = evenement.target;
            const cible = champ.closest?.('.scene-cible');
            const pointeur = this.parPointeur;
            this.parPointeur = false;

            if (!cible) {
                return;
            }

            if (decor === 'paniers') {
                this.lancer(cible, pointeur);
            } else if (decor === 'tir') {
                champ.checked ? this.tirer(cible) : this.relacher(cible);
            } else if (decor === 'glouton') {
                if (champ.checked) {
                    file = file.then(() => this.gober(cible)).catch(() => {});
                } else {
                    this.relacher(cible);
                }
            } else {
                this.voler(cible, pointeur);
            }
        },

        /**
         * QCM : l'acteur file vers la cible (transition CSS), la fusée pointe vers elle.
         */
        voler(cible, pointeur) {
            const arrivee = this.centre(cible);
            const ici = this.acteur ?? this.point(this.$root.querySelector('.scene-acteur'));
            const plateau = this.$root.getBoundingClientRect();
            const dx = ((arrivee.x - ici.x) * plateau.width) / 100;
            const dy = ((arrivee.y - ici.y) * plateau.height) / 100;

            this.acteur = { ...arrivee, cap: (Math.atan2(dx, -dy) * 180) / Math.PI, sens: dx < 0 ? -1 : 1 };

            if (pointeur) {
                this.envoyer(this.calme() ? 150 : 750);
            }
        },

        /**
         * Vrai ou faux : le ballon monte en cloche, passe au-dessus du cercle, descend dedans (derrière le filet),
         * fait bouger le filet et rebondit dessous.
         */
        lancer(cible, pointeur) {
            const arrivee = this.sousLePanier(cible);

            if (this.calme()) {
                this.acteur = arrivee;
                pointeur && this.envoyer(150);

                return;
            }

            const ballon = this.$root.querySelector('.scene-acteur');
            const panier = cible.querySelector('.pixel-panier');
            const plateau = this.$root.getBoundingClientRect();
            const boite = ballon.getBoundingClientRect();
            const cadre = panier.getBoundingClientRect();
            const depart = { x: boite.left + boite.width / 2, y: boite.top + boite.height / 2 };
            const cercle = { x: cadre.left + cadre.width / 2, y: cadre.top + (cadre.height * 26) / 40 };
            const entree = { x: cercle.x, y: cercle.y - boite.height * 0.7 };
            const filet = { y: cadre.top + (cadre.height * 37) / 40 };
            const fin = { x: plateau.left + (arrivee.x * plateau.width) / 100, y: plateau.top + (arrivee.y * plateau.height) / 100 };
            const sommet = Math.max(plateau.top + boite.height * 0.6, Math.min(depart.y, entree.y) - plateau.height * 0.22);
            const cloche = 4 * ((depart.y + entree.y) / 2 - sommet);
            const position = (x, y, echelle, z) => ({
                transform: `translate(${x - depart.x}px, ${y - depart.y}px) scale(${echelle})`,
                zIndex: z,
            });

            const images = [];

            for (let pas = 0; pas <= 12; pas++) {
                const t = pas / 12;
                images.push({
                    ...position(depart.x + (entree.x - depart.x) * t, depart.y + (entree.y - depart.y) * t - cloche * t * (1 - t), 1 - 0.25 * t, 3),
                    offset: 0.6 * t,
                });
            }

            images.push({ ...position(cercle.x, entree.y, 0.75, 1), offset: 0.61 });
            images.push({ ...position(cercle.x, cercle.y, 0.75, 1), offset: 0.68, easing: 'ease-in' });
            images.push({ ...position(cercle.x, filet.y, 0.75, 1), offset: 0.78, easing: 'ease-in' });
            images.push({ ...position(fin.x, fin.y, 0.75, 1), offset: 0.88, easing: 'ease-out' });
            images.push({ ...position(fin.x, fin.y - boite.height * 0.5, 0.75, 1), offset: 0.94, easing: 'ease-in' });
            images.push({ ...position(fin.x, fin.y, 0.75, 1), offset: 1 });

            vol?.cancel();
            this.pose = 'vol';
            vol = ballon.animate(images, { duration: 1300, fill: 'forwards' });
            setTimeout(() => panier.setAttribute('data-image', 'bouge'), 1300 * 0.66);

            const ce = vol;
            vol.finished
                .then(() => {
                    this.acteur = arrivee;
                    this.pose = 'repos';
                    this.$nextTick(() => ce.cancel());
                    pointeur && this.envoyer(200);
                })
                .catch(() => {});
        },

        /**
         * Tir : le vaisseau glisse sous l'astéroïde, tire, l'astéroïde éclate.
         */
        tirer(cible) {
            const asteroide = cible.querySelector('.pixel-asteroide');
            const arrivee = this.centre(cible);

            if (this.calme()) {
                asteroide?.setAttribute('data-image', 'eclat');

                return;
            }

            const tireur = this.centre(this.$root.querySelector('.scene-acteur'));
            this.acteur = { x: arrivee.x, y: depart?.y ?? tireur.y };

            const trait = this.$refs.trait;
            trait.setAttribute('x1', arrivee.x);
            trait.setAttribute('y1', tireur.y - 4);
            trait.setAttribute('x2', arrivee.x);
            trait.setAttribute('y2', arrivee.y);
            trait.classList.remove('tire');
            trait.getBoundingClientRect();

            setTimeout(() => trait.classList.add('tire'), 250);
            setTimeout(() => {
                if (cible.querySelector('input')?.checked) {
                    asteroide?.setAttribute('data-image', 'eclat');
                }
            }, 330);
        },

        /**
         * Glouton : la grenouille s'accroupit, saute vers la mouche, ouvre grand la bouche, déroule sa langue,
         * ramène la mouche, retombe et avale.
         */
        async gober(cible) {
            if (!cible.querySelector('input')?.checked) {
                return;
            }

            const mouche = cible.querySelector('.pixel-mouche');

            if (this.calme() || !mouche) {
                cible.classList.add('gobee');

                return;
            }

            const grenouille = this.$root.querySelector('.scene-acteur');
            const plateau = this.$root.getBoundingClientRect();
            const corps = grenouille.getBoundingClientRect();
            const boite = mouche.getBoundingClientRect();
            const proie = { x: boite.left + boite.width / 2, y: boite.top + boite.height / 2 };
            const saut = {
                x: (proie.x - (corps.left + corps.width / 2)) * 0.3,
                y: -Math.min(Math.max(corps.top + corps.height / 2 - proie.y, 0) * 0.4, plateau.height * 0.28),
            };

            this.pose = 'saut';
            await attendre(210);

            const envol = grenouille.animate(
                [{ transform: 'translate(0, 0)' }, { transform: `translate(${saut.x}px, ${saut.y}px)` }],
                { duration: 260, easing: 'cubic-bezier(0.2, 0.7, 0.4, 1)', fill: 'forwards' },
            );
            await envol.finished;

            this.pose = 'ouverte';
            const tete = grenouille.getBoundingClientRect();
            const bouche = { x: tete.left + tete.width / 2, y: tete.top + tete.height * 0.44 };
            await this.langue(bouche, proie, 130);

            const ramenee = mouche.animate(
                [{ transform: 'none' }, { transform: `translate(${bouche.x - proie.x}px, ${bouche.y - proie.y}px) scale(0.4)` }],
                { duration: 190, easing: 'ease-in', fill: 'forwards' },
            );
            await Promise.all([ramenee.finished, this.langue(bouche, proie, 190, true)]);

            cible.classList.add('gobee');
            this.pose = 'avale';

            const chute = grenouille.animate(
                [{ transform: `translate(${saut.x}px, ${saut.y}px)` }, { transform: 'translate(0, 0)' }],
                { duration: 240, easing: 'ease-in', fill: 'forwards' },
            );
            envol.cancel();
            await chute.finished;
            chute.cancel();

            await attendre(650);
            this.pose = 'repos';
            await attendre(60);
        },

        /**
         * Déroule (ou enroule) la langue de la bouche à la proie, en pixels d'écran.
         */
        langue(bouche, proie, duree, retour = false) {
            const trait = this.$refs.trait;
            const plateau = this.$root.getBoundingClientRect();
            const enPourcent = (point) => ({
                x: ((point.x - plateau.left) / plateau.width) * 100,
                y: ((point.y - plateau.top) / plateau.height) * 100,
            });
            const de = enPourcent(bouche);
            const a = enPourcent(proie);

            trait.setAttribute('x1', de.x);
            trait.setAttribute('y1', de.y);
            trait.classList.add('langue');

            return new Promise((resolve) => {
                const debut = performance.now();
                const pas = (maintenant) => {
                    const t = Math.min(1, (maintenant - debut) / duree);
                    const longueur = retour ? 1 - t : t;
                    trait.setAttribute('x2', de.x + (a.x - de.x) * longueur);
                    trait.setAttribute('y2', de.y + (a.y - de.y) * longueur);

                    if (t < 1) {
                        requestAnimationFrame(pas);
                    } else {
                        retour && trait.classList.remove('langue');
                        resolve();
                    }
                };
                requestAnimationFrame(pas);
            });
        },

        /**
         * Cible relâchée : l'astéroïde se reforme, la mouche revient.
         */
        relacher(cible) {
            cible.querySelector('.pixel-asteroide')?.setAttribute('data-image', 'repos');

            const mouche = cible.querySelector('.pixel-mouche');
            mouche?.getAnimations().forEach((animation) => animation.cancel());
            cible.classList.remove('gobee');
        },

        envoyer(delai) {
            if (!auto) {
                return;
            }

            const formulaire = this.$root.closest('form');
            setTimeout(() => formulaire?.requestSubmit(), delai);
        },

        /**
         * Un point d'un élément (fractions de sa largeur et de sa hauteur), en pourcentage du plateau.
         */
        point(element, fx = 0.5, fy = 0.5) {
            const plateau = this.$root.getBoundingClientRect();
            const boite = element.getBoundingClientRect();

            return {
                x: ((boite.left + boite.width * fx - plateau.left) / plateau.width) * 100,
                y: ((boite.top + boite.height * fy - plateau.top) / plateau.height) * 100,
            };
        },

        centre(cible) {
            return this.point(cible);
        },

        /**
         * Où le ballon finit sa course : posé juste sous le filet du panier.
         */
        sousLePanier(cible) {
            const panier = cible.querySelector('.pixel-panier') ?? cible;
            const bas = this.point(panier, 0.5, 1);
            const ballon = this.$root.querySelector('.scene-acteur');
            const plateau = this.$root.getBoundingClientRect();
            const rayon = ballon ? ((ballon.getBoundingClientRect().height * 0.75) / 2 / plateau.height) * 100 : 3;

            return { x: bas.x, y: bas.y + rayon + 1 };
        },

        calme() {
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        },
    };
}

function attendre(duree) {
    return new Promise((resolve) => setTimeout(resolve, duree));
}
