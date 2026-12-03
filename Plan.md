# Plan — Site d'entraînement CM1

> Site d'entraînement personnel pour une élève de CM1 (10 ans), aligné sur les programmes officiels en vigueur en 2026-2027.
> Un onglet par matière, des exercices par notion, une progression visible, un univers ludique adapté à son âge.
> Design volontairement minimal (Tailwind de base) : l'habillage viendra plus tard.

---

## Avancement

| Phase | Statut |
|---|---|
| 0 — Socle | ✅ terminée |
| 1 — Référentiel | ✅ terminée |
| 2 — Moteur d'exercices simple | ✅ terminée |
| 3 — Génération IA | ⬜ |
| 4 — Progression | ⬜ |
| 5 — Types interactifs | ⬜ |
| 6 — Dessin | ⬜ |
| 7 — Ludification | ⬜ |
| 8 — Mise en ligne | ⬜ |

Détail des tâches à cocher : voir [§13 Feuille de route](#13-feuille-de-route).

---

## 1. Décisions déjà prises

| Sujet | Décision |
|---|---|
| Base | Nouveau projet Laravel (on reprend seulement les idées utiles de Chiffronautes, notamment les générateurs de maths) |
| Contenu | **Tout est généré par IA** à partir des programmes officiels CM1 2026-2027 |
| Moment de génération | **En amont**, via des commandes Artisan. Les exercices sont stockés en base et relus avant publication. **Le site en production ne consomme aucune IA** : l'IA ne sert qu'en développement, pour produire le contenu |
| Dessin | **Outils guidés** corrigés automatiquement (géométrie, cartes, frises) **+ dessin libre** sur canvas |
| Correction du dessin libre | **Le parent corrige** depuis son espace, à l'aide de la grille de critères (pas d'IA) |
| Comptes | **Parent + profils enfants** (un second enfant pourra être ajouté) |
| Univers / personnages | **Choisi par l'enfant** : système de thèmes interchangeables |
| Matières V1 | Toutes : français, maths, histoire-géo, sciences et technologie, anglais, EMC, arts |
| Design | Tailwind v4 brut pour l'instant |

---

## 2. Stack technique

- **PHP 8.4**, **Laravel 13**
- **Livewire v4** (composants single-file `.wire.php`) pour tout l'espace enfant
- **Alpine.js** (inclus avec Livewire) pour les interactions côté client (glisser-déposer, canvas)
- **Filament v5** pour l'espace parent et l'administration du contenu
- **Tailwind CSS v4** sans thème custom
- **Pest 5** pour les tests, **Pint** pour le formatage, **Laravel Boost** en dev
- **Base de données** : MySQL/MariaDB (compatible o2switch), MySQL 8 aussi en local depuis le 03/12/2026 (base `cm_database`) ; les tests restent en SQLite mémoire
- **Queue** : driver `database` (compatible hébergement mutualisé, lancé via cron `schedule:run` + `queue:work --stop-when-empty`)
- **IA (développement uniquement)** : SDK officiel [laravel/ai](https://github.com/laravel/ai) (MIT, Laravel 12/13), installé en `require-dev`, avec l'API Anthropic (clé déjà disponible). Sorties structurées JSON, plusieurs fournisseurs derrière la même API, fakes pour les tests. Prism PHP a été écarté au profit du SDK first-party. **Rien en production** : `composer install --no-dev` ne l'installe pas.
- **Librairies JS ciblées** :
  - **JSXGraph** : géométrie interactive (points, segments, cercles, angles) sur grille
  - **perfect-freehand** (ou canvas natif) : dessin libre au doigt/stylet/souris
  - **SortableJS** : glisser-déposer pour classements et appariements
  - **Web Speech API** du navigateur : lecture audio (anglais, dictées) sans coût

---

## 3. Le référentiel du programme (fondation de tout le reste)

Tout le contenu découle d'un référentiel structuré, versionné dans le dépôt.

### 3.1 Textes sources (CM1, année 2026-2027)

| Matière | Texte en vigueur |
|---|---|
| Français | BO n° 16 du 17 avril 2025 (en vigueur au CM1 depuis 2025) |
| Mathématiques | BO n° 16 du 17 avril 2025 (en vigueur au CM1 depuis 2025) |
| EMC | BO n° 24 du 13 juin 2024 (en vigueur au CM1 depuis 2024) |
| Langues vivantes | BO n° 12 du 19 mars 2026 — **nouveau** |
| Histoire-géographie | BO n° 22 du 28 mai 2026 — **nouveau** |
| EPS | BO n° 22 du 28 mai 2026 — *hors périmètre (pas d'exercices écran)* |
| Sciences et technologie | BO n° 24 du 11 juin 2026 — **nouveau** |
| Arts plastiques, éducation musicale | Programme cycle 3 de 2020 (BO n° 31 du 30 juillet 2020), confirmé par Eduscol pour 2026-2027 ; un projet de juillet 2025 n'est pas encore publié |
| EVAR | *Hors périmètre volontairement* : sujet à aborder en classe et en famille, pas en exercices |

### 3.2 Structure

```
Matière → Domaine → Notion → Objectifs d'apprentissage
```

Exemple : *Mathématiques → Nombres et calcul → Fractions simples → « Comparer deux fractions de même dénominateur »*.

Le référentiel vit dans des fichiers YAML relus à la main :

```
database/programme/
├── francais.yaml
├── mathematiques.yaml
├── histoire-geographie.yaml
├── sciences-technologie.yaml
├── anglais.yaml
├── emc.yaml
└── arts.yaml
```

Chaque notion contient : `slug`, `titre`, `domaine`, `objectifs[]`, `periode_conseillee` (P1 à P5), `types_exercices_adaptes[]`, `reference_bo`.

Format d'un fichier (validé par `App\Support\ImporteurProgramme`) :

```yaml
matiere: { slug: mathematiques, nom: Mathématiques, couleur: bleu, icone: 📐, ordre: 2, reference_bo: "BO n° 16 du 17 avril 2025" }
domaines:
  - slug: nombres-et-calcul          # unique dans la matière
    nom: Nombres et calcul
    notions:
      - slug: maths-fractions-simples # unique sur tout le référentiel, préfixé par la matière
        titre: Fractions simples
        objectifs: [Comparer deux fractions de même dénominateur]
        periode_conseillee: P2
        types_exercices_adaptes: [qcm, droite_graduee]
        reference_bo: "Nombres, § fractions"  # facultatif, sinon celui de la matière
```

- L'ordre des domaines et des notions est celui du fichier.
- Préfixes de slug : `fr-`, `maths-`, `hg-`, `sciences-`, `en-`, `emc-`, `arts-`. Couleur, icône et ordre des matières sont fixés dans `ExtraireProgrammeCommand::MATIERES`.
- Dossiers configurables dans `config/cm.php` (`cm.programme.yaml`, `cm.programme.pdf`).
- `symfony/yaml` est une dépendance de production : `programme:importer` tourne aussi sur o2switch.

### 3.3 Construction

1. Télécharger les PDF officiels dans `storage/app/programmes/` (manuel).
2. `php artisan programme:extraire {matiere}` : l'IA lit le PDF et propose le YAML de la matière pour le **CM1 uniquement**.
3. **Relecture humaine** du YAML (c'est la seule étape vraiment manuelle et elle est critique).
4. `php artisan programme:importer [matiere…] [--supprimer]` : synchronise le YAML avec la base (idempotent, par `slug`). Les domaines et notions retirés du YAML sont seulement signalés ; `--supprimer` les efface (avec leurs exercices, par cascade). Un YAML invalide annule tout l'import.
5. `programme:extraire` refuse d'écraser un YAML existant (déjà relu) sans `--force`.

**Décision du 03/12/2026 : pas de consommation d'API Anthropic.** Les brouillons YAML ont été rédigés directement dans une session Claude Code (lecture des PDF avec `pdftotext`), puis validés par `programme:importer`. `programme:extraire` reste dans le code (dev uniquement) mais n'est pas utilisée. La même question se pose pour la Phase 3 (voir §15). Les ajustements faits dans l'admin Filament sont écrasés au prochain import : les reporter dans le YAML.

---

## 4. Modèle de données

```
users                  parents (email, mot de passe)
children               id, user_id, prenom, avatar, theme_slug, pin_hash, niveau (CM1)
subjects               id, slug, nom, couleur, icone, ordre
domains                id, subject_id, slug, nom, ordre
notions                id, domain_id, slug, titre, objectifs (json), periode, ordre
exercises              id, notion_id, type, difficulte (1-3), payload (json),
                       solution (json), explication, indice, statut (brouillon|valide|rejete),
                       motif_rejet, source (ia|manuel|generateur), modele_ia, genere_le
practice_sessions      id, child_id, subject_id, notion_id?, mode (libre|mission),
                       exercices (json : ids dans l'ordre), debut, fin, score
attempts               id, practice_session_id, exercise_id, reponse (json), correct (bool|null),
                       score (0-1), duree_ms, indice_utilise — unique (séance, exercice)
drawings               id, attempt_id, chemin_png, statut (en_attente|corrige|valide),
                       note_parent, commentaire_parent
notion_mastery         child_id, notion_id, score (0-100), boite_leitner (1-5),
                       prochaine_revision, derniere_activite
rewards                child_id, type (badge|zone|tenue), slug, obtenu_le
daily_streaks          child_id, date, exercices_faits
```

Les séances s'appellent `practice_sessions` (modèle `PracticeSession`) : la table `sessions` est celle des sessions HTTP de Laravel.

Les `payload` et `solution` sont validés par un schéma propre à chaque type d'exercice (classe PHP dédiée, voir §5).

---

## 5. Moteur d'exercices

### 5.1 Principe

Un **type d'exercice** = une classe PHP (`app/Exercises/Types/`) + un composant Blade anonyme (`resources/views/components/exercices/{type}.blade.php`).

Décision phase 2 : les composants d'exercice sont des composants **Blade**, pas Livewire. La page de séance (`pages::seance`) est le seul composant Livewire ; elle lie la réponse via `wire:model="reponse.…"` (prop `modele`) et garde la solution côté serveur jusqu'à la correction. Le même composant sert à l'aperçu admin (sans `modele`, avec la solution affichée). Les types de la phase 5 qui ont besoin de JS (glisser-déposer, JSXGraph) utiliseront Alpine dans leur composant Blade.

Le registre `App\Exercises\RegistreTypes` (singleton) liste les types, fournit les libellés et `valider($type, $payload, $solution)` (règles Laravel + `coherence()` qui croise contenu et solution). En plus de l'interface ci-dessous, chaque type a `libelle()`, `coherence()` et `estRepondu()`.

```php
interface ExerciseType
{
    public static function slug(): string;
    public function rules(): array;                       // validation du payload généré
    public function grade(array $payload, array $solution, array $answer): GradeResult;
    public function component(): string;                  // composant Livewire d'affichage
}
```

`GradeResult` contient : `correct`, `score` (partiel possible), `feedback`, `needsReview` (true pour le dessin libre).

### 5.2 Types prévus

| Type | Usage typique | Correction |
|---|---|---|
| `qcm` | Toutes matières | Auto |
| `vrai_faux` | Sciences, EMC, histoire | Auto |
| `saisie_courte` | Calcul, orthographe, vocabulaire | Auto (normalisation : casse, espaces, accents selon règle) |
| `texte_a_trous` | Grammaire, conjugaison, anglais | Auto |
| `classement` | Natures de mots, ordre chronologique, tri d'aliments | Auto (glisser-déposer) |
| `appariement` | Mot ↔ définition, anglais ↔ image, instrument ↔ famille | Auto |
| `droite_graduee` | Fractions, décimaux, frise chronologique | Auto avec tolérance |
| `calcul_pose` | Additions, soustractions, multiplications posées | Auto, case par case |
| `conjugaison_tableau` | Conjugaison à plusieurs personnes | Auto, case par case |
| `carte_zones` | Géographie (cliquer ou placer sur une carte SVG) | Auto |
| `geometrie_guidee` | Tracer, construire, mesurer | Auto (contraintes géométriques) |
| `schema_a_legender` | Sciences, histoire (schéma SVG fixe, étiquettes à placer) | Auto |
| `dessin_libre` | Schémas en sciences, arts plastiques, croquis | Parent (grille de critères) |
| `ecoute` | Anglais, dictée de mots, musique | Auto (réponse liée) |
| `lecture_comprehension` | Texte court + questions | Auto (sous-questions QCM/saisie) |

Les maths de calcul gardent aussi des **générateurs procéduraux** (comme Chiffronautes) en complément de la banque IA : volume infini et réponses calculées, donc toujours justes.

---

## 6. Le dessin : solution retenue

### 6.1 Géométrie guidée (correction automatique)

- Composant `geometrie_guidee` basé sur **JSXGraph**, sur grille (quadrillage ou papier pointé).
- Barre d'outils limitée à ce qu'utilise un élève de CM1 : **point, segment, droite, cercle (compas), règle graduée, équerre (angle droit), gomme, annuler**.
- La consigne définit des **contraintes attendues** plutôt qu'un dessin exact :
  ```json
  {
    "consigne": "Trace un carré ABCD de 4 carreaux de côté.",
    "contraintes": [
      {"type": "polygone", "sommets": 4},
      {"type": "cotes_egaux", "tolerance": 0.2},
      {"type": "angles_droits", "tolerance_deg": 5},
      {"type": "longueur_cote", "valeur": 4, "tolerance": 0.2}
    ]
  }
  ```
- La correction compare les objets tracés aux contraintes, côté PHP, avec des tolérances. Le retour est précis : « Ton angle en C n'est pas droit ».
- Notions couvertes : perpendiculaires et parallèles, carré, rectangle, triangle, cercle, symétrie axiale sur quadrillage, reproduction de figure, programme de construction.

### 6.2 Autres outils guidés (correction automatique)

- **Carte à zones** : fonds de carte SVG libres de droits (France, régions, continents, océans). L'enfant clique ou dépose des étiquettes.
- **Frise chronologique** : variante de `droite_graduee` avec périodes et événements à placer.
- **Schéma à légender** : image SVG fixe (circuit électrique, plante, squelette) avec étiquettes à glisser au bon endroit. Couvre la majorité des « schémas » de sciences sans dessin libre.

### 6.3 Dessin libre (correction par le parent)

- Composant canvas (perfect-freehand), utilisable à la souris, au doigt ou au stylet sur tablette. Outils : crayon (3 épaisseurs), 8 couleurs, gomme, annuler, tout effacer.
- Export PNG, stocké dans `storage/app/drawings/{child}/`.
- Chaque exercice de dessin libre est généré **avec sa grille de critères** (ex. « la plante a des racines, une tige, des feuilles, et les légendes sont présentes »).
- Pas de correction automatique : aucune IA ne regarde le dessin.
- L'enfant voit tout de suite « Dessin envoyé ! », puis le retour une fois validé.
- Le parent coche les critères de la grille, met une note et un commentaire dans Filament. Le résultat ne compte dans la progression **qu'après validation**.

---

## 7. Génération des exercices par IA

### 7.1 Pipeline

```
programme YAML ──► exercices:generer ──► validation schéma ──► contrôles auto ──► relecture IA ──► file "brouillon" ──► validation parent ──► publié
```

1. **`php artisan exercices:generer {matiere} {--notion=} {--type=} {--nombre=20} {--difficulte=1,2,3}`**
   - Prompt construit depuis la notion (titre, objectifs, période) + le schéma JSON du type + des exemples.
   - Sortie structurée JSON (une notion, un type, un lot).
   - Utiliser l'**API Batch** d'Anthropic pour les gros volumes (moins cher, asynchrone).
2. **Validation de schéma** : tout exercice mal formé est rejeté et régénéré.
3. **Contrôles automatiques** :
   - Maths : la solution est **recalculée en PHP** quand c'est possible. Rejet si désaccord.
   - Doublons : empreinte du payload normalisé.
   - Vocabulaire adapté : longueur des consignes, pas de mots hors niveau (liste simple).
4. **Relecture IA** (second appel, modèle plus puissant) : exactitude factuelle (histoire, sciences), conformité au programme CM1, ambiguïtés de consigne. Produit un indice de confiance.
5. **File de relecture** dans Filament : tri par confiance, validation en un clic, édition possible, rejet avec motif.
6. Option `--auto-valider-au-dessus=0.9` pour les types fiables (calcul, conjugaison) afin de ne pas tout relire à la main.

### 7.2 Volume cible V1

Environ **30 exercices validés par notion et par difficulté**, de quoi tourner plusieurs semaines sans répétition visible, puis compléter au fil du temps avec la même commande.

### 7.3 Déploiement du contenu

La génération se fait **en local**. Pour la prod : `exercices:exporter` (JSON) puis `exercices:importer` sur le serveur. Aucune clé API ni dépendance IA en prod.

Le code qui dépend de `laravel/ai` (`app/Ai/`, commandes `programme:extraire` et `exercices:generer`) ne doit jamais être chargé hors local : ces commandes ne sont enregistrées que si le SDK est installé.

### 7.4 Points de vigilance

- Les erreurs factuelles de l'IA en histoire et en sciences : c'est la raison d'être de la double relecture.
- Le coût : suivi par commande (tokens consommés affichés en fin de commande, journal en base).
- Les prompts sont versionnés dans `resources/prompts/` pour être ajustés sans toucher au code.

---

## 8. Progression et pédagogie

### 8.1 Maîtrise par notion

Score de 0 à 100 par notion, affiché en 4 paliers : **Découverte → En cours → Acquis → Maîtrisé**.

- Calculé sur les dernières tentatives (moyenne glissante pondérée, les récentes comptent plus).
- La difficulté proposée s'adapte au palier (difficulté 1 en découverte, 3 pour viser la maîtrise).

### 8.2 Révisions espacées

Système **Leitner** simple (5 boîtes) par notion : une notion maîtrisée revient en révision à J+3, J+7, J+15, J+30. Une erreur la fait redescendre d'une boîte.

### 8.3 Séance type

- 10 exercices, environ 10 minutes. Court volontairement.
- Retour immédiat après chaque réponse, avec **explication** générée avec l'exercice.
- **Indice** disponible (coûte un peu de points, jamais bloquant). Barème phase 2 : 10 points × score de l'exercice, moins 3 si l'indice a été affiché, jamais négatif (`Attempt::points()`). Les points serviront de base à l'XP (phase 7).
- Mode « Entraînement libre » (je choisis ma notion) et mode « Mission du jour » (mélange révisions + notion en cours, proposé par le système).

### 8.4 Ce que l'enfant voit de son évolution

- Par matière : une carte des notions avec leur palier (couleur), pourcentage global de la matière.
- Historique simple : séances de la semaine, notions qui ont progressé.
- Pas de note sur 20, pas de comparaison, pas de compteur qui punit.

---

## 9. Ludification et univers

### 9.1 Système de thèmes

L'univers est **choisi par l'enfant** au premier lancement, et modifiable ensuite. Un thème est un fichier de configuration :

```
config/themes/
├── explorateurs.php
├── enqueteurs.php
├── station-spatiale.php
└── ...
```

Chaque thème définit :
- le **nom de l'univers** et sa phrase d'accroche ;
- **un personnage par matière** (nom, rôle, couleur, avatar, répliques) ;
- le **vocabulaire** : une séance = « expédition » / « enquête » / « mission » ; une notion = « île » / « affaire » / « module » ;
- les **récompenses** à débloquer (zones de carte, badges, éléments d'avatar).

Les répliques des personnages (encouragements, réactions aux erreurs, félicitations) sont aussi générées par IA, par thème, puis relues.

### 9.2 Ton : pas bébé

- Personnages pré-ados ou ados, avec de l'humour et un peu de second degré.
- Pas d'animaux mignons qui applaudissent, pas d'avalanche de confettis.
- Les erreurs sont traitées comme un indice dans l'histoire (« Raté, mais on a appris quelque chose sur ce code »), jamais comme un échec.

### 9.3 Mécaniques

- **XP** par exercice réussi, niveaux d'explorateur/enquêteur/astronaute.
- **Badges** liés aux notions maîtrisées et à la régularité.
- **Carte de l'univers** : chaque matière est une région, chaque notion maîtrisée débloque une zone.
- **Série de jours** : récompense la régularité, mais un jour manqué ne remet pas tout à zéro (on garde le meilleur score).
- **Avatar personnalisable** avec des éléments débloqués.

En attendant le design : avatars en placeholder (initiales + couleur du personnage), carte en grille de cases.

---

## 10. Les espaces

### 10.1 Espace enfant (Livewire, `/`)

| Écran | Contenu |
|---|---|
| Connexion | Choix du profil (avatar + prénom), puis **code PIN à 4 chiffres** sur un pavé numérique. Pas d'email pour l'enfant |
| Accueil | Personnage d'accueil, mission du jour, série, XP, accès aux matières |
| **Onglets matières** | Un onglet par matière, avec le personnage associé |
| Matière | Domaines et notions, palier de chaque notion, bouton « S'entraîner » |
| Séance | Exercices un par un, barre de progression, indice, retour immédiat |
| Fin de séance | Bilan, XP gagnée, notions qui ont progressé, récompense éventuelle |
| Ma progression | Carte de l'univers, paliers par matière, badges |
| Mes dessins | Dessins envoyés et leurs retours |

### 10.2 Espace parent (Filament, panel `/parent`)

- Tableau de bord : temps passé, séances, matières travaillées, notions en difficulté.
- Fiche par enfant : maîtrise par matière et par notion, historique des tentatives.
- **Dessins à corriger** : image, grille de critères à cocher, note et commentaire.
- Réglages par enfant : matières actives, durée de séance, PIN, thème.

### 10.3 Administration du contenu (Filament, panel `/admin`)

- Référentiel : matières, domaines, notions (lecture + ajustements).
- **File de relecture des exercices** générés, avec filtres (matière, type, confiance).
- Prévisualisation d'un exercice tel que l'enfant le verra.
- Journal des générations (date, modèle, nombre, coût en tokens).

Les deux panels peuvent être réunis si un seul adulte gère tout.

---

## 11. Sécurité et données

- Données de l'enfant minimales : prénom, avatar, progression. Pas d'email, pas de nom de famille.
- PIN hashé, limitation des tentatives (throttle), session enfant liée à l'appareil du parent connecté au moins une fois (cookie « appareil de confiance »).
- Les dessins sont stockés hors du dossier public et servis via une route authentifiée.
- Aucune donnée de l'enfant (dessins compris) n'est envoyée à un service d'IA.

---

## 12. Arborescence prévue

```
app/
├── Console/Commands/
│   ├── Programme/ExtraireCommand.php
│   ├── Programme/ImporterCommand.php
│   ├── Exercices/GenererCommand.php
│   ├── Exercices/ExporterCommand.php
│   └── Exercices/ImporterCommand.php
├── Exercises/
│   ├── Contracts/ExerciseType.php
│   ├── GradeResult.php
│   ├── Types/            (une classe par type)
│   └── Generators/       (générateurs procéduraux maths/conjugaison)
├── Ai/                   (développement uniquement, dépend de laravel/ai)
│   ├── ExerciseGenerator.php
│   └── ExerciseReviewer.php
├── Progress/
│   ├── MasteryCalculator.php
│   ├── LeitnerScheduler.php
│   └── RewardEngine.php
├── Themes/ThemeManager.php
├── Filament/Parent/...
├── Filament/Admin/...
└── Models/...
config/themes/
database/programme/*.yaml
resources/prompts/
resources/views/components/   (composants Livewire .wire.php)
├── child/
├── session/
└── exercises/                 (un composant par type)
resources/js/
├── geometry.js                (JSXGraph)
├── drawing-canvas.js          (dessin libre)
└── sortable.js
resources/svg/maps/            (fonds de carte)
resources/svg/schemas/         (schémas à légender)
```

---

## 13. Feuille de route

> Cocher `[x]` au fur et à mesure. Une case = une tâche vérifiable.

### Phase 0 — Socle (1 à 2 jours)

**Installation**
- [x] Projet Laravel 13 (PHP 8.4) — v13.45
- [x] Livewire v4 — v4.4
- [x] Filament v5 — v5.12
- [x] Tailwind CSS v4 (via Vite)
- [x] Pest + Pint — Pest 5.3 (version livrée par l'installeur), Pint 1.32
- [x] Laravel Boost (MCP + guidelines + skills)
- [x] laravel/ai (client IA, en `require-dev` : rien en prod)
- [x] Base SQLite en local — remplacée par MySQL 8 en local (`cm_database`) le 03/12/2026
- [x] Config MySQL prête pour la prod (`.env.production.example`)
- [x] Queue driver `database`
- [x] Dépôt git initialisé (GitHub privé `waner1er/cm`)

**Comptes**
- [x] Auth parent (inscription, connexion, mot de passe oublié) — panel `/parent`, inscription fermable via `INSCRIPTIONS_OUVERTES`
- [x] Modèle et migration `children` (prénom, avatar, thème, PIN hashé, niveau)
- [x] Création / édition des profils enfants par le parent
- [x] Écran de choix du profil enfant
- [x] Connexion enfant par PIN (pavé numérique, throttle 5 essais / 60 s)
- [x] Cookie « appareil de confiance »

**Panels**
- [x] Panel Filament `/parent` (vide, avec page de connexion)
- [x] Panel Filament `/admin` (vide)
- [x] Tests Pest : connexion parent, connexion PIN, throttle (25 tests)

### Phase 1 — Référentiel (2 à 3 jours)

- [x] Migrations et modèles `subjects`, `domains`, `notions`
- [x] PDF officiels déposés dans `storage/app/programmes/` (`{matiere}.pdf` ou `{matiere}-*.pdf`, non versionnés) :
  - `francais.pdf`, `mathematiques.pdf` : annexes du BO n° 16 du 17 avril 2025
  - `emc.pdf` : annexe du BO n° 24 du 13 juin 2024 (CP → terminale, le CM1 est à extraire)
  - `anglais.pdf` : annexe 2 du BO n° 12 du 19 mars 2026 (langues vivantes, cours moyen)
  - `histoire-geographie.pdf` : annexe 4 du BO n° 22 du 28 mai 2026
  - `sciences-technologie.pdf` : annexe 2 du BO n° 24 du 11 juin 2026
  - `arts.pdf` : pages 42 à 55 (arts plastiques, éducation musicale, histoire des arts) du programme cycle 3 consolidé d'Eduscol (BO n° 31 du 30 juillet 2020 + BO n° 25 du 22 juin 2023), toujours en vigueur au CM1 en 2026-2027
- [x] Commande `programme:extraire {matiere}` (PDF → YAML via IA) — testée avec fake, pas encore lancée sur un vrai PDF
- [x] Commande `programme:importer` (YAML → base, idempotente par `slug`)
- [x] Brouillons YAML rédigés à partir des PDF, dans la session Claude Code (sans API), validés par l'import : 7 matières, 28 domaines, 168 notions
- [x] YAML relus et validés par Erwan le 03/12/2026 :
  - [x] Français (40 notions)
  - [x] Mathématiques (45 notions)
  - [x] Histoire-géographie (16 notions)
  - [x] Sciences et technologie (20 notions) — notion « puberté » conservée
  - [x] Anglais (23 notions) — programme générique des langues traduit en notions d'anglais
  - [x] EMC (10 notions)
  - [x] Arts (14 notions) — programme cycle 3 sans attendus CM1, notions déduites
- [x] Espace enfant : onglets matières → domaines → notions (navigation sans exercices) — `/matieres/{slug}`
- [x] Admin Filament : lecture + ajustement du référentiel — matières et notions (domaines en lecture via les notions)
- [x] Tests : import idempotent, navigation (16 tests, 41 au total)

### Phase 2 — Moteur d'exercices simple (3 à 4 jours)

- [x] Migrations et modèles `exercises`, `sessions`, `attempts` — table `practice_sessions` (voir §4)
- [x] Interface `ExerciseType` + `GradeResult` + registre des types
- [x] Type `qcm` (classe + composant + tests)
- [x] Type `vrai_faux` (classe + composant + tests)
- [x] Type `saisie_courte` avec normalisation (classe + composant + tests)
- [x] Type `texte_a_trous` (classe + composant + tests)
- [x] Séance de 10 exercices (barre de progression, retour immédiat, explication)
- [x] Indice (coût en points, non bloquant)
- [x] Enregistrement des tentatives (réponse, score, durée, indice)
- [x] Écran de fin de séance (bilan)
- [x] Exercices saisis à la main pour tester (seeder) — `ExercicesDemoSeeder` : 24 exercices sur 4 notions (tables, présent, dissolution, château fort)
- [x] Prévisualisation d'un exercice dans l'admin — action « Aperçu » de la ressource Exercices (thème Filament admin compilé par Vite)
- [x] Test Livewire : déroulé d'une séance complète (77 tests au total)

### Phase 3 — Génération IA (3 à 4 jours)

- [ ] Agents laravel/ai à sortie structurée (Anthropic), code isolé dans `app/Ai/`
- [ ] Fakes laravel/ai + fixtures JSON pour les tests
- [ ] Prompts versionnés dans `resources/prompts/`
- [ ] Commande `exercices:generer` (sortie structurée JSON)
- [ ] Support de l'API Batch pour les gros volumes
- [ ] Validation de schéma + régénération des exercices mal formés
- [ ] Contrôles auto : recalcul maths en PHP
- [ ] Contrôles auto : doublons (empreinte)
- [ ] Contrôles auto : vocabulaire / longueur des consignes
- [ ] Relecture IA (second modèle, indice de confiance)
- [ ] Option `--auto-valider-au-dessus=`
- [ ] Journal des générations (modèle, nombre, tokens, coût)
- [ ] File de relecture Filament (tri par confiance, valider / éditer / rejeter avec motif)
- [ ] Commandes `exercices:exporter` et `exercices:importer`
- [ ] Générateurs procéduraux maths (calcul)
- [ ] Première banque validée : français
- [ ] Première banque validée : maths
- [ ] Test de contenu : tous les exercices validés respectent leur schéma

### Phase 4 — Progression (2 à 3 jours)

- [ ] Migration `notion_mastery`
- [ ] `MasteryCalculator` (moyenne glissante pondérée, 4 paliers) + tests
- [ ] Difficulté adaptée au palier
- [ ] `LeitnerScheduler` (5 boîtes, J+3/7/15/30) + tests
- [ ] Mode « Entraînement libre »
- [ ] Mode « Mission du jour » (révisions + notion en cours)
- [ ] Écran « Ma progression » (carte des notions, % par matière, historique de la semaine)
- [ ] Tableau de bord parent (temps, séances, matières, notions en difficulté)
- [ ] Fiche enfant parent (maîtrise par notion, historique des tentatives)

### Phase 5 — Types interactifs (4 à 5 jours)

- [ ] SortableJS intégré
- [ ] Type `classement`
- [ ] Type `appariement`
- [ ] Type `droite_graduee` (avec tolérance)
- [ ] Type `calcul_pose` (case par case)
- [ ] Type `conjugaison_tableau`
- [ ] Type `ecoute` (Web Speech API)
- [ ] Type `lecture_comprehension` (sous-questions)
- [ ] Générateurs procéduraux conjugaison
- [ ] Banque validée : anglais
- [ ] Banque validée : EMC
- [ ] Banque validée : histoire-géographie
- [ ] Banque validée : sciences et technologie

### Phase 6 — Dessin (4 à 6 jours)

- [ ] JSXGraph intégré (grille, outils point/segment/droite/cercle/règle/équerre/gomme/annuler)
- [ ] Type `geometrie_guidee` + correction par contraintes en PHP + tests
- [ ] Fonds de carte SVG (France, régions, continents, océans)
- [ ] Type `carte_zones`
- [ ] Frise chronologique (variante `droite_graduee`)
- [ ] Schémas SVG à légender (circuit, plante, squelette…)
- [ ] Canvas de dessin libre (perfect-freehand, couleurs, épaisseurs, gomme, annuler)
- [ ] Migration `drawings` + stockage privé + route authentifiée
- [ ] Type `dessin_libre` avec grille de critères
- [ ] Écran parent « Dessins à corriger » (grille, note, commentaire)
- [ ] Écran enfant « Mes dessins »
- [ ] Banque validée : géométrie
- [ ] Banque validée : arts plastiques
- [ ] Test Livewire : envoi d'un dessin

### Phase 7 — Ludification (3 à 4 jours)

- [ ] `ThemeManager` + format `config/themes/*.php`
- [ ] 3 ou 4 thèmes de départ
- [ ] Choix de l'univers par l'enfant (premier lancement + changement)
- [ ] Vocabulaire du thème appliqué partout (séance, notion…)
- [ ] Personnage par matière dans les onglets
- [ ] Génération + relecture des répliques des personnages
- [ ] XP et niveaux
- [ ] Badges (`rewards`)
- [ ] Carte de l'univers (zones débloquées)
- [ ] Série de jours (`daily_streaks`, sans remise à zéro brutale)
- [ ] Avatar personnalisable (placeholder initiales + couleur)
- [ ] Réglages enfant côté parent (matières actives, durée, PIN, thème)

### Phase 8 — Mise en ligne (1 à 2 jours)

- [ ] Déploiement o2switch avec `composer install --no-dev` (vérifier qu'aucune classe IA n'est chargée)
- [ ] Cron `schedule:run` + `queue:work --stop-when-empty`
- [ ] Sauvegardes base + dessins
- [ ] Import du contenu en prod
- [ ] Test complet sur tablette

### Plus tard
- [ ] Design et illustrations des personnages
- [ ] Voix des personnages (synthèse vocale)
- [ ] Passage au CM2 (le référentiel est prévu par niveau)

---

## 14. Tests

- **Unitaires** : chaque `ExerciseType::grade()` (cas justes, faux, partiels, normalisation), calcul de maîtrise, Leitner, contraintes géométriques.
- **Validation de contenu** : un test qui vérifie que **tous** les exercices validés en base respectent le schéma de leur type et que les solutions maths recalculées concordent.
- **Livewire** : déroulé d'une séance complète, connexion PIN, envoi d'un dessin.
- **IA** : fakes laravel/ai en test (fixtures JSON), aucun appel réel dans la CI.

---

## 15. Questions encore ouvertes

- **Phase 3 sans API payante** : Erwan ne veut pas de coût API Anthropic. La génération des exercices (`exercices:generer`, API Batch, relecture par un second modèle) est à repenser : rédaction des lots JSON dans des sessions Claude Code, puis `exercices:importer` + contrôles automatiques PHP.

- **Appareil principal** de ta fille : ordinateur, tablette ou les deux ? Ça change la priorité sur le tactile pour le dessin et le glisser-déposer.
- **Hébergement** : o2switch comme tes autres projets, ou uniquement en local à la maison ?
- **Lecture audio** : la voix du navigateur suffit-elle pour l'anglais, ou faut-il prévoir de vraies voix plus tard ?
- **Temps d'écran** : veux-tu une limite par jour réglable depuis l'espace parent ?
- **Arts et musique** : jusqu'où aller (reconnaissance d'instruments à l'écoute, rythmes, histoire des arts) ?
- **Thèmes proposés au choix** : on en prépare 3 ou 4 au départ ; ta fille pourra en suggérer d'autres.
