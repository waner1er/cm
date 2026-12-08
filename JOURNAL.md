# Journal de bord

> Entrées les plus récentes en haut. Format : ce qui a été fait, décisions, pièges, prochaine étape.

---

## 2026-12-08 (matin) — Scènes de jeu animées et sprites en pixel art

**Fait**
- Scènes à la Calcul@TICE qui habillent les types existants : fusée et planètes, voilier et bouées, oiseau et nuages (QCM) ; ballon et paniers (vrai ou faux) ; vaisseau et astéroïdes, grenouille et mouches (bulles) ; météore (réponse courte). La correction ne change pas.
- Cinq jeux de plus (tables, ordre de grandeur, compléments, doubles et moitiés, pluie de météores) et quatre générateurs.
- Page « Jeux » : bandeau des matières, sans barre de défilement.
- Générateur de pixel art `outils/pixels/sprites.py` : 16 sprites, 23 séquences de 6 à 8 images (Erwan : « minimum 6 »). Chorégraphies en JS : le ballon va jusque dans le filet, la grenouille saute et gobe la mouche avec sa langue, l'astéroïde explose.
- Vérifié dans Chrome sur ordinateur et à 390 px.

**Décisions**
- Le JS écoute `change` sur le plateau au lieu du clic sur l'étiquette : un seul événement par choix, au doigt comme au clavier. Un clic sur une étiquette en déclenchait deux, ce qui faisait tirer quand on relâchait une cible.
- Une séquence de sprite est une bande d'images que le CSS fait glisser par `steps()`.

**Pièges**
- Une animation par image (avec des délais décalés) se désynchronisait : le sprite disparaissait par moments. D'où les bandes.
- Le liseré en `filter: drop-shadow` fait peindre le sprite par-dessus le texte et les marques : il faut un `z-index` sur le texte et la marque.
- Couper la bande avec l'`overflow` du SVG ne suffit pas : le cadre est plus grand que l'image (fusée, grenouille dans une boîte carrée), on voyait des bouts des images voisines, et chez Erwan les bandes entières (5 grenouilles, 6 vaisseaux). Correction : chaque bande est dans une fenêtre (SVG imbriqué) de la taille exacte d'une image. `<x-scenes.pixel>` ne décore plus que la première balise `<svg` (`Str::replaceFirst`).

**Prochaine étape**
- Relecture par Erwan (planche des sprites à régénérer depuis le script), publication de la démo (`npm run build` puis `php artisan demo:exporter`), essai sur un vrai téléphone.

---

## 2026-12-08 (fin de nuit) — Imagier dans les jeux et les questionnaires

**Fait**
- Remarque d'Erwan : aucun élément graphique dans les jeux ni les questionnaires. Choix d'Erwan : illustrer le contenu, avec un imagier commun aux quatre univers.
- `outils/imagier/dessiner.py` écrit 185 dessins SVG originaux (style trait foncé et aplats, 64 × 64) et l'index `resources/imagier/mots.json` (971 mots français et anglais).
- `App\Support\Imagier` : mot reconnu avec ou sans article, couleurs en pastilles. Branché sur bulles, classement, ordre, QCM, écoute, appariement et memory (un seul dessin par paire, pour qu'il reste à retrouver le mot).
- Planche de contrôle relue dans Chrome ; partie « grand tri des sciences » jouée : toutes les étiquettes de la mare sont illustrées.

**Pièges**
- « sur / devant / derrière » : l'ordre de dessin balle-carton était inversé, la balle « devant » était cachée.
- « rose » retiré de la fleur pour rester une couleur.
- Couverture mesurée sur toutes les étiquettes courtes enregistrées : environ un mot sur cinq. Le reste est surtout grammatical ou abstrait (pronoms, temps, titres d'œuvres, règles de vie) et n'a pas à être dessiné.

**Prochaine étape**
- Relecture par Erwan des réservoirs et des dessins (`resources/imagier`, planche à générer depuis le script).
- Publication de la démo (GitHub Pages à activer), puis essai sur un vrai téléphone et une vraie tablette.

---

## 2026-12-08 (nuit) — Jeux par matière, moitié jeux / moitié questions

**Fait**
- Mode « jeu » à la Calcul@TICE : catalogue de 53 jeux écrits en PHP (`App\Jeux\Catalogue`), parties de 5 à 20 manches, 3 niveaux (le suivant s'ouvre à 8 sur 10), chrono par manche vérifié côté serveur, étoiles, record (`App\Jeux\Palmares`), bilan avec « Niveau suivant ».
- Page « Jeux » (`/jeux`, lien dans l'en-tête), rangée par matière.
- Séances « S'entraîner » : autant de jeux que de questionnaires, mélangés au hasard (`RegistreTypes::QUESTIONNAIRES`).
- Réservoirs : nouvelles sections `ordre`, `categories`, `ecoute` (tirée des paires d’anglais avec `langue: en`). 58 notions de plus (mesure : 5 jeux sur 10 en moyenne par séance dans chaque matière), dont les 23 de français qui n'avaient que des questionnaires. Frises chronologiques en histoire.
- 14 générateurs de maths de plus : ranger des entiers, décimaux, fractions ; funambule sur droite graduée ; bulles (compléments, divisions, suites, fractions, écritures décimales) ; memory des décompositions et des fractions décimales.
- Scripts des décors gardés dans `outils/decors/` (validé par Erwan).

**Décisions**
- Erwan : la page d'une matière ne montre pas les jeux en haut. Elle liste les notions ; « S'entraîner » mélange jeux et questions. Les parties à niveaux sont sur la page « Jeux ».
- Grille de 100 remplacée par « Attrape les multiples » ; défi chrono = 20 calculs à 8, 6 puis 4 s (même moteur que les autres jeux).
- Les jeux de banque (`type`, ex. carte éclair) acceptent eux aussi des motifs de notions (`hg-*`).

**Pièges**
- Une notion qui gagne un réservoir n'est plus « sans générateur » : deux tests visaient `fr-poesie`, ils visent maintenant `arts-musee-patrimoine`.
- Les bulles « touche le sujet » n'ont qu'une bonne bulle : c'est permis (au moins 3 bulles en tout, au moins une bonne).

**Essai dans Chrome (une partie par matière, jusqu'au bilan)**
- Tout s'enchaîne : manches, chrono (« Temps écoulé ! »), correction, bilan, étoiles, niveau 2 ouvert après un sans-faute.
- Corrigé : la frise s'affichait parfois déjà rangée (le générateur mélangeait, puis l'affichage re-mélangeait et pouvait retomber sur la solution). Les listes et les lettres générées sont maintenant enregistrées dans le bon ordre, comme les exercices rédigés ; `Melangeur::ordre()` compare aussi les lettres (« elle »).
- Corrigé : mots répétés dans « Lettres en vrac » (2 mots courts seulement) → 12 mots courts ajoutés, 8 instruments ajoutés, « Instruments en vrac » en 6 manches.
- Corrigé : curseur placé dans le champ à chaque manche, « Suivant » reçoit le focus (défi chrono jouable au clavier seul) ; points du bilan illisibles dans l'univers inventeurs ; « .. » en fin d'explication.
- Remarque d'Erwan : aucun élément graphique (animaux, personnages, objets) dans les jeux ni les questionnaires → à proposer.

**Prochaine étape**
- Illustrer les exercices (proposition à valider par Erwan) ; réexporter la démo (`npm run build` puis `php artisan demo:exporter`).
- Relecture des nouveaux réservoirs par Erwan (phase 8).

---

## 2026-12-08 (soir) — Décors des quatre univers

**Fait**
- Chaque univers a son décor illustré, posé en « cadre de scène » (option choisie par Erwan) :
  - sur grand écran (à partir de 1 440 px), deux scènes fixes dans les marges, de part et d'autre de la colonne de contenu, et un élément qui traverse le haut de l'écran (avion, comète, avion en papier) ;
  - en dessous, une bande illustrée au pied de la page, après le contenu ;
  - rien derrière les exercices.
- Explorateurs : jungle (cocotiers, monstera, perroquet, singe, papillons, petit avion à hélice).
  Enquêteurs : bureau d'enquête en riso (loupe, chapeau de détective, dossiers, indices punaisés, traces de pas, chat noir).
  Station : espace (planète à anneaux, lune, fusée, satellite, astronaute, étoiles, Terre).
  Inventeurs : labo sur plan d'atelier (béchers, pipette, ballon chauffé, tubes à essai, engrenages, ampoule, lignes de cote).
- `<x-enfant.decor>` rend le décor de l'univers courant dans `layouts/app.blade.php`, et les quatre dans la démo, où le CSS montre celui de `data-univers`.
- La démo gagne un choix « Change d'univers », retenu sur l'appareil (localStorage).
- Animations lentes : palmes, ailes, hélice, pas, scintillement, flamme, bulles, goutte, engrenages, clignement du chat. Toutes coupées avec `prefers-reduced-motion`.
- Tests : le layout ne contient que le décor de l'univers de l'enfant (4 univers), et l'export de la démo contient les quatre. 521 tests au vert. Démo réexportée dans `docs/`.

**Décisions**
- Dessins SVG originaux, écrits dans le projet, sans Figma pour l'instant (option « code d'abord »). Avion d'aventurier générique, sans emprunt à un film.
- Pas de sprite `<symbol>`/`<use>` : Chrome n'anime pas l'intérieur d'un `<use>`. Chaque dessin est recopié à sa place, en `<svg>` imbriqué (de 26 à 70 Ko par univers ; un seul est envoyé dans l'application).
- Les scènes latérales ne s'affichent qu'à partir de 90rem : entre 1 360 et 1 440 px, les marges étaient trop étroites et les dessins devenaient minuscules.

**Pièges**
- Les captures automatiques redémarrent les animations à chaque fois : pour voir si une animation joue, il faut comparer deux vues de Chrome prises à quelques secondes d'écart.
- Deux attributs `transform` sur un même élément cassent le SVG : le décalage riso est posé sur un `<g>` qui enveloppe la forme.

**Prochaine étape**
- Erwan regarde les décors dans les quatre univers et dit ce qu'il faut retoucher (densité, couleurs, éléments à ajouter ou retirer).
- Phase 8 : relire les réservoirs YAML.

---

## 2026-12-08 (fin) — Sept nouveaux jeux, réservoirs, remise à zéro et démo visiteur

**Fait**
- Sept types de jeux : `monnaie`, `horloge`, `tablette`, `carre_magique`, `pyramide`, `compte_est_bon` et `lettres`.
  - Chacun a sa vue, son composant Alpine (`resources/js/jeux.js`) et sa correction en PHP.
  - Testés dans `JeuxTest.php` et joués dans Chrome jusqu'à la correction.
- Dix générateurs de jeux en maths : caisse, horloge, tablettes, carré magique (Lo Shu transformé), pyramide (avec un solveur), compte est bon, bulles de multiples, memory des tables et des doubles.
  - Une notion peut avoir plusieurs générateurs : ils passent à tour de rôle dans la séance.
- Réservoirs `database/reservoirs/{matiere}/{notion}.yaml` dans 74 notions des 7 matières.
  - Ce sont des listes de bulles, de paires, de mots et d'affirmations vrai/faux.
  - `GenerateurReservoir` y pioche à chaque séance : un memory, un QCM, des lettres mélangées ou un vrai/faux, à la difficulté visée (plus de cartes ou de bulles, des mots plus longs).
- `php artisan cm:reinitialiser` vide la base, puis recharge le référentiel, les lots et les profils de test, et valide les brouillons.
  - Lancée sur la base locale : 1 934 exercices validés.
  - Connexion parent : admin@admin.com / password. Profil enfant : Camille, code 1234.
- Démo visiteur pour GitHub Pages : `php artisan demo:exporter` écrit dans `docs/` 2 596 exercices dans 17 types, sans compte ni score.
  - Correction en JavaScript (`resources/js/demo/correction.js`), avec un test de parité contre PHP (Node).
- 520 tests au vert.

**Décisions**
- Les tirages des réservoirs sont validés d'office, comme ceux des générateurs de calcul. Le contrôle humain se fait en relisant les fichiers YAML ; une case est ajoutée en phase 8, à traiter en priorité.
- `cm:reinitialiser` valide tous les brouillons par défaut, pour avoir une application complète. Avec `--brouillons`, la règle de relecture s'applique de nouveau.
- La démo reprend les composants Blade de l'application, rendus à l'export.
  - Alpine vient du paquet Livewire : aucune dépendance npm ajoutée.
  - Les jeux qui demandent le serveur ou un adulte restent hors de la démo : dessin, géométrie, cartes, droite graduée, opérations posées, écoute, lecture.

**Pièges**
- Une carte de memory est limitée à 40 caractères. Les paires plus longues ne servent qu'aux QCM (`cartesCourtes`).
- `migrate:fresh` ne passe pas dans la transaction de `RefreshDatabase` : SQLite refuse le VACUUM. Le test de `cm:reinitialiser` est donc dans `tests/Unit`, avec `pest()->extend(TestCase::class)`.
- Le CSS compilé appelle les polices par `/fonts/…` : l'export réécrit ce chemin en `../fonts/` pour que la démo marche dans un sous-dossier de GitHub Pages.
- Dans cette fenêtre Chrome, les clics simulés de l'outil ne passaient pas (profil, lettres) : les essais ont été faits avec des clics JavaScript.

**Prochaine étape**
- Erwan active GitHub Pages : branche `main`, dossier `/docs`, après commit.
- Relire les réservoirs.
- Puis la partie de jeu (manches, niveaux, chrono, étoiles) et les pages « Jeux ».

---

## 2026-12-08 (suite) — Bulles et memory dans les 7 matières

**Fait**
- Types `bulles` (toucher toutes les bonnes bulles) et `paires` (memory, retrouver les paires).
- 51 exercices en brouillon, puis validés en base locale :
  - maths : table de 7, multiples de 5 et de 3, doubles et moitiés, décimaux > 3,5, fractions décimales, conversions de longueurs et de durées, solides, propriétés des figures ;
  - français : verbes, adjectifs, déterminants, contraires, synonymes, famille de « terre », pluriels, expressions ;
  - anglais : nombres, famille, météo, émotions, jours, fournitures, sports ;
  - histoire-géo : dates de 1789, de François Ier et d'Henri IV, château fort, clergé, explorateurs, continents ;
  - sciences : vertébrés, herbivores, dissolution, objets opaques, sens, instruments météo ;
  - EMC : numéros d'urgence, symboles de la République, écogestes, incivilités, données personnelles ;
  - arts : mélanges de couleurs, couleurs primaires et chaudes, familles d'instruments, instruments à cordes, paramètres du son, compositeurs, artistes.
- Nouveaux lots : `maths-calcul-mental-numeration`, `arts-instruments-orchestre`, `arts-parametres-du-son`, `arts-oeuvres-musicales`, `arts-situer-une-oeuvre`.
- Vérifié dans Chrome (univers Station) : memory joué jusqu'au bout (« Les 4 paires en 5 coups »), bulles avec une erreur et un oubli (« Presque », retour nommé). 412 tests au vert.

**Pièges**
- Une case à cocher liée par `wire:model` à une clé absente de la réponse fonctionne en booléen : toucher une bulle les cochait toutes. La sélection vit donc dans Alpine (`x-model` sur un tableau), envoyée par `$wire.$set` sans requête.
- Avec Alpine, `x-bind:data-…="false"` retire l'attribut : en CSS, cibler `:not([data-visible])` et non `[data-visible='false']`.

**Prochaine étape** : la partie de jeu (manches, niveaux, chrono, étoiles, record) et la page « Jeux » de chaque matière, puis les types `monnaie`, `horloge`, `tablette`, `carre_magique`, `pyramide`, `compte_est_bon` et `lettres` avec leurs générateurs.

---

## 2026-12-08 — Phase 10 : jeux et exercices applicatifs, le hamster programmeur

**Fait**
- Erwan trouve les entraînements trop « formulaires » : nouvelle **phase 10** dans le plan, inspirée du principe de Calcul@TICE (parcouru dans Chrome : un jeu par compétence, partie courte, niveaux, chrono, score, record ; manipulations : grille de 100, caisse, bateau sur la droite graduée, memory, briques, carré magique, funambule, canards, tablette de chocolat, horloges). On ne reprend ni l'apparence ni les noms.
- Premier type applicatif : **`programmation`**, des blocs façon Scratch (avancer, tourner, flèches, répéter). Le hamster ramasse des graines sur un quadrillage. Deux modes : construire un programme ou prédire la case d'arrivée. L'exécution est animée et le bloc en cours est surligné. La correction rejoue le programme en PHP (`App\Exercises\Programme`), et l'import refuse une énigme sans solution ou qui dépasse son nombre de blocs.
- 20 énigmes en brouillon (10 en maths avec flèches, 10 en sciences avec avancer/tourner), écrites avec un script qui les vérifie, importées puis validées en base locale comme le reste.
- Vérifié dans Chrome : séance « Programmer un robot », programme avec boucle, animation, « Exact ! », et un programme faux (« Il s'arrête en B2 au lieu de D1 »). 405 tests au vert.

**Décisions**
- Une boucle ne contient pas d'autre boucle (suffisant en CM1, interface plus simple au doigt). On ajoute les blocs en les touchant, sans glisser-déposer.
- Blocs aux couleurs fixes dans tous les univers (mouvement bleu, rotation violet, boucle orange) : ce sont des repères d'apprentissage.
- Les mécaniques de jeu seront des types d'exercices ; une partie de jeu réutilisera la séance (mode `jeu`).

**Pièges**
- Les tests qui passent par `RegistreTypes::valider` ont besoin de l'application : ils vont dans `tests/Feature` (les tests `Unit` ne la démarrent pas).
- Dans Chrome piloté par l'extension, les clics physiques fonctionnent de nouveau.

**Prochaine étape** : la couche « jeu » (catalogue, partie en manches avec niveaux, chrono, score, étoiles et record, pages « Jeux »), puis les mécaniques `bulles`, `paires`, `monnaie`, `horloge`, etc.

---

## 2026-12-08 — Tous les exercices validés en base locale

**Fait**
- À la demande d'Erwan, qui veut voir l'application complète : les 1 409 brouillons passent en `valide` **dans la base locale seulement**. Les fichiers `database/exercices/*.json` restent en `brouillon` : ce sont eux qui servent de référence pour les relectures de la phase 8, et aucune case n'a été cochée.
- Liste des refs concernées : `storage/app/brouillons-avant-validation.txt` (hors dépôt).

**Pièges**
- Un `exercices:importer` verra un écart de statut entre la base et les fichiers. Ne pas lancer l'export vers les fichiers, sinon les brouillons seraient marqués validés sans relecture.

---

## 2026-12-07 (soir) — Intégration de la maquette Claude Design

**Fait**
- Thème de l'espace enfant repris de la maquette (`espace-enfant/`) : `resources/css/theme.css`, polices auto-hébergées, 4 univers pilotés par `data-univers` sur `<body>`.
- Choix de l'univers par l'enfant : enum `App\Support\Univers`, vocabulaire `lang/fr/univers.php`, page `/univers` (au premier lancement après le PIN, puis via « Mon univers »).
- Tous les écrans enfant repris : profils et pavé du PIN, accueil (séance du jour, tuiles de matières), matière, séance, bilan, progression, dessins.
- Les 15 types d'exercices passent aux composants du thème (`.option`, `.trou`, `.case`, `.etiquette-mobile`, `.depot`) avec les états juste / à moitié / pas encore / correction, une marque de forme et un libellé pour lecteur d'écran (`<x-enfant.etat>`). Plus de rouge ni de croix.
- Panels Filament parent et admin en vert `#1E5A46` et Atkinson Hyperlegible ; l'aperçu admin des exercices s'affiche dans l'univers Explorateurs.
- Vérifié dans Chrome à 390, 820 et 1 912 px dans les 4 univers. 396 tests au vert.

**Décisions**
- Pas de `ThemeManager` ni de `config/themes/` : un enum et un fichier de langue suffisent (§9.1 du plan mis à jour).
- `theme.css` est importé tel quel par le thème admin pour l'aperçu des exercices ; l'échelle de texte et les règles de base (body, titres) restent dans `app.css` pour ne pas toucher Filament.
- Noms courts sur les tuiles de matières (`Subject::nomCourt()` : Maths, Histoire-géo, Sciences) : le thème a été dessiné pour des noms courts.
- Le choix d'une option (QCM, vrai/faux) s'affiche sans aller-retour serveur : `.option:has(> input:checked)` reprend l'état « sélectionné ».

**Pièges**
- Lancer une mission plantait sous MySQL : `abs(difficulte - ?)` déborde, `difficulte` étant non signée. Les tests tournent sous SQLite et ne le voyaient pas. Remplacé par un `case when` (`PracticeSession::tirerExercices`).
- Les zones des cartes SVG utilisaient des variables locales `--fond` et `--trait`, homonymes de celles du thème : renommées `--carte-*`.
- Dans Chrome piloté par l'extension, les clics physiques n'arrivaient plus à la page (aucun événement reçu) : les vérifications ont été faites avec des clics JavaScript. À revoir sur un vrai appareil.

**Prochaine étape** — phase 7 : personnages par matière et leurs répliques, puis XP, badges et série de jours.

---

## 2026-12-07 — Relectures regroupées, phase 6 terminée (banques visuelles et arts plastiques)

**Fait**
- Plan réorganisé à la demande d’Erwan, qui ne comprenait pas pourquoi des cases restaient vides à chaque phase : les sous-cases « relue par Erwan » sont regroupées dans une nouvelle **phase 8 — Relectures d’Erwan**, placée avant la mise en ligne (devenue phase 9), puisque seuls les exercices `valide` sont proposés aux enfants. Les phases 3 et 5 passent en ✅.
- Phases 5 et 6 commitées (`afd7a6a`).
- 167 exercices en brouillon : 105 de géométrie, cartes et schémas, 62 d’arts plastiques (voir la phase 6 du plan). 5 nouveaux lots de maths, 7 lots d’arts dans `database/exercices/arts/`. Tous importés et rendus sans erreur dans l’aperçu de l’admin ; 390 tests au vert.

**Décisions**
- Une phase de rédaction se coche quand le contenu est écrit en brouillon et passe les tests ; chaque relecture devient une ligne de la phase 8.
- Symétrie : axes horizontaux et verticaux seulement, comme le demande le programme de CM1.
- Restent sans exercice adapté : patrons du cube, tableaux et diagrammes (aucun type ne les dessine), appareil digestif (pas au programme de CM1), éducation musicale et histoire des arts (question ouverte au §15 : il faudrait de vrais extraits sonores).

**Pièges**
- La figure donnée (`payload.figure`) ne compte pas dans la réponse : un polygone doit être tracé en entier par l’enfant. Donner des points (A, B) plutôt qu’un côté déjà tracé.
- Une contrainte `polygone` avec un seul point dans `passe_par` accepte aussi la figure tracée de l’autre côté de ce point : en fixer deux, en diagonale, quand la position compte.
- La figure donnée est grise et une droite n’affiche pas de nom : l’étiquette « d » est un point nommé posé sur une extrémité de la droite.

**Prochaine étape** — phase 7 (ludification) : `ThemeManager` et thèmes de départ.

---

## 2026-12-05 (nuit) — Phase 6 : géométrie, cartes, frises et schémas

**Fait**
- Outil de géométrie maison en SVG (`resources/js/geometrie.js`) et type `geometrie_guidee` corrigé par contraintes en PHP (`App\Exercises\Geometrie`) : polygones retrouvés dans les traits, côtés tracés en plusieurs fois réunis, lettres A, B, C… sur la correction.
- Fonds de carte SVG dans `resources/svg/maps/` à partir de Natural Earth et france-geojson (téléchargés une fois, convertis par un script Python hors dépôt) : continents, océans, grandes régions du monde, régions de France. Les pays d'une même zone sont fusionnés.
- Types `carte_zones` et `schema_a_legender` sur une base commune `ZonesSvg` : toucher la zone demandée, ou toucher une étiquette puis sa zone ; correction en vert/orange sur le dessin. `FondsSvg` lit les zones (`data-zone`, `data-nom`, `data-x`, `data-y`) et injecte les états.
- 5 schémas dessinés en SVG (`resources/svg/schemas/`) : plante, circuit électrique, appareil digestif, cycle de l'eau, squelette ; étiquettes au bout de traits de rappel.
- Frise chronologique : `periodes` sur `droite_graduee` (bandes nommées au-dessus de la droite).
- Tout vérifié dans Chrome sur des pages de test statiques ; tests au vert.

**Pièges**
- Remplissage SVG : avec `evenodd`, un trou d'océan qui ne coïncide pas exactement avec le polygone de la mer bordière laisse un trou blanc (golfe du Mexique). Solution : anneaux orientés (extérieur / trous en sens contraires), rendu `nonzero`, et océans sans leurs trous (les terres sont dessinées par-dessus).
- Dans un schéma, une règle CSS d'état qui peint `fill` remplirait aussi les traits (`fill="none"`) : ces traits reçoivent la couleur en `stroke`, et les zones de toucher transparentes (`data-cible`) sont exclues.
- Un `dataset` Pest calculé par une closure est évalué avant le démarrage de l'application : pas de `resource_path()` dedans.

**Prochaine étape** — dessin libre : canvas perfect-freehand, table `drawings`, type `dessin_libre` corrigé par le parent, écrans « Dessins à corriger » et « Mes dessins ». Puis les banques (géométrie, cartes, schémas, arts plastiques).

---

## 2026-12-05 (soir) — Le hamster sur tous les écrans

**Fait** (demande d'Erwan : un fil conducteur dans toute l'application)
- `<x-hamster-bulle>` : le hamster et une bulle de texte, en haut du choix du profil, du code PIN, de l'accueil, de la page matière, du bilan et de « Ma progression ». Humeur selon la situation (voir §9.4) ; `Humeur::pourBilan` et `Humeur::pourProgression` testés.
- Portrait fixe du hamster (`portrait.webp`, `favicon.png`) extrait de la première image de la bande neutre : logo des panels parent et admin, icône d'onglet partout.
- Pages d'erreur 403, 404, 419, 500, 503 avec le hamster, sans Vite ni JavaScript.
- 348 tests au vert, assets recompilés. Vérifié dans Chrome : appareil non reconnu, connexion parent, page 404.
- Animation ralentie de 10 à 6 images/s (trop rapide d'après Erwan) : `IMAGES_PAR_SECONDE` dans `resources/js/exercices.js`.

**Pièges**
- Un composant de page Livewire monofichier partage ses `use` avec son gabarit : `Humeur::` s'écrit sans chemin complet.
- `@props` ne marche que dans un composant anonyme : la vue du logo Filament (`view('filament.logo', …)`) n'en a pas.
- Deux fichiers de test Pest qui déclarent la même fonction globale font planter toute la suite : nommer les aides de test de façon unique.

**Prochaine étape** — essayer une vraie séance avec Lise (PIN 1234), puis phase 6 (dessin).

---

## 2026-12-05 (fin) — Phase 5 : générateurs de conjugaison et banques

**Fait**
- Opérations posées : les générateurs d'addition, de soustraction et de multiplication produisent des `calcul_pose` (multiplicateur sans 0 au niveau 2, virgule à placer au niveau 3). `exercices:generer` sait afficher `calcul_pose` et `conjugaison_tableau`.
- `Conjugueur` : présent, imparfait, futur et passé composé ; 1er groupe et ses variantes (-cer, -ger, -eler/-eter, é/è, -yer), 2e groupe, être, avoir et 8 irréguliers. Testé contre 45 formes écrites à la main. 5 générateurs `conjugaison_tableau` (`fr-present`, `fr-imparfait`, `fr-futur`, `fr-passe-compose`, `fr-verbes-1er-groupe-particuliers`).
- Lots en brouillon, importés : 11 notions de lecture du français (82 exercices), anglais (175), EMC (77), histoire-géographie (117 en plus des 6 de démo), sciences et technologie (125 en plus des 6 de démo). 1 296 exercices dans la base, tous rendus sans erreur dans l'aperçu.
- `Exercise::enonce()` résume les types sans question (« Lecture : titre », « Pose et calcule : … », « Conjugue … ») : le contrôle de longueur ne mesure plus le texte d'une lecture.
- Texte à trous : les retours à la ligne du texte sont affichés (dialogues, carte postale).
- 333 tests au vert.

**Décisions**
- Relecture reportée comme pour le français et les maths : sous-cases « rédigée » cochées, « relue » non cochées. Les faits d'EMC (numéros d'urgence, lois) sont à revérifier en priorité.
- Les lots de la phase 5 utilisent les nouveaux types là où ils apportent quelque chose : écoute en anglais, frises sur droite graduée, clés de détermination en lecture.

**Pièges**
- Texte à trous : une liste de réponses acceptées pour un seul trou doit être imbriquée (`[["fine"]]`), sinon chaque réponse compte comme un trou. Et toutes les réponses acceptées doivent figurer dans `choix`.
- Mettre `whitespace-pre-line` sur le paragraphe d'un texte à trous ferait apparaître les retours à la ligne du gabarit Blade : on passe par `nl2br(e(...))` sur chaque morceau.

**Prochaine étape** — essayer une vraie séance avec Lise (PIN 1234) sur les nouveaux types et le hamster, notamment les voix anglaises de la synthèse vocale. Ensuite phase 6 (dessin). Les fractions sur la droite graduée (maths) peuvent maintenant être rédigées avec `droite_graduee`.

---

## 2026-12-05 (suite) — Phase 5 : types interactifs et hamster

**Fait**
- SortableJS (dépendance npm) + `resources/js/exercices.js` : composants Alpine `glisserDeposer`, `droiteGraduee`, `calculPose`, `lectureAVoixHaute`, `hamster`, enregistrés sur `alpine:init`, chargés aussi dans le panel admin (render hook `HEAD_END`).
- Contrat `ExerciseType` : `reglesReponse()` et `reponseLisible()` ; la séance et `Attempt::reponseLisible()` délèguent au type.
- 7 types : `classement` (catégories ou ordre), `appariement`, `droite_graduee` (placer / lire, tolérance), `calcul_pose` (disposition recalculée en PHP, produits partiels, virgule à placer), `conjugaison_tableau`, `ecoute` (synthèse vocale du navigateur), `lecture_comprehension` (sous-questions corrigées par leur type). `Melangeur` pour un ordre mélangé stable.
- Hamster animé en haut de chaque exercice (demande d'Erwan) : planche découpée en 12 bandes WebP 12 × 256 px, humeurs selon les réponses (`App\Support\Humeur`) et le temps (navigateur). Voir §9.4 du plan.
- Tests : correction des 7 types, schémas, séance Livewire, aperçu admin, humeurs. 268 tests au vert. Assets recompilés.
- Vérifié dans Chrome sur une page de test statique (composants rendus en HTML, faux `$wire`) : glisser-déposer et échange d'étiquettes, point aimanté sur la droite, saisie de droite à gauche, virgule, enchaînements d'animation du hamster.

**Décisions** — voir §5.1 (« Décision phase 5 ») et §9.4 du plan.

**Pièges**
- Dans un même fichier Blade, `@php(...)` en ligne mélangé à des blocs `@php … @endphp` casse la compilation : n'utiliser que des blocs.
- `@js()` échappe les `/` : une URL passée à Alpine n'est pas réécrite par un simple remplacement de texte.
- La planche du hamster a un voile d'alpha très faible partout et des lignes de tailles différentes : découpe par composantes connexes (seuil d'alpha 24, halo de 3 px), facteur d'échelle par ligne. Script de découpe gardé hors dépôt (Python, numpy, scipy).
- Écrire une séance de démo dans la base locale a été refusé par les permissions : vérification navigateur faite sur une page statique à la place. Reste à essayer une vraie séance (PIN de Lise) avec des exercices des nouveaux types.

**Prochaine étape** — générateurs d'opérations posées vers `calcul_pose`, générateurs de conjugaison, lots de lecture, puis banques anglais, EMC, histoire-géographie, sciences (fait, voir l'entrée suivante).

---

## 2026-12-05 — Phase 4 : progression

**Fait**
- Table `notion_mastery` (score 0-100, boîte Leitner, prochaine révision, dernière activité) ; `practice_sessions.subject_id` devient facultatif (missions).
- `app/Progression/` : `Palier` (4 paliers, bornes, difficulté, couleurs), `MasteryCalculator` (moyenne pondérée des 20 dernières tentatives), `LeitnerScheduler`, `SuiviProgression` (mise à jour à la fin de chaque séance, score à une date passée, % par matière), `MissionDuJour`, `Activite` (résumé et notions en difficulté pour le parent).
- `PracticeSession::tirerExercices()` : difficulté du palier, partagé entre entraînement libre et mission. `terminer()` ne compte qu'une fois.
- Enfant : palier des notions sur la page matière, carte « Mission du jour » sur l'accueil, écran `/progression` (semaine, « ça progresse », % et carte des notions par matière), bilan avec le palier de chaque notion travaillée (et bilan de mission sans matière).
- Parent : widget `ActiviteEnfants` sur le tableau de bord, page « Suivi » de l'enfant (infolist + maîtrise par notion + historique des réponses en clair, `Attempt::reponseLisible()`).
- Tests : unitaires (score, paliers, Leitner), maîtrise, mission, écrans enfant, espace parent. 197 tests au vert. Base locale migrée, assets recompilés.

**Décisions** — voir §8 du plan (« Décisions phase 4 »).

**Pièges**
- SQLite compare `avg(score) < ?` avec la valeur liée en chaîne : toujours vrai. Seuil écrit dans la requête (constante de classe).
- `once()` dans une méthode statique met en cache par emplacement d'appel, pas par argument : à éviter pour un calcul par enfant.
- Filament renvoie `null` (pas `[]`) comme état d'une colonne liste vide.

**Prochaine étape** — Phase 5 : SortableJS, puis types `classement`, `appariement`, `droite_graduee`…

---

## 2026-12-04 (suite) — Phase 3 : premières banques de français et de maths

**Fait**
- Français : 29 lots (vocabulaire, grammaire, orthographe, conjugaison, écriture), 365 nouveaux brouillons + les 6 exercices de démo de `fr-present`. Les 11 notions de lecture attendent `lecture_comprehension`.
- Maths : 30 lots (numération, fractions, décimaux, problèmes, suites, grandeurs, géométrie en QCM, probabilités, proportionnalité), 301 brouillons. Les notions qui demandent une figure, une horloge ou un tableau attendent les types visuels.
- Rédaction dans la session avec un petit script (hors dépôt) qui met en forme les lots : choix de QCM mélangés de façon stable, nombres à la française, réponses des problèmes calculées en Python, variantes « 7 / 12 » des fractions.
- `exercices:importer` lancé sur la base locale : tout est en brouillon dans la file de relecture de l'admin. 135 tests au vert.

**Décisions**
- Erwan reporte toutes les relectures à la fin du projet : les cases « relue » restent ouvertes, la liste des relectures en attente est en tête de `Plan.md`.

**Pièges**
- Le contrôle des doublons porte sur tous les lots : la même question dans deux notions (« Quel outil sert à tracer un cercle ? ») bloque l'import entier.

**Prochaine étape** — Phase 4 : `notion_mastery`, `MasteryCalculator`, `LeitnerScheduler`, modes libre / mission du jour, écrans de progression enfant et parent.

---

## 2026-12-04 — Phase 3 : générateurs procéduraux de calcul

**Fait**
- `app/Exercises/Generators/` : interface `Generateur` (une notion, `generer(difficulte, Randomizer)`), `ExerciceGenere`, `Nombre` (écriture française), base `GenerateurCalcul` (saisie, QCM à pièges, texte à trous).
- 8 générateurs, 3 difficultés chacun : `FaitsNumeriques` (tables, divisions exactes, fractions usuelles), `CalculMentalNumeration` (× 10/100/1 000, sans retenue, décimal × ou : 10), `AstucesCalculMental` (± 9/19/29…, × 4/5/8, × dizaines, distributivité), `EstimerParentheses` (parenthèses, QCM d'estimation), `AdditionSoustractionPosees`, `MultiplicationPosee`, `DivisionEuclidienne` (quotient + reste en texte à trous), `EgalitesATrous`.
- `RegistreGenerateurs` (singleton) : `tirer()` (tirages distincts, validés par `RegistreTypes`, exception sinon), `generer()` (enregistre `source = generateur`, `statut = valide`, `ref = {notion}-gen-{md5}`, `firstOrCreate`).
- `PracticeSession::demarrer` : notion à générateur → au plus 5 exercices rédigés + compléments générés, mélangés. Page matière : badge « Calculs à volonté », bouton S'entraîner même sans lot.
- Scope `Exercise::rediges()` : admin, export et orphelins de l'import ignorent les exercices générés.
- Commande `exercices:generer {notion} [--nombre=6] [--difficulte=]` pour relire des exemples.
- `VerificateurCalcul` reconnaît maintenant les espaces insécables dans les nombres (« 1 247 + 386 » était ignoré).
- Tests : oracle indépendant qui recalcule chaque réponse à partir de l'énoncé (8 générateurs × 3 difficultés × 40 tirages), séance mixte, admin/lots, `Nombre`. 135 tests au vert.

**Décisions**
- Enregistrer les exercices générés plutôt que les garder en mémoire de séance : rien à changer dans tentatives, bilan et future progression. Croissance de la table bornée par la déduplication par `ref`.
- Opérations posées en `saisie_courte` pour l'instant ; elles passeront à `calcul_pose` en phase 5.

**Pièges**
- La regex `NOMBRE` de `VerificateurCalcul` ne contenait que des espaces ordinaires (les insécables avaient été perdus).
- Le terminal de l'outil n'affiche pas « → » dans les sorties de commande : le caractère est bien dans les chaînes.

**Prochaine étape** — Erwan relit quelques exemples (`php artisan exercices:generer maths-…`) puis essaie une séance de calcul. Ensuite : première banque de français, puis de maths.

---

## 2026-12-03 (aube) — Plus d'IA dans le logiciel ; phase 3 : banques d'exercices

**Fait**
- Décision d'Erwan : aucune IA dans le logiciel (« vibe coder, pas appeler une IA tout le temps »). Retirés : `laravel/ai`, `app/Ai/`, `programme:extraire`, prompts, fixtures, skill Boost `ai-sdk-development`. Règle projet, plan (§1, §2, §3.3, §7 réécrite, §12, §13, §14, §15) et mémoire mis à jour.
- Lots JSON `database/exercices/{matiere}/{notion}.json` : colonnes `ref` / `synchronise_le`, `exercices:importer` (lot invalide refusé en entier, idempotent par `ref`, ne réécrit pas un exercice modifié dans l'admin depuis le dernier export sauf `--forcer`, signale les orphelins), `exercices:exporter`.
- Contrôles : doublons (empreinte), énoncé trop long (avertissement), recalcul des calculs simples (`VerificateurCalcul`, branché dans `RegistreTypes::valider`, donc aussi dans l'admin).
- File de relecture : la table des exercices s'ouvre sur les brouillons ; actions Valider, Rejeter (motif obligatoire), validation groupée ; filtre par notion ; référence affichée.
- Les 24 exercices de démo sont devenus 4 lots (exportés depuis la base locale, statut `valide` conservé) ; `DatabaseSeeder` lance `exercices:importer`.
- Test instable corrigé (`cherche et trie les notions par matière` : la table est groupée par domaine, les noms aléatoires faussaient l'ordre).

**Décisions**
- Les fichiers JSON sont la source versionnée ; l'admin sert à relire. Circuit : rédiger en session → importer → relire dans l'admin → exporter → committer.
- Clé de lot = nom du fichier (slug de notion) ; `ref` = `{notion}-{nn}`, attribuée aussi aux exercices saisis dans l'admin.

**Pièges**
- MySQL réordonne les clés des colonnes JSON : Eloquent voit alors le payload « modifié » (comparaison stricte des tableaux). L'import compare une forme canonique (clés triées) ; l'export remet les clés dans un ordre lisible (`ExporteurExercices::ORDRE_CLES`).
- `bulletList()` de la console retire le point final des messages : en tenir compte dans `expectsOutputToContain`.

**Prochaine étape** — Rédiger la première banque de français puis de maths (10 à 15 exercices par notion, en brouillon), qu'Erwan relit dans l'admin avant export. Générateurs procéduraux de calcul en parallèle.

---

## 2026-12-03 (fin de nuit) — Phase 2 : moteur d'exercices simple

**Fait**
- Tables `exercises`, `practice_sessions`, `attempts` + modèles, factories (états `brouillon`, `vraiFaux`, `saisieCourte`, `texteATrous`).
- Moteur : `ExerciseType`, `GradeResult`, `Normaliseur` (casse, espaces, apostrophes, accents en option, nombres au format français), `RegistreTypes` (singleton, `valider()`), 4 types : QCM, vrai/faux, saisie courte, texte à trous (score partiel).
- Composants Blade `x-exercices.*`, page `pages::seance` (`/seances/{id}` : progression, indice, correction immédiate, explication), page `pages::bilan` (réponses justes, points, rejouer), bouton « S'entraîner » sur la page matière pour les notions qui ont des exercices validés.
- Admin : ressource Exercices (formulaire JSON validé par le registre, filtres, action « Aperçu »). Thème Filament `resources/css/filament/admin/theme.css` créé pour que les classes Tailwind des composants d'exercice soient compilées dans le panel.
- `ExercicesDemoSeeder` (24 exercices saisis à la main, appelé par `DatabaseSeeder`) ; lancé sur la base MySQL locale.
- Tests : 77 au vert (séance complète, score partiel, réponse manquante, séance d'un autre enfant → 404, aperçu et validation admin).

**Décisions**
- Composants d'exercice en Blade, pas en Livewire (§5.1) : un seul composant Livewire par séance, solution jamais envoyée au navigateur avant la correction.
- Indice : −3 points sur 10 (§8.3). Points = base de l'XP de la phase 7.
- Séance d'un autre enfant : 404 plutôt que 403 (ne pas confirmer l'existence).
- Une séance reprise reprend à la première question sans tentative.

**Pièges**
- `Subject` a `slug` comme clé de route : `route('enfant.matiere', $seance->subject)`, pas l'id.
- Les vues personnalisées dans Filament n'ont pas les classes Tailwind de l'app sans thème de panel : `make:filament-theme admin --skip-install` puis `@source` vers `components/exercices`, et `npm run build`.

**Prochaine étape** — Phase 3, repensée sans API payante (§15) : format d'export/import des lots JSON (`exercices:importer`), contrôles automatiques PHP, file de relecture Filament, puis rédaction des premières banques dans la session Claude Code.

---

## 2026-12-03 (nuit) — Phase 1 : PDF officiels et brouillons du référentiel

**Fait**
- 7 PDF officiels téléchargés dans `storage/app/programmes/` (liens directs education.gouv.fr ; les pages HTML du BO sont derrière Cloudflare, les PDF non). Arts : pages 42-55 du programme cycle 3 consolidé d'Eduscol, extraites avec `pdfseparate`/`pdfunite`.
- 7 brouillons `database/programme/*.yaml` rédigés à partir des PDF : 28 domaines, 168 notions (fr 40, maths 45, hg 16, sciences 20, anglais 23, EMC 10, arts 14). Import vérifié dans une base SQLite temporaire (second passage : 203 inchangés).
- Type `schema_a_legender` ajouté à `Notion::TYPES_EXERCICES` (prévu au §6.2, absent de la liste).
- Historique git réécrit pour retirer les lignes `Co-Authored-By` (force-push, accord d'Erwan).

**Décisions**
- **Pas d'API Anthropic payante** (Erwan) : les brouillons sont écrits dans la session Claude Code, `programme:extraire` n'est pas lancée. Impact Phase 3 noté au §15 du plan.
- Histoire-géo : périodes du BO ; ailleurs, progression proposée. Anglais : programme de langues générique traduit en notions concrètes. Arts : programme cycle 3 sans attendus CM1.

**Pièges**
- `pdftotext` sans `-layout` aplatit les tableaux sur deux colonnes (HG, sciences) : relire l'ordre des puces.
- `sqlite3` n'est pas installé : passer par tinker pour inspecter une base.

**Après coup** — Erwan est passé sur MySQL 8 en local (`cm_database`) et a lancé migrations + seed : 7 matières / 168 notions importées sans erreur sur MySQL. `.env.example` mis à jour. Les tests restent en SQLite mémoire (`phpunit.xml`). Attention : `php artisan db:show` liste toutes les bases du serveur MySQL local, pas seulement celle du projet.

**Prochaine étape** — Erwan relit les 7 YAML (en particulier : notion « puberté » en sciences, découpage de l'anglais et des arts), puis `php artisan migrate:fresh --seed` (qui lance l'import). Ensuite Phase 2.

---

## 2026-12-03 (soir) — Phase 1 : code du référentiel

**Fait**
- Tables et modèles `subjects`, `domains`, `notions` (+ factories). Slug de matière et de notion = clé de route.
- `programme:importer` (`App\Support\ImporteurProgramme`) : validation complète du YAML, synchronisation en transaction, bilan créés/modifiés/inchangés, orphelins signalés (`--supprimer` pour effacer), slugs de notion uniques toutes matières confondues.
- `programme:extraire` : agent `App\Ai\Agents\ExtracteurProgramme` (Anthropic, modèle le plus puissant, sortie structurée), prompt dans `resources/prompts/programme-extraire.md`. Commande dans `app/Ai/Commands/`, enregistrée par `AppServiceProvider` seulement si `Laravel\Ai\Contracts\Agent` existe. Écrit un YAML « À RELIRE » puis le passe au validateur de l'import.
- Espace enfant : cartes des matières sur l'accueil, page `/matieres/{slug}` avec onglets, domaines, notions dépliables (objectifs, période).
- Admin `/admin` : groupe « Référentiel » (matières, notions avec filtres matière/période, édition des objectifs en repeater simple). Pas de création : les YAML sont la source.
- Seeder : appelle `programme:importer`.
- 41 tests verts.

**Décisions**
- `symfony/yaml` ajouté en `require` (accord d'Erwan) : l'import doit tourner en prod.
- Dossiers YAML/PDF dans `config/cm.php` (permet aux tests de ne pas toucher `database/programme/`).
- Couleur/icône/ordre des matières fixés dans le code (`ExtraireProgrammeCommand::MATIERES`), pas par l'IA.
- Commits sans aucune trace de l'IA (pas de `Co-Authored-By`), demande d'Erwan.

**Pièges**
- `Repeater::simple()` en test Filament : `Repeater::fake()` puis remplir avec `[['objectif' => '…'], …]` (le state interne garde le nom du champ).
- `interface_exists()` et non `class_exists()` pour détecter le SDK (le trait `Promptable` n'est pas une classe).
- `migrate:fresh` est bloqué par le mode auto : seeder non relancé.

**Prochaine étape** — déposer les PDF du BO dans `storage/app/programmes/`, lancer `programme:extraire` matière par matière (clé `ANTHROPIC_API_KEY` dans `.env`), relire chaque YAML, puis `programme:importer`.

---

## 2026-12-03 (suite) — Phase 0 terminée

**Fait**
- Dépôt git + GitHub privé `waner1er/cm`.
- Comptes parent via le panel Filament `/parent` : connexion, inscription (si `INSCRIPTIONS_OUVERTES=true`), mot de passe oublié, profil. `/admin` réservé aux `is_admin`.
- Profils enfants : modèle `Child` (table `children`), ressource Filament « Mes enfants » limitée au parent connecté (+ `ChildPolicy`), PIN hashé (cast `hashed` sur `pin_hash`).
- Appareil de confiance : listener sur `Login` → cookie chiffré `appareil_confiance` (id du parent, 1 an). `App\Support\AppareilDeConfiance`.
- Espace enfant Livewire : `/` (`pages::profils`, choix du profil + pavé PIN, 5 essais / 60 s par enfant et IP), `/accueil` (`pages::accueil`, middleware `enfant`). Session enfant : `App\Support\SessionEnfant` (clé `enfant_id`).
- `.env.production.example` (MySQL o2switch, SMTP, inscriptions fermées). Locale `fr`.
- Seeder local : `test@example.com` / `password` (admin) + enfant « Camille », PIN `1234`.
- 25 tests Pest verts.

**Décisions**
- **Zéro IA en production** (demande d'Erwan) : `laravel/ai` en `require-dev`, dessin libre corrigé par le parent seul, plus de `GradeDrawingJob` ni de `DrawingGrader`. Règle ajoutée dans `.ai/guidelines/projet.md`.
- Prism PHP remplacé par `laravel/ai` (SDK officiel). Note : Prism v0.103 accepte pourtant Laravel 13, le choix se fait sur le caractère first-party.
- Avatar = couleur (8 choix) + initiale, en attendant le design.

**Pièges**
- Dans les tests Livewire, `$request->session()` n'existe pas : utiliser le helper `session()`.
- `canAccessPanel()` doit caster `is_admin` en booléen : il vaut `null` sur un modèle tout juste créé.
- Dans un test qui fait `use Livewire\Livewire;`, importer `Testable` explicitement (sinon `Livewire\Features\…` est résolu en `Livewire\Livewire\Features\…`).
- Le cookie de confiance se teste avec `Livewire::withCookie()` ou `$this->withCookie()` (chiffrement automatique).
- `CLAUDE.md` et `.claude/` sont exclus par le gitignore global d'Erwan : après un clone, lancer `php artisan boost:update` pour les régénérer (sources versionnées : `boost.json`, `.ai/guidelines/`).

**Prochaine étape** — Phase 1 (référentiel) : migrations `subjects` / `domains` / `notions`, puis `programme:importer`. Les PDF officiels du BO sont à déposer dans `storage/app/programmes/`.

---

## 2026-12-03 — Découpage du plan et socle Laravel

**Fait**
- `Plan.md` : ajout du tableau « Avancement » + §13 réécrite en cases à cocher (123 tâches).
- Laravel 13.45 installé (SQLite, queue `database`, Pest 5.3, Pint, Vite + Tailwind 4).
- Livewire 4.4 + Filament 5.12 ; panels `/admin` (défaut) et `/parent` (avec `->login()` ajouté).
- Laravel Boost 2.11 : guidelines + MCP + skills `laravel-best-practices`, `livewire-development`, `filament-development`, `tailwindcss-development`, `testing-best-practices`, `infer-conventions`.
- Mémoire du projet : règle Boost `.ai/guidelines/projet.md` + ce journal.

**Décisions**
- Pas de starter kit Laravel : l'auth parent passe par le panel Filament `/parent`.
- Pest 5 au lieu de Pest 4 (version fournie par l'installeur).
- Skill `deploying-to-cloud` retiré (déploiement o2switch).

**Pièges**
- `laravel new` refuse un dossier non vide (et `--force` le supprime) : installé dans un dossier temporaire puis déplacé.
- `boost:install -n` n'enregistre pas `agents` dans `boost.json` → `boost:update` refuse de tourner. Ajouté `"agents": ["claude_code"]`.
- Les skills de paquets tiers (Filament) ne s'installent qu'avec `"packages": ["filament/filament"]` dans `boost.json`.
- `make:filament-panel` ne met pas de page de connexion : ajouter `->login()`.
- Le paragraphe « deployments » (Laravel Cloud) de `CLAUDE.md` vient du socle Boost, on l'ignore.

**Prochaine étape** — Phase 0 :
- config MySQL de prod ;
- dépôt git ;
- comptes : modèle `children`, profils, connexion enfant par PIN.
