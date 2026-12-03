# Journal de bord

> Entrées les plus récentes en haut. Format : ce qui a été fait, décisions, pièges, prochaine étape.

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
