# Plan — Site d'entraînement CM1

> Site d'entraînement personnel pour une élève de CM1 (10 ans), aligné sur les programmes officiels en vigueur en 2026-2027.
> Un onglet par matière, des exercices par notion, une progression visible, un univers ludique adapté à son âge.
> Design volontairement minimal (Tailwind de base) : l'habillage viendra plus tard.

---

## Avancement

| Phase                         | Statut      |
| ----------------------------- | ----------- |
| 0 — Socle                     | ✅ terminée |
| 1 — Référentiel               | ✅ terminée |
| 2 — Moteur d'exercices simple | ✅ terminée |
| 3 — Banques d'exercices       | ✅ terminée |
| 4 — Progression               | ✅ terminée |
| 5 — Types interactifs         | ✅ terminée |
| 6 — Dessin                    | ✅ terminée |
| 7 — Ludification              | 🟡 en cours |
| 8 — Relectures d'Erwan        | ⬜          |
| 9 — Design                    | 🟡 en cours |
| 10 — Jeux et exercices applicatifs | 🟡 en cours (jeux joués dans Chrome, imagier, scènes animées en pixel art ; publication de la démo à activer par Erwan) |

Détail des tâches à cocher : voir [§13 Feuille de route](#13-feuille-de-route).

Les relectures de contenu par Erwan sont toutes regroupées dans la phase 8 (décision du 07/12/2026) : les phases de rédaction se cochent quand le contenu est écrit en brouillon et passe les tests.

---

## 1. Décisions déjà prises

| Sujet                      | Décision                                                                                                                                                                                                                    |
| -------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Base                       | Nouveau projet Laravel (on reprend seulement les idées utiles de Chiffronautes, notamment les générateurs de maths)                                                                                                         |
| Contenu                    | Rédigé à partir des programmes officiels CM1 2026-2027 **pendant les sessions de développement** (Claude Code), écrit dans des fichiers versionnés, relu par Erwan                                                          |
| Moment de rédaction        | **En amont** : fichiers YAML/JSON chargés par des commandes d'import, relus avant publication. **Le logiciel n'appelle aucune IA**, ni en production ni en local (décision du 03/12/2026 : pas de SDK IA, pas de clé d'API) |
| Dessin                     | **Outils guidés** corrigés automatiquement (géométrie, cartes, frises) **+ dessin libre** sur canvas                                                                                                                        |
| Correction du dessin libre | **Le parent corrige** depuis son espace, à l'aide de la grille de critères (pas d'IA)                                                                                                                                       |
| Comptes                    | **Parent + profils enfants** (un second enfant pourra être ajouté)                                                                                                                                                          |
| Univers / personnages      | **Choisi par l'enfant** : système de thèmes interchangeables                                                                                                                                                                |
| Matières V1                | Toutes : français, maths, histoire-géo, sciences et technologie, anglais, EMC, arts                                                                                                                                         |
| Design                     | Tailwind v4 brut pour l'instant                                                                                                                                                                                             |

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
- **Pas d'IA dans le logiciel** : `laravel/ai` a été installé puis retiré le 03/12/2026. Le contenu est rédigé pendant les sessions Claude Code (« vibe coding ») et versionné dans le dépôt.
- **Librairies JS ciblées** :
    - **JSXGraph** : géométrie interactive (points, segments, cercles, angles) sur grille
    - **perfect-freehand** (ou canvas natif) : dessin libre au doigt/stylet/souris
    - **SortableJS** : glisser-déposer pour classements et appariements
    - **Web Speech API** du navigateur : lecture audio (anglais, dictées) sans coût

---

## 3. Le référentiel du programme (fondation de tout le reste)

Tout le contenu découle d'un référentiel structuré, versionné dans le dépôt.

### 3.1 Textes sources (CM1, année 2026-2027)

| Matière                             | Texte en vigueur                                                                                                                                 |
| ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Français                            | BO n° 16 du 17 avril 2025 (en vigueur au CM1 depuis 2025)                                                                                        |
| Mathématiques                       | BO n° 16 du 17 avril 2025 (en vigueur au CM1 depuis 2025)                                                                                        |
| EMC                                 | BO n° 24 du 13 juin 2024 (en vigueur au CM1 depuis 2024)                                                                                         |
| Langues vivantes                    | BO n° 12 du 19 mars 2026 — **nouveau**                                                                                                           |
| Histoire-géographie                 | BO n° 22 du 28 mai 2026 — **nouveau**                                                                                                            |
| EPS                                 | BO n° 22 du 28 mai 2026 — _hors périmètre (pas d'exercices écran)_                                                                               |
| Sciences et technologie             | BO n° 24 du 11 juin 2026 — **nouveau**                                                                                                           |
| Arts plastiques, éducation musicale | Programme cycle 3 de 2020 (BO n° 31 du 30 juillet 2020), confirmé par Eduscol pour 2026-2027 ; un projet de juillet 2025 n'est pas encore publié |
| EVAR                                | _Hors périmètre volontairement_ : sujet à aborder en classe et en famille, pas en exercices                                                      |

### 3.2 Structure

```
Matière → Domaine → Notion → Objectifs d'apprentissage
```

Exemple : _Mathématiques → Nombres et calcul → Fractions simples → « Comparer deux fractions de même dénominateur »_.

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
matiere:
    {
        slug: mathematiques,
        nom: Mathématiques,
        couleur: bleu,
        icone: 📐,
        ordre: 2,
        reference_bo: "BO n° 16 du 17 avril 2025",
    }
domaines:
    - slug: nombres-et-calcul # unique dans la matière
      nom: Nombres et calcul
      notions:
          - slug: maths-fractions-simples # unique sur tout le référentiel, préfixé par la matière
            titre: Fractions simples
            objectifs: [Comparer deux fractions de même dénominateur]
            periode_conseillee: P2
            types_exercices_adaptes: [qcm, droite_graduee]
            reference_bo: "Nombres, § fractions" # facultatif, sinon celui de la matière
```

- L'ordre des domaines et des notions est celui du fichier.
- Préfixes de slug : `fr-`, `maths-`, `hg-`, `sciences-`, `en-`, `emc-`, `arts-`. Couleur, icône et ordre des matières sont dans l'en-tête `matiere:` de chaque YAML.
- Dossier configurable dans `config/cm.php` (`cm.programme.yaml`). Les PDF officiels restent dans `storage/app/programmes/` (non versionnés), comme source de lecture.
- `symfony/yaml` est une dépendance de production : `programme:importer` tourne aussi sur o2switch.

### 3.3 Construction

1. Télécharger les PDF officiels dans `storage/app/programmes/` (manuel).
2. Rédaction du YAML de chaque matière, pour le **CM1 uniquement**, pendant une session Claude Code (lecture des PDF avec `pdftotext`).
3. **Relecture humaine** du YAML (étape critique).
4. `php artisan programme:importer [matiere…] [--supprimer]` : synchronise le YAML avec la base (idempotent, par `slug`). Les domaines et notions retirés du YAML sont seulement signalés ; `--supprimer` les efface (avec leurs exercices, par cascade). Un YAML invalide annule tout l'import.

Les ajustements faits dans l'admin Filament sont écrasés au prochain import : les reporter dans le YAML.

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
practice_sessions      id, child_id, subject_id? (null pour une mission), notion_id?, mode (libre|mission),
                       exercices (json : ids dans l'ordre), debut, fin, score
attempts               id, practice_session_id, exercise_id, reponse (json), correct (bool|null),
                       score (0-1), duree_ms, indice_utilise — unique (séance, exercice)
drawings               id, attempt_id (unique), chemin_png, statut (en_attente|corrige),
                       criteres (json : rangs des critères remplis), note_parent (étoiles 1-3),
                       commentaire_parent, corrige_le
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

Décision phase 5 (types interactifs) :
- Le contrat `ExerciseType` gagne `reglesReponse()` (règles de la réponse, clés relatives à `reponse.` ; la séance ne garde que ces clés) et `reponseLisible()` (réponse en clair pour le suivi parent). Plus rien de propre à un type dans `pages::seance` ni dans `Attempt`.
- JS : `resources/js/exercices.js` (importé par `app.js`, chargé aussi dans le panel admin par un render hook) enregistre les composants Alpine sur `alpine:init` — Alpine vient de Livewire, jamais réimporté. Les réponses partent par `$wire.$set(…, false)` : rien n'est envoyé avant « Valider ». SortableJS (dépendance npm) pour le glisser-déposer.
- Zones manipulées en JS (`classement`, `appariement`, point de `droite_graduee`) : `wire:ignore` pendant la saisie, puis rendu fixe coloré (clé `wire:key` différente) après correction et en aperçu.
- Ordre d'affichage mélangé par `Melangeur` : stable (graine = contenu), jamais l'ordre d'origine.
- `classement` : par catégories (`affectation`) ou dans l'ordre (`ordre`) ; en mode ordre, le score partiel est la plus longue suite déjà bien ordonnée (un élément déplacé coûte peu). `appariement` : intrus possibles à droite, une étiquette par case (déposer sur une case pleine échange).
- `droite_graduee` : modes « placer » (point aimanté à `precision`, clic / glisser / flèches, `tolerance` dans la solution) et « lire » (abscisse tapée, fractions acceptées). La frise de la phase 6 en est une variante : `periodes` ajoute des bandes nommées au-dessus de la droite.
- `calcul_pose` : addition, soustraction (virgules alignées), multiplication par un entier (produits partiels, zéros de décalage écrits d'avance, virgule à placer par l'enfant si `virgule_a_placer`). Disposition et chiffres attendus recalculés en PHP : un lot dont le résultat est faux est refusé. Ligne de retenues = brouillon non corrigé. Pas de division posée (la potence reste à part).
- `conjugaison_tableau` : pronom affiché, ignoré s'il est retapé (« je chante », « j'aime »), correction case par case.
- `ecoute` : synthèse vocale du navigateur (`speechSynthesis`, voix choisie par langue, bouton « plus lentement »), question QCM ou saisie corrigée par ces types ; le texte lu n'est affiché qu'après correction. Sans synthèse vocale, le texte s'affiche pour qu'un adulte le lise.
- `lecture_comprehension` : texte + 1 à 6 sous-questions `qcm` / `vrai_faux` / `saisie_courte`, validées et corrigées par leur type, rendues par leurs composants (`modele = reponse.questions.{n}`) ; score = moyenne.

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

| Type                    | Usage typique                                             | Correction                                                 |
| ----------------------- | --------------------------------------------------------- | ---------------------------------------------------------- |
| `qcm`                   | Toutes matières                                           | Auto                                                       |
| `vrai_faux`             | Sciences, EMC, histoire                                   | Auto                                                       |
| `saisie_courte`         | Calcul, orthographe, vocabulaire                          | Auto (normalisation : casse, espaces, accents selon règle) |
| `texte_a_trous`         | Grammaire, conjugaison, anglais                           | Auto                                                       |
| `classement`            | Natures de mots, ordre chronologique, tri d'aliments      | Auto (glisser-déposer)                                     |
| `appariement`           | Mot ↔ définition, anglais ↔ image, instrument ↔ famille   | Auto                                                       |
| `droite_graduee`        | Fractions, décimaux, frise chronologique                  | Auto avec tolérance                                        |
| `calcul_pose`           | Additions, soustractions, multiplications posées          | Auto, case par case                                        |
| `conjugaison_tableau`   | Conjugaison à plusieurs personnes                         | Auto, case par case                                        |
| `carte_zones`           | Géographie (cliquer ou placer sur une carte SVG)          | Auto                                                       |
| `geometrie_guidee`      | Tracer, construire, mesurer                               | Auto (contraintes géométriques)                            |
| `schema_a_legender`     | Sciences, histoire (schéma SVG fixe, étiquettes à placer) | Auto                                                       |
| `dessin_libre`          | Schémas en sciences, arts plastiques, croquis             | Parent (grille de critères)                                |
| `ecoute`                | Anglais, dictée de mots, musique                          | Auto (réponse liée)                                        |
| `lecture_comprehension` | Texte court + questions                                   | Auto (sous-questions QCM/saisie)                           |
| `programmation`         | Blocs façon Scratch : guider le hamster sur un quadrillage | Auto (programme exécuté en PHP)                            |
| `monnaie`               | Payer une somme ou rendre la monnaie avec pièces et billets | Auto (somme, nombre de pièces)                             |
| `horloge`               | Régler les aiguilles d'une horloge, ou la lire            | Auto                                                       |
| `tablette`              | Prendre une fraction ou un nombre de carreaux d'une figure | Auto (fractions égales acceptées)                          |
| `compte_est_bon`        | Combiner des nombres pour atteindre une cible             | Auto (calculs rejoués en PHP)                              |
| `bulles`                | Toucher la ou les bonnes bulles (souvent avec chrono)     | Auto                                                       |
| `paires`                | Memory : retrouver les paires                             | Auto (nombre de coups)                                     |
| `carre_magique`         | Compléter un carré magique                                | Auto                                                       |
| `pyramide`              | Mur de briques : sommes de deux briques                   | Auto, brique par brique                                    |
| `lettres`               | Reconstituer un mot à partir de lettres mélangées         | Auto                                                       |

Décision du 08/12/2026 (phase 10, voir §13) : à la demande d'Erwan (« les entraînements ne sont que des formulaires »), des exercices **applicatifs** où l'enfant manipule et voit le résultat de son action : programme exécuté pas à pas, pièces posées sur le comptoir, aiguilles déplacées, parts coloriées, calculs enchaînés. Même contrat `ExerciseType` que les autres types ; l'exécution côté navigateur n'est qu'un aperçu, la correction rejoue tout en PHP.

Les maths de calcul gardent aussi des **générateurs procéduraux** (comme Chiffronautes) en complément des banques rédigées : volume infini et réponses calculées, donc toujours justes.

Décision phase 3 (générateurs) :
- Un générateur = une classe de `app/Exercises/Generators/` liée à **une notion** (slug), qui produit un exercice d'un type existant (`saisie_courte`, `qcm`, `texte_a_trous`) pour une difficulté 1 à 3. Décimaux manipulés en entiers (centièmes, millièmes) pour des calculs exacts ; nombres écrits à la française (`Nombre::ecrire`, espace fine insécable).
- Les exercices tirés sont **enregistrés** dans `exercises` (`source = generateur`, `statut = valide`, `ref = {notion}-gen-{empreinte}`), réutilisés s'ils existent déjà : séance, tentatives, bilan et progression fonctionnent sans cas particulier. Ils restent hors de l'admin, des lots JSON et des orphelins de l'import (scope `rediges()`).
- Séance sur une notion qui a un générateur : au plus la moitié d'exercices rédigés validés, le générateur complète jusqu'à 10, difficulté croissante (la phase 4 l'adaptera au palier).
- `exercices:generer {notion} [--nombre] [--difficulte]` affiche des exemples pour relire la formulation, sans rien écrire.
- Conjugaison (phase 5) : `Conjugueur` calcule les formes (plusieurs formes acceptées quand l'usage le permet : « paie / paye », « espérerai / espèrerai », accords du participe avec être) ; 5 générateurs de `conjugaison_tableau` pour le présent, l'imparfait, le futur, le passé composé et les verbes du 1er groupe qui changent de radical. Difficulté 1 : 1er groupe (ou -cer / -ger), 3 personnes ; 2 : 2e groupe (ou -eler, -eter, è, -yer), 4 personnes ou tableau complet ; 3 : irréguliers (ou futur / imparfait des verbes particuliers). Le badge de la page matière devient « Exercices à volonté ».
- 8 notions couvertes : faits numériques, calcul mental (numération, procédures), parenthèses et estimation, additions/soustractions, multiplication, division euclidienne (quotient + reste), égalités à trous. Depuis la phase 5, additions, soustractions et multiplications posées produisent des `calcul_pose` (les tirages anciens en `saisie_courte` restent en base, jamais régénérés).

---

## 6. Le dessin : solution retenue

> **Décision phase 6 (05/12/2026, avec Erwan)** : pas de JSXGraph. La géométrie guidée est un **outil maison en SVG + Alpine** (aucune dépendance) : quadrillage ou papier pointé, points aimantés sur les nœuds, outils point, segment, droite, cercle, règle (mesure), équerre (guide perpendiculaire), gomme, annuler. JSXGraph (environ 900 Ko, pensé pour le lycée) était surdimensionné pour des tracés de CM1. Seule dépendance ajoutée pour la phase : **perfect-freehand** (dessin libre). Fonds de carte : **Natural Earth** (domaine public) pour le monde et **gregoiredavid/france-geojson** (licence ouverte Etalab) pour les régions françaises, téléchargés une fois et convertis en SVG simplifiés versionnés dans `resources/svg/maps/` ; le site n'appelle jamais ces sources.

### 6.1 Géométrie guidée (correction automatique)

- Composant `geometrie_guidee` basé sur **JSXGraph**, sur grille (quadrillage ou papier pointé).
- Barre d'outils limitée à ce qu'utilise un élève de CM1 : **point, segment, droite, cercle (compas), règle graduée, équerre (angle droit), gomme, annuler**.
- La consigne définit des **contraintes attendues** plutôt qu'un dessin exact :
    ```json
    {
        "consigne": "Trace un carré ABCD de 4 carreaux de côté.",
        "contraintes": [
            { "type": "polygone", "sommets": 4 },
            { "type": "cotes_egaux", "tolerance": 0.2 },
            { "type": "angles_droits", "tolerance_deg": 5 },
            { "type": "longueur_cote", "valeur": 4, "tolerance": 0.2 }
        ]
    }
    ```
- La correction compare les objets tracés aux contraintes, côté PHP, avec des tolérances. Le retour est précis : « Ton angle en C n'est pas droit ».
- Notions couvertes : perpendiculaires et parallèles, carré, rectangle, triangle, cercle, symétrie axiale sur quadrillage, reproduction de figure, programme de construction.

### 6.2 Autres outils guidés (correction automatique)

- **Carte à zones** : fonds de carte SVG libres de droits (France, régions, continents, océans). L'enfant clique ou dépose des étiquettes.
- **Frise chronologique** : variante de `droite_graduee` avec périodes et événements à placer.
- **Schéma à légender** : image SVG fixe (circuit électrique, plante, squelette) avec étiquettes à poser au bon endroit (toucher l’étiquette, puis la pièce). Couvre la majorité des « schémas » de sciences sans dessin libre.

### 6.3 Dessin libre (correction par le parent)

- Composant canvas (perfect-freehand), utilisable à la souris, au doigt ou au stylet sur tablette. Outils : crayon (3 épaisseurs), 8 couleurs, gomme, annuler, tout effacer.
- Export PNG, stocké dans `storage/app/drawings/{child}/`.
- Chaque exercice de dessin libre est généré **avec sa grille de critères** (ex. « la plante a des racines, une tige, des feuilles, et les légendes sont présentes »).
- Pas de correction automatique : aucune IA ne regarde le dessin.
- L'enfant voit tout de suite « Dessin envoyé ! », puis le retour une fois validé.
- Le parent coche les critères de la grille, met une note et un commentaire dans Filament. Le résultat ne compte dans la progression **qu'après validation**.

> **Décision phase 6** : deux statuts seulement (`en_attente`, `corrige`) : la correction du parent vaut validation. Tant qu'il n'a pas corrigé, la tentative a `correct = null` et un score de 0 ignorés partout (portée `Attempt::corrigees()`) ; ensuite le score est la part des critères cochés, la maîtrise de la notion est recalculée (sans toucher au planning des révisions) et le score de la séance aussi. La note est en étoiles (1 à 3), plus parlante pour un enfant qu'une note chiffrée. Le PNG n'est jamais gardé dans la tentative.

---

## 7. Rédaction des exercices

Aucune IA dans le logiciel : les exercices sont rédigés pendant les sessions de développement, dans des fichiers JSON versionnés, puis importés, contrôlés en PHP et relus par Erwan.

### 7.1 Circuit

```
notions (YAML) ──► rédaction en session ──► database/exercices/{matiere}/{notion}.json ──► exercices:importer
   ──► contrôles PHP ──► file de relecture Filament ──► exercices:exporter ──► commit ──► exercices:importer en prod
```

1. **Rédaction** : un lot par notion, à partir de ses objectifs et de ses types d'exercices adaptés. Chaque exercice a une référence stable `ref` (`{notion}-{nn}`) et arrive en `brouillon`.
2. **Import** (`exercices:importer [chemin…]`) : chaque exercice est validé par le schéma de son type (`RegistreTypes::valider`). Un lot qui contient une erreur est refusé en entier, avec la référence fautive. Idempotent par `ref` : bilan créés / modifiés / inchangés.
3. **Contrôles automatiques** : doublons (empreinte du contenu normalisé), longueur des consignes, recalcul en PHP des calculs simples quand c'est possible.
4. **Relecture** dans Filament : brouillons par matière et notion, aperçu tel que l'enfant le voit, valider, corriger ou rejeter avec un motif.
5. **Export** (`exercices:exporter`) : réécrit les fichiers JSON depuis la base (statut, motif, corrections faites dans l'admin). Les fichiers restent la source à committer.
6. **Production** : `exercices:importer` sur o2switch. Seuls les exercices `valide` sont proposés aux enfants.

Un exercice modifié dans l'admin depuis le dernier import ou export n'est pas écrasé par un import : la commande le signale et demande d'exporter d'abord (ou `--forcer`).

### 7.2 Format d'un lot

```json
{
    "exercices": [
        {
            "ref": "maths-faits-numeriques-01",
            "type": "qcm",
            "difficulte": 1,
            "statut": "brouillon",
            "payload": {
                "question": "Combien font 7 × 8 ?",
                "choix": ["54", "56", "63"]
            },
            "solution": { "index": 1 },
            "explication": "7 × 8 = 56.",
            "indice": "7 × 8, c'est 7 × 4 doublé."
        }
    ]
}
```

Le nom du fichier donne la notion (`database/exercices/mathematiques/maths-faits-numeriques.json`). `motif_rejet` est présent quand `statut` vaut `rejete`.

### 7.3 Volume cible V1

Environ **30 exercices validés par notion et par difficulté** à terme. On commence par 10 à 15 exercices par notion, matière par matière, et on complète au fil des sessions.

### 7.4 Points de vigilance

- Les erreurs factuelles (histoire, sciences) : rien n'est validé sans relecture d'Erwan, sauf les exercices des générateurs procéduraux (réponses calculées) et les tirages des réservoirs `database/reservoirs/` (relus en bloc, fichier par fichier). Exception temporaire du 08/12/2026 : `cm:reinitialiser` valide tous les brouillons pour avoir une application complète ; `--brouillons` rétablit la règle.
- Toujours exporter après une séance de relecture, avant de rédiger ou d'importer un nouveau lot.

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

Décisions phase 4 (code dans `app/Progression/`) :
- **Score de maîtrise** (`MasteryCalculator`) : les 20 dernières tentatives de la notion, poids 20 pour la plus récente jusqu'à 1 ; une place vide compte zéro, donc une séance de 10 sans faute donne 74 (« Acquis ») et il en faut deux pour « Maîtrisé ». Une réponse avec indice compte pour 70 %. Le score est recalculé à chaque fin de séance (`SuiviProgression`) : rien d'autre n'est stocké, et le score à une date passée se recalcule (« ça progresse »).
- **Paliers** : Découverte 0-39, En cours 40-69, Acquis 70-89, Maîtrisé 90-100. Difficulté visée : 1, 2, 3, 3. Les exercices rédigés sont pris en commençant par la difficulté visée ; les générateurs tirent à cette difficulté.
- **Leitner** (`LeitnerScheduler`) : boîte 1 = en apprentissage, sans révision. Une séance est réussie à 80 % sur la notion. Réussie et notion acquise : boîte suivante, révision à J+3 / 7 / 15 / 30. Ratée : boîte précédente (retour en boîte 1 = plus de révision prévue). Réussir avant la date de révision ne fait pas monter.
- **Mission du jour** (`MissionDuJour`) : jusqu'à 3 révisions échues (2 exercices chacune), puis la notion en cours (dernière travaillée non acquise, sinon première notion non commencée de la période scolaire ou d'une période passée, dans l'ordre du programme) qui complète à 10. Sans notion en cours, les révisions se partagent la séance. Une seule mission par jour (reprise si elle n'est pas finie). Séance sans matière (`subject_id` null).
- **Pourcentage d'une matière** : moyenne des scores de toutes ses notions, une notion jamais travaillée compte zéro (le pourcentage monte au fil de l'année).
- **Notion en difficulté** (espace parent) : moins de 60 % de réussite sur au moins 5 réponses des 30 derniers jours.

### 8.4 Ce que l'enfant voit de son évolution

- Par matière : une carte des notions avec leur palier (couleur), pourcentage global de la matière.
- Historique simple : séances de la semaine, notions qui ont progressé.
- Pas de note sur 20, pas de comparaison, pas de compteur qui punit.

---

## 9. Ludification et univers

### 9.1 Système de thèmes

L'univers est **choisi par l'enfant** au premier lancement (après le PIN, page `/univers`), et modifiable ensuite (« Mon univers »). Il est rangé dans `children.theme_slug`.

Décision du 07/12/2026 (intégration de la maquette) : pas de `ThemeManager` ni de `config/themes/`. Un univers, c'est :

- l'enum `App\Support\Univers` (explorateurs, enqueteurs, station, inventeurs ; Explorateurs par défaut) ;
- son vocabulaire dans `lang/fr/univers.php` (nom, accroche, séance, notion, départ, retour…) ;
- son esthétique dans `resources/css/theme.css`, pilotée par l'attribut `data-univers` posé sur `<body>`.

Chaque thème définit :

- le **nom de l'univers** et sa phrase d'accroche ;
- **un personnage par matière** (nom, rôle, couleur, avatar, répliques) ;
- le **vocabulaire** : une séance = « expédition » / « enquête » / « mission » ; une notion = « île » / « affaire » / « module » ;
- les **récompenses** à débloquer (zones de carte, badges, éléments d'avatar).

Les répliques des personnages (encouragements, réactions aux erreurs, félicitations) sont rédigées en session, par thème, puis relues.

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

### 9.4 Le hamster (ajouté le 05/12/2026)

Un hamster animé accompagne chaque exercice de la séance (`<x-hamster>`), en attendant les personnages par matière.

- **Images** : planche fournie par Erwan (12 émotions × 12 frames) découpée par composantes connexes de l'alpha (chaque étincelle, cœur, « zZ » rattaché à son hamster, aucun morceau de voisin), voile d'alpha parasite supprimé, frames alignées sur un repère commun (centre de masse du corps, ligne de sol) et tailles des lignes harmonisées. Résultat : 12 bandes `public/images/hamster/{humeur}.webp`, 12 frames de 256 × 256 (affichées à 112 px, donc nettes sur écran haute densité). WebP plutôt que GIF : le GIF n'a pas d'alpha progressif (halos autour du pelage). 1,7 Mo en tout, préchargés au début de la séance.
- **Animation** : frames pilotées par Alpine à 6 images/s (10 au départ, jugé trop rapide par Erwan) ; selon l'humeur, boucle complète, boucle sur les dernières frames après une première lecture (succès, fête, sommeil), lecture unique puis retour au neutre (erreur, surprise, calme), ou arrêt sur la dernière frame (K.O.). `prefers-reduced-motion` : image fixe.
- **Humeurs liées aux réponses** (serveur, `App\Support\Humeur::pourSeance`) : neutre pendant la question ; pensif si l'indice est affiché ; surpris si l'enfant valide sans répondre ; succès quand c'est juste, fête à partir de 3 réussites de suite ou en fin de séance réussie à 80 % ; encouragement pour une réponse à moitié juste ; vexé à la 1re erreur, déçu à la 2e de suite, stressé à partir de la 3e ; « retour au calme » sur la question qui suit deux erreurs ; K.O. si la dernière réponse est fausse et que la séance est sous la moyenne.
- **Humeurs liées au temps** (navigateur) : après 20 s sans geste pendant une question, il réfléchit ; après 60 s, il s'endort ; le moindre geste le réveille en sursaut puis il revient au neutre.
- **Fil conducteur de toute l'application** (demande d'Erwan, 05/12/2026) : le hamster est présent sur chaque écran. Côté enfant, `<x-hamster-bulle>` (le hamster et une bulle qui dit où on en est) en haut de chaque page : endormi sur un appareil pas encore reconnu, accueillant au choix du profil, surpris après un mauvais code, en fête quand la mission du jour est accomplie, encourageant sur la page matière. Sur le bilan, `Humeur::pourBilan` : fête sans faute, succès à partir de 70 %, encouragement à partir de 40 %, « retour au calme » en dessous (jamais de K.O. sur le bilan, qui doit donner envie de rejouer). Sur « Ma progression », `Humeur::pourProgression` : fête si des notions ont progressé cette semaine, encouragement s'il y a eu des séances, endormi sinon. Sur ces écrans, le hamster s'endort aussi si l'enfant ne touche à rien. Côté parent et admin : portrait du hamster dans le logo des deux panels Filament et en icône d'onglet. Pages d'erreur (403, 404, 419, 500, 503) avec le hamster, autonomes (styles en ligne, image fixe) pour s'afficher même si le reste est en panne.

---

## 10. Les espaces

### 10.1 Espace enfant (Livewire, `/`)

| Écran                | Contenu                                                                                                            |
| -------------------- | ------------------------------------------------------------------------------------------------------------------ |
| Connexion            | Choix du profil (avatar + prénom), puis **code PIN à 4 chiffres** sur un pavé numérique. Pas d'email pour l'enfant |
| Accueil              | Personnage d'accueil, mission du jour, série, XP, accès aux matières                                               |
| **Onglets matières** | Un onglet par matière, avec le personnage associé                                                                  |
| Matière              | Domaines et notions, palier de chaque notion, bouton « S'entraîner »                                               |
| Séance               | Exercices un par un, barre de progression, indice, retour immédiat                                                 |
| Fin de séance        | Bilan, XP gagnée, notions qui ont progressé, récompense éventuelle                                                 |
| Ma progression       | Carte de l'univers, paliers par matière, badges                                                                    |
| Mes dessins          | Dessins envoyés et leurs retours                                                                                   |

### 10.2 Espace parent (Filament, panel `/parent`)

- Tableau de bord : temps passé, séances, matières travaillées, notions en difficulté.
- Fiche par enfant : maîtrise par matière et par notion, historique des tentatives.
- **Dessins à corriger** : image, grille de critères à cocher, note et commentaire.
- Réglages par enfant : matières actives, durée de séance, PIN, thème.

### 10.3 Administration du contenu (Filament, panel `/admin`)

- Référentiel : matières, domaines, notions (lecture + ajustements).
- **File de relecture des exercices** rédigés, avec filtres (matière, notion, type).
- Prévisualisation d'un exercice tel que l'enfant le verra.

Les deux panels peuvent être réunis si un seul adulte gère tout.

---

## 11. Sécurité et données

- Données de l'enfant minimales : prénom, avatar, progression. Pas d'email, pas de nom de famille.
- PIN hashé, limitation des tentatives (throttle), session enfant liée à l'appareil du parent connecté au moins une fois (cookie « appareil de confiance »).
- Les dessins sont stockés hors du dossier public et servis via une route authentifiée.
- Aucune donnée de l'enfant (dessins compris) ne sort du serveur : le logiciel n'appelle aucun service d'IA.

---

## 12. Arborescence prévue

```
app/
├── Console/Commands/
│   ├── Programme/ImporterCommand.php
│   ├── Exercices/ExporterCommand.php
│   └── Exercices/ImporterCommand.php
├── Exercises/
│   ├── Contracts/ExerciseType.php
│   ├── GradeResult.php
│   ├── Types/            (une classe par type)
│   └── Generators/       (générateurs procéduraux maths/conjugaison)
├── Progress/
│   ├── MasteryCalculator.php
│   ├── LeitnerScheduler.php
│   └── RewardEngine.php
├── Support/Univers.php
├── Filament/Parent/...
├── Filament/Admin/...
└── Models/...
lang/fr/univers.php
database/programme/*.yaml
database/exercices/{matiere}/{notion}.json
resources/views/pages/         (pages Livewire ⚡*.blade.php)
resources/views/components/exercices/   (un composant Blade par type)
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
- [x] ~~laravel/ai (client IA, en `require-dev`)~~ — retiré le 03/12/2026 : aucune IA dans le logiciel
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
- [x] ~~Commande `programme:extraire {matiere}` (PDF → YAML via IA)~~ — retirée le 03/12/2026, jamais utilisée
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

### Phase 3 — Banques d'exercices (3 à 4 jours)

- [x] Retrait de `laravel/ai` et du code IA (`app/Ai/`, `programme:extraire`, prompts, fixtures)
- [x] Colonnes `ref` (unique) et `synchronise_le` sur `exercises` (et retrait de `modele_ia`, `genere_le` ; source `ia` → `lot`)
- [x] Commande `exercices:importer` (schéma, lot invalide refusé, idempotente par `ref`, protège les modifications admin non exportées)
- [x] Commande `exercices:exporter` (base → JSON, clés dans un ordre lisible, supprime le lot d'une notion vidée)
- [x] Exercices de démo convertis en lots JSON (`DatabaseSeeder` lance l'import) — 4 lots, 24 exercices, `ExercicesDemoSeeder` supprimé
- [x] Contrôles auto : doublons (empreinte, insensible à la casse et aux espaces) — bloquant
- [x] Contrôles auto : longueur des consignes (énoncé > 200 caractères) — avertissement
- [x] Contrôles auto : recalcul des calculs simples en PHP (`VerificateurCalcul`, « a op b » en QCM et saisie courte) — bloquant, aussi dans le formulaire admin
- [x] File de relecture Filament (brouillons par défaut, aperçu, valider / rejeter avec motif, validation groupée)
- [x] Générateurs procéduraux maths (calcul) — 8 notions, `exercices:generer`, séances mixtes rédigés + générés, réponses recalculées par un test indépendant (135 tests au total)
- [x] Banque rédigée (brouillons) : français — 29 notions de vocabulaire, grammaire, orthographe, conjugaison et écriture, 371 exercices (dont les 6 de démo). Les 11 notions de lecture attendent le type `lecture_comprehension` (phase 5)
- [x] Banque rédigée (brouillons) : maths — 30 notions, 301 exercices ; réponses des problèmes calculées par le script de rédaction, calculs simples revérifiés par `VerificateurCalcul`. Les 8 notions de calcul ont leurs générateurs. Les notions visuelles ont été rédigées en phase 6, sauf les patrons du cube et les tableaux et diagrammes (aucun type ne dessine de patron ni de diagramme)
- [x] Test de contenu : toutes les banques du dépôt s'importent sans erreur (schéma, cohérence, calculs, doublons) — 94 tests au total

### Phase 4 — Progression (2 à 3 jours)

- [x] Migration `notion_mastery` (+ `practice_sessions.subject_id` facultatif pour les missions)
- [x] `MasteryCalculator` (moyenne glissante pondérée, 4 paliers) + tests
- [x] Difficulté adaptée au palier
- [x] `LeitnerScheduler` (5 boîtes, J+3/7/15/30) + tests
- [x] Mode « Entraînement libre » — page matière : palier de chaque notion, séance à la difficulté du palier
- [x] Mode « Mission du jour » (révisions + notion en cours) — carte sur l'accueil, une mission par jour, bilan sans matière
- [x] Écran « Ma progression » (carte des notions, % par matière, historique de la semaine) — `/progression`, + palier des notions dans le bilan
- [x] Tableau de bord parent (temps, séances, matières, notions en difficulté) — widget `ActiviteEnfants`
- [x] Fiche enfant parent (maîtrise par notion, historique des tentatives) — page « Suivi » : activité, % par matière, maîtrise par notion (filtres matière / palier), réponses en clair (197 tests au total)

### Phase 5 — Types interactifs (4 à 5 jours)

- [x] SortableJS intégré — module `resources/js/exercices.js`, composants Alpine sur `alpine:init` (aussi dans le panel admin)
- [x] Type `classement` — par catégories ou dans l'ordre
- [x] Type `appariement` — intrus possibles
- [x] Type `droite_graduee` (avec tolérance) — modes placer / lire
- [x] Type `calcul_pose` (case par case) — addition, soustraction, multiplication (produits partiels, virgule à placer)
- [x] Générateurs d'opérations posées passés à `calcul_pose` — multiplicateur sans 0 au niveau 2, virgule à placer au niveau 3 ; `exercices:generer` affiche ces exercices
- [x] Type `conjugaison_tableau`
- [x] Type `ecoute` (Web Speech API)
- [x] Type `lecture_comprehension` (sous-questions) — tests de correction, séance Livewire et aperçu admin pour les 7 types (268 tests au total)
- [x] Hamster animé dans chaque exercice (12 humeurs, voir §9.4)
- [x] Hamster sur tous les écrans (enfant avec bulle, logo des espaces parent et admin, pages d'erreur) — voir §9.4
- [x] Banque rédigée (brouillons) : 11 notions de lecture du français (`lecture_comprehension`) — 82 exercices (textes courts écrits pour le site, fables de La Fontaine « d'après », poèmes du domaine public), importés dans `database/exercices/francais/`
- [x] Générateurs procéduraux conjugaison — `Conjugueur` (4 temps, 1er groupe et ses variantes, 2e groupe, être, avoir, 8 irréguliers ; testé contre une table écrite à la main) + 5 générateurs `conjugaison_tableau` (330 tests au total)
- [x] Banque rédigée (brouillons) : anglais — 23 notions, 175 exercices (QCM, appariement, classement, textes à trous, 46 écoutes en voix anglaise, 3 lectures)
- [x] Banque rédigée (brouillons) : EMC — 10 notions, 77 exercices (numéros d'urgence, vote, discriminations, cyberviolences : faits à revérifier à la relecture)
- [x] Banque rédigée (brouillons) : histoire-géographie — 16 notions, 117 exercices en plus des 6 de démo (frises sur droite graduée, classements, une lecture sur Versailles). Les cartes attendent `carte_zones` (phase 6)
- [x] Banque rédigée (brouillons) : sciences et technologie — 20 notions, 125 exercices en plus des 6 de démo (dont deux clés de détermination et une expérience en `lecture_comprehension`, thermomètre sur droite graduée). Les schémas à légender attendent la phase 6

### Phase 6 — Dessin (4 à 6 jours)

- [x] Outil de géométrie maison en SVG (grille, outils point/segment/droite/cercle/règle/équerre/gomme/annuler) — remplace JSXGraph, voir §6 ; `resources/js/geometrie.js`, vérifié dans Chrome sur une page de test (tracés, aimantation, règle, guide d'équerre, gomme, annuler)
- [x] Type `geometrie_guidee` + correction par contraintes en PHP + tests — `App\Exercises\Geometrie` (polygones fermés retrouvés dans les traits, côtés tracés en plusieurs fois réunis) ; 9 contraintes (polygone, segment, longueur, perpendiculaire, parallèle, cercle, point, symétrique, reproduction) ; l'exemple de solution est corrigé à l'import ; lettres A, B, C… sur la correction
- [x] Fonds de carte SVG (France, régions, continents, océans) — `resources/svg/maps/` : `monde-continents`, `monde-oceans` (mers bordières rattachées à leur océan), `monde-regions` (grandes régions du programme), `france-regions` (13 régions de métropole) ; pays fusionnés par zone (frontières internes effacées) ; sources et licences en §6
- [x] Type `carte_zones` — modes `cliquer` (toucher la zone demandée) et `etiquettes` (toucher une étiquette puis sa zone) ; zones actives au choix ; base commune `ZonesSvg` réutilisable pour les schémas ; vérifié dans Chrome sur une page de test
- [x] Frise chronologique (variante `droite_graduee`) — `periodes: [{nom, debut, fin}]` (6 au plus) dessinées en bandes colorées au-dessus de la droite ; le nom d'une bande trop étroite passe en info-bulle
- [x] Schémas SVG à légender (circuit, plante, squelette…) — type `schema_a_legender` (même moteur que `carte_zones`) ; `resources/svg/schemas/` : plante, circuit-electrique, appareil-digestif, cycle-de-l-eau, squelette ; étiquettes posées au bout de traits de rappel ; pièces fines élargies par des zones de toucher transparentes (`data-cible`)
- [x] Canvas de dessin libre (perfect-freehand, couleurs, épaisseurs, gomme, annuler) — `resources/js/dessin.js` (composant Alpine `dessinLibre`) : 8 couleurs, 3 épaisseurs, gomme, annuler, tout effacer, pression du stylet ; ardoise de 800 × 560 envoyée en PNG après chaque trait ; vérifié dans Chrome
- [x] Migration `drawings` + stockage privé + route authentifiée — PNG vérifié (vrai PNG, pas plus grand que l'ardoise) puis rangé dans `storage/app/private/drawings/{enfant}/{tentative}.png` ; `GET /dessins/{drawing}/image` servi seulement à l'enfant (session PIN) ou à son parent
- [x] Type `dessin_libre` avec grille de critères — 1 à 6 critères ; `correct` à null tant que le parent n'a pas corrigé (portée `Attempt::corrigees()` : séance, bilan, maîtrise, notions en difficulté l'ignorent) ; après correction, score = part des critères cochés et maîtrise recalculée
- [x] Écran parent « Dessins à corriger » (grille, note, commentaire) — ressource Filament du panel parent, badge du nombre en attente ; note en étoiles (1 à 3)
- [x] Écran enfant « Mes dessins » — `/dessins`, lien depuis l'accueil : dessin, étoiles, critères remplis, commentaire du parent
- [x] Banque rédigée (brouillons) : géométrie, cartes et schémas — 105 exercices. Maths : 5 nouveaux lots (aires, reproduire et construire des figures, symétrie axiale, fractions sur la droite graduée, repérage et déplacements) et 14 tracés ajoutés au périmètre, aux angles, aux perpendiculaires et parallèles, au cercle. Histoire-géographie : 27 `carte_zones` (grandes régions, explorations, traite, aliments des régions de France…). Sciences : 17 `schema_a_legender` (plante, circuit, cycle de l’eau, squelette). Le schéma de l’appareil digestif n’a pas de notion au programme de CM1. Chaque exemple de figure est vérifié par ses contraintes à l’import
- [x] Banque rédigée (brouillons) : arts plastiques — 7 notions, 62 exercices dans `database/exercices/arts/`, dont 7 `dessin_libre`. L’éducation musicale et l’histoire des arts n’ont pas encore de lot (voir §15)
- [x] Test Livewire : envoi d'un dessin — `tests/Feature/Enfant/DessinLibreTest.php` (envoi, PNG refusé, progression après correction, accès à l'image, « Mes dessins ») et `tests/Feature/Parent/DessinsACorrigerTest.php`

### Phase 7 — Ludification (3 à 4 jours)

- [x] Univers : enum `App\Support\Univers` + vocabulaire `lang/fr/univers.php` (remplace `ThemeManager` et `config/themes/`, voir §9.1)
- [x] 4 thèmes (explorateurs, enquêteurs, station spatiale, inventeurs), pas d'autres à proposer — esthétique et vocabulaire ; les personnages restent à faire
- [x] Choix de l'univers par l'enfant (premier lancement + changement) — `/univers`, `tests/Feature/Enfant/UniversTest.php`
- [x] Vocabulaire du thème appliqué partout (séance, notion…) — accueil, matière, séance, bilan, progression
- [ ] Personnage par matière dans les onglets
- [ ] Rédaction des répliques des personnages
- [ ] XP et niveaux
- [ ] Badges (`rewards`)
- [ ] Carte de l'univers (zones débloquées)
- [ ] Série de jours (`daily_streaks`, sans remise à zéro brutale)
- [ ] Avatar personnalisable (placeholder initiales + couleur)
- [ ] Réglages enfant côté parent (matières actives, durée, PIN, thème)

### Phase 8 — Relectures d'Erwan

Toutes les relectures de contenu, faites par Erwan avant que Lise utilise vraiment le site : seuls les exercices `valide` sont proposés aux enfants. Après chaque séance de relecture : `exercices:exporter`, puis commit.

- [ ] Exemples des générateurs de calcul : `php artisan exercices:generer {notion}` (niveau, vocabulaire, méthodes de la classe)
- [ ] Exemples des générateurs de conjugaison : `php artisan exercices:generer fr-present` (et `fr-imparfait`, `fr-futur`, `fr-passe-compose`, `fr-verbes-1er-groupe-particuliers`)
- [ ] Banque de français : 365 brouillons + 82 exercices de lecture
- [ ] Banque de maths : 301 brouillons
- [ ] Banque d'anglais : 175 brouillons ; écouter les exercices d'écoute avec la voix du navigateur
- [ ] Banque d'EMC : 77 brouillons ; faits à revérifier en priorité (numéros d'urgence, vote, lois)
- [ ] Banque d'histoire-géographie : 117 brouillons
- [ ] Banque de sciences et technologie : 125 brouillons
- [ ] Banque de géométrie, cartes et schémas (phase 6) : 105 brouillons ; vérifier les tracés dans l’aperçu de l’admin
- [ ] Banque d’arts plastiques (phase 6) : 62 brouillons
- [ ] Énigmes du hamster programmeur (phase 10) : 20 brouillons de type `programmation` ; jouer chacune dans une séance
- [ ] Bulles et memory (phase 10) : 51 brouillons dans les 7 matières ; vérifier les faits (dates, numéros d'urgence, œuvres)
- [ ] Réservoirs `database/reservoirs/` (phase 10) : 74 fichiers YAML dans les 7 matières (bulles, memory et QCM tirés de paires, lettres, vrai/faux) ; leurs tirages sont validés d'office, donc à relire en priorité (faits, dates, numéros d'urgence, œuvres) — `php artisan exercices:generer {notion}` pour voir des tirages
- [ ] Après relecture : relancer `php artisan cm:reinitialiser --brouillons` pour ne plus proposer que les exercices validés
- [ ] Répliques des personnages (phase 7)
- [ ] Essai d'une vraie séance avec Lise, sur tablette et sur ordinateur (types interactifs, hamster, dessin)

### Phase 9 — Design

Maquette faite par Erwan dans Claude Design à partir d'un prompt préparé le 07/12/2026, puis intégrée ici. Identité visuelle propre, responsive sur téléphone, tablette et ordinateur.

- [x] Maquette reçue (jetons de design, composants, écrans enfant, 4 univers) — `espace-enfant/`, hors dépôt
- [x] Jetons et composants dans `resources/css/theme.css` (importé par `app.css` et par le thème admin), polices auto-hébergées dans `public/fonts/`
- [x] Écrans enfant repris (profils, accueil, matière, séance et 15 types d'exercices, bilan, progression, dessins) — états juste / à moitié / pas encore / correction partout, sans rouge
- [x] Panels Filament parent et admin aux couleurs du projet (`#1E5A46`, Atkinson Hyperlegible auto-hébergée) ; aperçu admin des exercices dans l'univers Explorateurs
- [x] Vérifié dans Chrome à 390, 820 et 1 912 px de large, dans les 4 univers (accueil, séance avec correction, progression, aperçu admin)
- [x] Décors illustrés par univers (demandés le 08/12/2026), en « cadre de scène » : scènes fixes dans les marges à partir de 90rem (1 440 px), bande au pied de la page en dessous, jamais derrière un exercice — `<x-enfant.decor>`, dessins SVG originaux dans `resources/views/components/enfant/decors/{univers}.blade.php`, styles et animations dans `resources/css/decors.css` (coupées si l'enfant réduit les animations)
  - Explorateurs : cocotiers, monstera, fougères, perroquet, singe, papillons, petit avion d'aventurier qui traverse le haut de l'écran
  - Enquêteurs (impression riso) : loupe, chapeau de détective, dossiers, indices punaisés reliés par un fil, lampe torche, traces de pas qui apparaissent, empreinte digitale, clé, chat noir
  - Station : planète à anneaux, lune, fusée, satellite, astronaute, astéroïdes, étoiles qui scintillent, Terre, sol lunaire, comète
  - Inventeurs (plan d'atelier) : béchers, erlenmeyer à bulles, pipette qui goutte, ballon chauffé, tubes à essai, engrenages, ampoule, lignes de cote, avion en papier
  - Démo visiteur : les quatre décors sont dans la page, avec un bouton « Change d'univers » (retenu sur l'appareil)
  - Vérifié dans Chrome à 1 568 et 1 912 px et en capture à 820 et 390 px, dans les 4 univers ; Figma pas utilisé (option « code d'abord »)
- [ ] Essai sur un vrai téléphone et une vraie tablette (gestes tactiles : glisser-déposer, droite graduée, géométrie, dessin)

### Phase 10 — Jeux et exercices applicatifs

Demandée le 08/12/2026 : moins de formulaires, plus de manipulation, dans toutes les matières. Inspiration : le principe de Calcul@TICE (parcouru le 08/12/2026), sans reprendre son apparence ni ses noms.

**Ce qu'on reprend du principe**
- Un **jeu** = une seule compétence, une mécanique de manipulation (toucher la bonne case d'une grille de 100, rendre la monnaie avec des pièces, amener un bateau sur la droite graduée, retourner des cartes de memory, empiler des briques, compléter un carré magique, choisir la graduation où s'arrête le funambule, ranger des canards sous leurs diviseurs, croquer le bon nombre de carreaux d'une tablette, régler une horloge).
- **Partie courte** de 5 à 10 manches tirées au hasard, **niveaux** 1 à 3 (le suivant s'ouvre à 8 sur 10), **chrono** sur certains jeux (la réponse doit arriver avant la fin du temps), **score** « 7 sur 10 », **étoiles** et **record** personnel, bouton « Rejouer ».
- Retour immédiat après chaque manche, comme dans les séances.

**Choix pour ce projet**
- Une partie réutilise la séance (`practice_sessions`, mode `jeu`) : mêmes tentatives, même maîtrise par notion. Le jeu vient d'un **catalogue** en PHP (`App\Jeux\Catalogue` : slug, matière, notion, titre, mécanique, générateur ou banque, manches, chrono par niveau).
- Les mécaniques sont des **types d'exercices** (contrat `ExerciseType`) : la correction reste en PHP. Un type sert dans plusieurs matières (le memory sert en anglais comme en histoire).
- Page « Jeux » dans chaque matière, à côté des notions, et accès depuis l'accueil.

**Mécaniques (types)**
- [x] `programmation` : blocs façon Scratch, le hamster ramasse des graines (construire un programme, ou prédire où il s'arrête) ; exécution animée — `App\Exercises\Programme` (exécution en PHP), `resources/js/programmation.js`, `tests/Feature/Exercises/ProgrammationTest.php` ; vérifié dans Chrome (construire, animation, correction)
- [x] Banque `programmation` en brouillon : 10 énigmes en maths (`maths-reperage-deplacements-09` à `-18`, flèches absolues) et 10 en sciences (`sciences-programmation-08` à `-17`, avancer et tourner)
- [x] `bulles` : toucher la ou les bonnes réponses parmi des bulles (calcul éclair, « touche tous les verbes », mot entendu en anglais) — sélection gérée par Alpine (une case à cocher liée par `wire:model` à une réponse vide devient booléenne), score = bonnes − fausses ; vérifié dans Chrome
- [x] `paires` : memory, retrouver les paires (calcul ↔ résultat, mot ↔ traduction, date ↔ événement) — jeu dans le navigateur (`resources/js/memory.js`), réponse = nombre de coups ; vérifié dans Chrome
- [x] Première banque bulles + memory dans les 7 matières (51 brouillons, voir le journal du 08/12/2026) ; `tests/Feature/Exercises/BullesPairesTest.php`
- [x] `monnaie` : payer ou rendre la monnaie en touchant pièces et billets (trop de pièces → 0,5)
- [x] `horloge` : lire, régler les aiguilles, calculer une heure d'arrivée (accepté à 12 h près)
- [x] `tablette` : colorier une fraction d'un rectangle, d'un disque ou d'une barre (on compte les parts, où qu'elles soient)
- [x] `carre_magique` : toute grille magique est acceptée, sinon note partielle sur les cases justes
- [x] `pyramide` : chaque brique est la somme des deux du dessous, note partielle
- [x] `compte_est_bon` : tout chemin qui atteint la cible est accepté (résultats entiers et positifs)
- [x] `lettres` : reconstituer un mot avec des lettres mélangées (orthographe, anglais, instruments)
- [x] Les 7 types : `tests/Feature/Exercises/JeuxTest.php` ; vérifiés dans Chrome le 08/12/2026 (saisie, validation, correction)

**Le jeu**
- [x] Catalogue des jeux (`App\Jeux\Catalogue`, écrit en PHP), partie en mode `jeu` (colonnes `jeu`, `niveau`) : manches, 3 niveaux (le suivant s'ouvre à 8 sur 10), chrono par manche contrôlé côté serveur (« Temps écoulé ! » = manche ratée), étoiles (½ = 1, 8/10 = 2, sans faute = 3), record (`App\Jeux\Palmares`), bilan de partie avec « Niveau suivant » — `tests/Feature/Enfant/PartiesDeJeuTest.php`
- [x] **Où sont les jeux (décision du 08/12/2026)** : les parties à niveaux sont sur la page « Jeux » (lien dans l'en-tête), rangées par matière ; la page d'une matière ne montre que ses notions. « S'entraîner » sur une notion tire une séance qui **mélange au hasard autant de jeux (bulles, memory, classement, droite graduée, écoute…) que de questionnaires** (QCM, vrai/faux, saisie, texte à trous, lecture) — `RegistreTypes::QUESTIONNAIRES`, `PracticeSession::tirerExercices`
- [x] Réservoirs complétés le 08/12/2026 pour tenir cette moitié de jeux : sections `ordre` (remettre dans l'ordre), `categories` (trier dans 2 à 4 boîtes), `ecoute` (déduite des paires d'anglais avec `langue: en`) ; 58 notions de plus (23 en français), frises chronologiques en histoire ; mesuré le 08/12/2026 : 5 jeux sur 10 en moyenne dans chaque matière, aucune notion sous 4 ; 14 générateurs de maths de plus (ranger, funambule, bulles, memory des nombres)
- [x] Plusieurs générateurs par notion, tirés à tour de rôle (`RegistreGenerateurs::tirer`) : Caisse, HorlogeAiguilles, TabletteFractions, TabletteQuantite, CarreMagiqueAleatoire, PyramideAleatoire, CompteEstBonAleatoire, BullesMultiples, PairesTables, PairesDoublesMoities
- [x] **Réservoirs relus** `database/reservoirs/{matiere}/{notion}.yaml` (bulles, paires → memory ou QCM, lettres, vrai/faux) chargés par `GenerateurReservoir` : 74 notions dans les 7 matières tirent d'autres exercices à chaque séance (décision du 08/12/2026, pour que l'enfant ne s'ennuie pas). Contrôles : notion du référentiel, pas de carte en double, pas de bulle bonne et piège à la fois
- [ ] Relecture des réservoirs par Erwan (voir §13 Phase 8)
- [x] Séance : si un petit réservoir manque de tirages, des exercices rédigés complètent la séance
- [x] `php artisan cm:reinitialiser [--brouillons] [--exemples=N] [--force]` : vide la base et la remplit (référentiel, lots, parent `admin@admin.com` et profil Camille, code 1234) ; valide tous les brouillons sauf `--brouillons` ; lancée le 08/12/2026 (1 934 exercices validés)

**Démo visiteur (GitHub Pages)** — décidée le 08/12/2026 : une version jouable sans compte pour faire découvrir l'application, sans parcours, score ni progression.
- [x] `php artisan demo:exporter [--dossier=docs] [--rediges=12] [--generes=6]` : site statique (index.html, `donnees/{matiere}.json`, assets compilés, polices, hamster), chemins relatifs pour être servi depuis `https://compte.github.io/depot/`
- [x] Mêmes composants Blade rendus à l'export (saisie + correction) ; Alpine pris dans le paquet Livewire (aucune dépendance ajoutée), faux `$wire`, `wire:model` exporté en `data-modele`
- [x] Correction dans le navigateur pour 17 types (`resources/js/demo/correction.js`), parité avec PHP vérifiée par `tests/Feature/Demo/CorrectionDemoTest.php` (Node) ; dessin libre, géométrie, cartes, droite graduée, opérations posées, écoute et lecture restent dans l'application
- [x] Exportée dans `docs/` (2 596 exercices) et vérifiée dans Chrome, y compris servie depuis un sous-dossier
- [ ] Publication : à activer par Erwan (GitHub → Settings → Pages → branche `main`, dossier `/docs`) ; relancer `npm run build` puis `php artisan demo:exporter` après chaque changement de contenu

**Jeux par matière** (cases cochées quand le jeu est jouable de bout en bout)
- [x] Maths : calcul éclair, calcul malin, attrape les multiples (remplace la grille de 100 : les tables par les multiples), bulles de calcul, funambule (droite graduée), range les nombres, memory des tables, des doubles et moitiés, des nombres, des mesures, caisse, horloger, tablette, pyramide, carré magique, compte est bon, vrai ou faux des figures, grand tri des maths
- [x] Français : attrape-mots, chasse aux temps, conjugaison éclair, lettres en vrac, phrase en vrac, tri des mots, memory des mots
- [x] Anglais : English memory, listen and catch (voix du navigateur), spelling, catch the words, words in order
- [x] Histoire-géo : frise express, carte éclair (banque `carte_zones`, chrono), memory de l'histoire et du monde, vrai ou faux, attrape-indices, grand tri
- [x] Sciences et technologie : hamster programmeur, tri express, grand tri, du plus léger au plus rapide, memory, vrai ou faux
- [x] EMC : vrai ou faux du citoyen, les bons gestes, tri du citoyen, memory du citoyen
- [x] Arts : mélange des couleurs, memory des arts, attrape-couleurs et instruments, instruments en vrac, grand tri des arts
- [x] Défi chrono de calcul mental : 20 calculs à 8, 6 puis 4 secondes, record personnel dans le palmarès (adapté du « plus de réponses en une minute » : même moteur de manches que les autres jeux)
  - [x] Écrits dans le catalogue ; chaque jeu tire des manches valides aux 3 niveaux (`PartiesDeJeuTest`, suite complète verte : 785 tests)
  - [x] Joués de bout en bout dans Chrome le 08/12/2026, une partie par matière jusqu'au bilan : phrase en vrac, funambule, défi chrono (temps écoulé, jeu au clavier), listen and catch, frise express, carte éclair, grand tri des sciences, tri du citoyen, mélange des couleurs (sans faute : 3 étoiles, « Niveau 2 → » ouvre le niveau 2)
  - [x] Corrigé pendant l'essai : listes à ranger et lettres générées enregistrées dans le bon ordre, mélangées seulement à l'affichage (avant, le second mélange pouvait montrer la solution) ; plus de mot répété dans une partie de lettres (mots ajoutés, instruments en 6 manches) ; curseur dans le champ à chaque manche et « Suivant » pris au clavier ; points du bilan lisibles dans l'univers inventeurs ; plus de « .. » dans les explications

- [x] Imagier commun aux quatre univers (demandé le 08/12/2026 : « aucun élément graphique dans les jeux ni les questionnaires ») — décision d'Erwan : illustrer le **contenu** (pas de mascottes en plus), un seul style simple pour tous les univers
  - Dessins SVG originaux écrits par `outils/imagier/dessiner.py` (`python3 outils/imagier/dessiner.py`) dans `resources/imagier/{nom}.svg`, avec l'index `mots.json` (mot français ou anglais → dessin) : 185 dessins, 971 mots (animaux, aliments, objets de l'école et de la maison, instruments, transports, nature, météo et ses instruments, émotions, formes, personnes de la famille et du Moyen Âge, positions « sur, sous, derrière… », fêtes)
  - `App\Support\Imagier::svg()` reconnaît le mot avec ou sans article (« le chat », « a cat ») ; les couleurs deviennent des pastilles ; le dessin est décoratif (`aria-hidden`), le mot reste écrit
  - Affiché sur les bulles, les étiquettes à classer et à ranger, les choix de QCM et d'écoute, la colonne de gauche des appariements, une carte par paire du memory (`ImagierTest`)
  - Vérifié dans Chrome (grand tri des sciences : chaque étiquette de la mare a son dessin) ; suite complète verte : 813 tests
  - Ajouter un mot : une entrée dans `IMAGIER` du script, relancer le script, contrôler la planche
- [x] Jeux plus rigolos, dans l'esprit Calcul@TICE (demandé le 08/12/2026) — décision : des **scènes animées** qui habillent les types existants sans toucher à la correction (`App\Jeux\Scenes`, `resources/views/components/scenes`, `resources/js/scenes.js`)
  - QCM : la fusée file vers la planète, le voilier vers la bouée, l'oiseau se pose sur le nuage ; vrai ou faux : le ballon va dans le panier « Vrai » ou « Faux » ; bulles : le vaisseau tire sur les astéroïdes, la grenouille gobe les mouches ; réponse courte (un nombre) : le météore éclate quand on tape le résultat
  - Un jeu peut imposer sa scène (`Jeu::$scene`) ; sinon elle est tirée parmi celles qui vont à l'exercice, aussi dans « S'entraîner ». Au doigt, la réponse part seule à la fin de l'animation ; au clavier, rien ne part avant « Valider »
  - Nouveaux générateurs et jeux : `TablesQcm` (« L'envol des tables »), `OrdreDeGrandeur` (« Cap sur la bonne planète »), `ComplementsQcm` (« La bonne bouée »), `DoublesMoitiesVraiFaux` (« Paniers des doubles »), « Pluie de météores » ; « Tir aux multiples » et « La grenouille gourmande » rhabillés (`ScenesTest`)
- [x] Page « Jeux » : bandeau des matières en haut, qui ne montre que les jeux de la matière choisie (`?matiere=`), onglets passant à la ligne sans barre de défilement
- [x] Sprites des scènes en pixel art animé (demandé le 08/12/2026 : « les sprites doivent être animés… un stop motion plus dynamique ») — décision d'Erwan : **au moins 6 images par séquence**
  - Générateur `outils/pixels/sprites.py` (`python3 outils/pixels/sprites.py`) → `resources/pixels/{sprite}.svg` : 16 sprites, 23 séquences de 6 à 8 images (grenouille repos/saut/ouverte/avale, mouche, ballon, panier qui bouge, fusée, vaisseau, voilier, oiseau, planètes, bouée, nuage, astéroïde et météore avec explosion)
  - Chaque séquence est une bande d'images que le CSS fait glisser (`steps`), dans une fenêtre (SVG imbriqué) de la taille d'une image : une seule animation par séquence, rien ne se désynchronise ni ne déborde ; `data-image` choisit la séquence ; figée sur une image si l'enfant réduit les animations
  - Chorégraphies : le ballon monte en cloche au-dessus de la planche, descend dans le cercle, passe derrière le filet qui bouge et rebondit dessous ; la grenouille s'accroupit, saute, ouvre grand, déroule sa langue, ramène la mouche, retombe et avale ; l'astéroïde touché par le laser explose
  - Vérifié dans Chrome (ordinateur et téléphone 390 px) sur les sept scènes

### Plus tard

- [ ] Mise en ligne (reportée le 07/12/2026 : pas d'hébergement pour l'instant) : déploiement o2switch avec `composer install --no-dev`, cron `schedule:run` + `queue:work --stop-when-empty`, sauvegardes base + dessins, import du contenu

- [ ] Design et illustrations des personnages
- [ ] Voix des personnages (synthèse vocale)
- [ ] Passage au CM2 (le référentiel est prévu par niveau)

---

## 14. Tests

- **Unitaires** : chaque `ExerciseType::grade()` (cas justes, faux, partiels, normalisation), calcul de maîtrise, Leitner, contraintes géométriques.
- **Validation de contenu** : un test qui vérifie que **tous** les exercices validés en base respectent le schéma de leur type et que les solutions maths recalculées concordent.
- **Livewire** : déroulé d'une séance complète, connexion PIN, envoi d'un dessin.
- **Contenu** : import des lots JSON (schéma, refus d'un lot invalide, idempotence).

---

## 15. Réponses d'Erwan (07/12/2026)

- **Appareils** : tous. L'application doit être responsive sur téléphone, tablette et ordinateur (tactile, souris, stylet).
- **Hébergement** : aucun pour l'instant, le site tourne en local. La mise en ligne passe dans « Plus tard ».
- **Voix** : de vraies voix, compréhensibles et totalement gratuites. Le moyen reste à choisir (voir ci-dessous).
- **Temps d'écran** : pas de limite.
- **Arts et musique** : une partie peut rester inaboutie, ce n'est pas grave. Les arts plastiques sont rédigés (phase 6) ; l'éducation musicale demanderait de vrais extraits sonores.
- **Thèmes** : 4 univers rédigés, pas d'autres à proposer.

**Encore ouvert — les voix.** Pistes gratuites : (1) mieux choisir la voix du navigateur (voix « naturelles » d'Edge, voix Google de Chrome et d'Android, voix « améliorées » d'iPad), sans rien changer à la règle « aucune IA » ; (2) fichiers audio enregistrés (par Erwan, ou enregistrements libres comme Lingua Libre pour des mots isolés) ; (3) fichiers audio générés une fois en développement par une synthèse vocale libre hors ligne (Piper), ce qui demande un accord explicite d'Erwan car c'est un modèle de synthèse, même s'il ne tourne jamais dans le logiciel.
