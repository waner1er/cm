# Projet CM1 — règles de travail

Site d'entraînement scolaire CM1 (Laravel 13, Livewire 4, Filament 5, Tailwind 4, Pest 5). Tout le cahier des charges est dans `Plan.md`.

## Mémoire du projet (obligatoire)

- **Au début de chaque session** : lire le tableau « Avancement » et la §13 « Feuille de route » de `Plan.md`, puis les 2 dernières entrées de `JOURNAL.md`. Reprendre à la première case non cochée de la phase en cours, sauf demande contraire.
- **Après chaque tâche terminée et vérifiée** (tests verts) : cocher la case `- [x]` correspondante dans `Plan.md`, mettre à jour le statut de la phase dans le tableau « Avancement ».
- **En fin de session ou après une étape notable** : ajouter une entrée en haut de `JOURNAL.md` (date, ce qui a été fait, décisions, pièges rencontrés, prochaine étape).
- Ne jamais cocher une case non vérifiée. Si une tâche est partielle, la découper en sous-cases.
- Une décision qui modifie le plan s'écrit dans `Plan.md` (section concernée), pas seulement dans le journal.

## Règle absolue : zéro IA en production

- Le site en production ne fait **aucun appel IA**. L'IA (`laravel/ai`, en `require-dev`) sert uniquement en local à produire le contenu (référentiel, exercices, répliques), qui est relu puis exporté.
- Aucun code chargé en production ne doit dépendre de `Laravel\Ai\` : ce code vit dans `app/Ai/` et dans des commandes enregistrées seulement si le SDK est installé.
- Le dessin libre est corrigé par le parent, jamais par une IA.

## Conventions

- Noms métier en français (commandes `programme:*`, `exercices:*`, colonnes `prenom`, `statut`…), code technique Laravel standard.
- Hébergement cible : o2switch (mutualisé) — pas de Laravel Cloud, pas de Redis ; queue `database` lancée par cron.
- Aucun appel IA réel dans les tests : fakes `laravel/ai` avec fixtures JSON.
- Filament : une ressource = la classe Resource + `Schemas/{Modele}Form.php` + `Tables/{Modeles}Table.php` (méthodes statiques `configure()`). Générer avec `make:filament-resource … --not-embedded` (y compris avec `--simple`), jamais de formulaire ou de table embarqués dans la Resource.
- Pint sans git : `vendor/bin/pint <fichiers>` (l'option `--dirty` ne marche pas tant que le dépôt git n'existe pas).
