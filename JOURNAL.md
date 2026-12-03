# Journal de bord

> Entrées les plus récentes en haut. Format : ce qui a été fait, décisions, pièges, prochaine étape.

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
