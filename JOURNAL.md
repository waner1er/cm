# Journal de bord

> Entrées les plus récentes en haut. Format : ce qui a été fait, décisions, pièges, prochaine étape.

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
