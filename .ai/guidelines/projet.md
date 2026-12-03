# Projet CM1 — règles de travail

Site d'entraînement scolaire CM1 (Laravel 13, Livewire 4, Filament 5, Tailwind 4, Pest 5). Tout le cahier des charges est dans `Plan.md`.

## Mémoire du projet (obligatoire)

- **Au début de chaque session** : lire le tableau « Avancement » et la §13 « Feuille de route » de `Plan.md`, puis les 2 dernières entrées de `JOURNAL.md`. Reprendre à la première case non cochée de la phase en cours, sauf demande contraire.
- **Après chaque tâche terminée et vérifiée** (tests verts) : cocher la case `- [x]` correspondante dans `Plan.md`, mettre à jour le statut de la phase dans le tableau « Avancement ».
- **En fin de session ou après une étape notable** : ajouter une entrée en haut de `JOURNAL.md` (date, ce qui a été fait, décisions, pièges rencontrés, prochaine étape).
- Ne jamais cocher une case non vérifiée. Si une tâche est partielle, la découper en sous-cases.
- Une décision qui modifie le plan s'écrit dans `Plan.md` (section concernée), pas seulement dans le journal.

## Règle absolue : aucune IA dans le logiciel

- Le logiciel ne fait **aucun appel à une IA**, ni en production ni en local : pas de SDK IA, pas de clé d'API, pas de commande qui appelle un modèle.
- Le contenu (référentiel, exercices, répliques des personnages) est **rédigé pendant les sessions de développement** avec Claude Code, écrit dans des fichiers versionnés (`database/programme/*.yaml`, `database/exercices/*.json`…), relu par Erwan, puis chargé par des commandes d'import et contrôlé par du PHP.
- Le dessin libre est corrigé par le parent.

## Conventions

- Noms métier en français (commandes `programme:*`, `exercices:*`, colonnes `prenom`, `statut`…), code technique Laravel standard.
- Hébergement cible : o2switch (mutualisé) — pas de Laravel Cloud, pas de Redis ; queue `database` lancée par cron.
- Filament : une ressource = la classe Resource + `Schemas/{Modele}Form.php` + `Tables/{Modeles}Table.php` (méthodes statiques `configure()`). Générer avec `make:filament-resource … --not-embedded` (y compris avec `--simple`), jamais de formulaire ou de table embarqués dans la Resource.
- Pint : `vendor/bin/pint --dirty --format agent`.
