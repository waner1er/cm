{{--
    Démo statique (GitHub Pages) : mode visiteur sans compte, exporté par `php artisan demo:exporter`.
    Les exercices sont chargés par matière (donnees/{matiere}.json), corrigés dans le navigateur
    (resources/js/demo/correction.js). Rien n'est enregistré : ni parcours, ni score, ni progression.

    @var list<array{slug: string, nom: string, court: string, code: ?string, abreviation: string, notions: int}> $matieres
--}}
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $titre }} — découverte</title>
        <meta name="description" content="Des jeux et des exercices de CM1 dans toutes les matières, à essayer sans compte.">
        <link rel="icon" type="image/png" href="images/hamster/favicon.png">
        <link rel="preload" href="fonts/{{ $univers->policeTexte() }}" as="font" type="font/woff2" crossorigin>
        @foreach ($styles as $style)
            <link rel="stylesheet" href="{{ $style }}">
        @endforeach
        {{-- Livewire n'est pas démarré : seul Alpine sert (voir resources/js/demo/demo.js). --}}
        <script>window.livewireScriptConfig = { demo: true };</script>
        <script type="module" src="{{ $script }}"></script>
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="antialiased avec-decor" data-univers="{{ $univers->value }}">
        <main class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-6 md:px-10 md:py-10" x-data="demo({ matieres: @js($matieres), base: '' })">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <button type="button" class="etiquette" x-on:click="accueil()">{{ $titre }} · mode visiteur</button>
                <p class="text-sm">Sans compte : rien n’est enregistré.</p>
            </header>

            <div class="hamster" data-hamster-bulle data-demo-hamster x-show="ecran !== 'jeu'">
                <x-hamster :attentif="true" />
                <div class="hamster-bulle">
                    <div class="bulle" role="status">
                        <p x-show="ecran === 'accueil'">Bienvenue ! Je suis le hamster du CM1. Choisis une matière : chaque partie tire d’autres jeux.</p>
                        <p x-show="ecran === 'matiere'" x-cloak>Joue toute la matière en mélange, ou choisis une notion.</p>
                        <p x-show="ecran === 'fin'" x-cloak>Partie terminée ! On en refait une ? Les exercices changent à chaque fois.</p>
                    </div>
                </div>
            </div>

            {{-- Accueil : les matières --}}
            <section class="flex flex-col gap-5" x-show="ecran === 'accueil'" aria-labelledby="matieres">
                <h1 id="matieres" class="etiquette">Choisis une matière</h1>
                <nav class="matieres" aria-label="Matières">
                    <template x-for="matiere in matieres" :key="matiere.slug">
                        <button type="button" class="matiere text-left" :data-matiere="matiere.code" x-on:click="choisirMatiere(matiere)" :disabled="chargement">
                            <span class="matiere-etiquette">
                                <span class="avatar-matiere" aria-hidden="true" x-text="matiere.abreviation"></span>
                                <span class="matiere-nom" :title="matiere.nom" x-text="matiere.court"></span>
                            </span>
                            <span class="matiere-avancee" x-text="matiere.notions + ' notions'"></span>
                        </button>
                    </template>
                </nav>
            </section>

            {{-- Une matière : mélange ou notion --}}
            <section class="flex flex-col gap-5" x-show="ecran === 'matiere'" x-cloak :data-matiere="matiere?.code">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h1 class="text-3xl" x-text="matiere?.nom"></h1>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="bouton bouton--calme" x-on:click="accueil()">← Matières</button>
                        <button type="button" class="bouton bouton--principal" x-on:click="jouer()">Partie surprise</button>
                    </div>
                </div>
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <template x-for="(notion, index) in donnees?.notions ?? []" :key="notion.slug">
                        <li class="cadre flex items-center justify-between gap-3 p-4">
                            <span x-text="notion.titre"></span>
                            <button type="button" class="bouton" x-on:click="jouer(index)">Jouer</button>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- Une partie --}}
            <template x-if="ecran === 'jeu' && exercice">
                <div class="flex flex-col gap-6" :data-matiere="matiere?.code">
                    <header class="flex flex-wrap items-center gap-x-6 gap-y-3">
                        <button type="button" class="bouton bouton--calme" x-on:click="ecran = 'matiere'">Quitter</button>
                        <div class="flex min-w-56 flex-1 flex-col gap-2">
                            <p class="etiquette flex flex-wrap justify-between gap-x-4">
                                <span x-text="nomNotion(exercice.n)"></span>
                                <span x-text="'Exercice ' + (position + 1) + ' sur ' + partie.length"></span>
                            </p>
                            <div class="progression" role="progressbar" aria-label="Avancée de la partie" aria-valuemin="0" :aria-valuemax="partie.length" :aria-valuenow="position + (correction ? 1 : 0)">
                                <span class="progression-remplie" :style="'--valeur: ' + Math.round((position + (correction ? 1 : 0)) / partie.length * 100) + '%'"></span>
                            </div>
                        </div>
                    </header>

                    <form class="flex flex-col gap-6" x-on:submit.prevent="valider()">
                        <div class="cadre flex flex-col gap-6 p-5 md:p-8">
                            <template x-for="cle in [position + (correction ? '-corrige' : '-saisie')]" :key="cle">
                                <div class="flex flex-col gap-6" x-ref="zone" x-html="html"></div>
                            </template>
                            <p class="font-bold" role="alert" x-show="message" x-text="message"></p>
                        </div>

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                            <div data-demo-hamster><x-hamster :attentif="true" /></div>

                            <div class="retour flex-1" role="status" x-show="correction" :data-etat="etatRetour">
                                <span class="marque" aria-hidden="true"></span>
                                <div>
                                    <p class="retour-titre" x-text="titreRetour"></p>
                                    <p class="retour-texte" x-show="correction?.feedback" x-text="correction?.feedback"></p>
                                    <p class="retour-texte" x-show="exercice.e" x-text="exercice.e"></p>
                                </div>
                                <button type="submit" class="bouton bouton--principal" x-text="position + 1 >= partie.length ? 'Fin de la partie' : 'Suivant →'"></button>
                            </div>

                            <div class="flex flex-1 flex-wrap items-end justify-between gap-4" x-show="!correction">
                                <aside class="indice" aria-label="Indice" x-show="indice">
                                    <p class="indice-titre">Indice</p>
                                    <p class="m-0" x-text="exercice.i"></p>
                                </aside>
                                <button type="button" class="bouton bouton--calme" x-show="exercice.i && !indice" x-on:click="indice = true">Voir un indice</button>
                                <span x-show="!exercice.i && !indice"></span>
                                <button type="submit" class="bouton bouton--principal">Valider</button>
                            </div>
                        </div>
                    </form>
                </div>
            </template>

            {{-- Fin de partie --}}
            <section class="flex flex-wrap gap-3" x-show="ecran === 'fin'" x-cloak>
                <button type="button" class="bouton bouton--principal" x-on:click="jouer(notion)">Nouvelle partie</button>
                <button type="button" class="bouton" x-on:click="ecran = 'matiere'">Changer de notion</button>
                <button type="button" class="bouton bouton--calme" x-on:click="accueil()">Autre matière</button>
            </section>

            {{-- Les quatre univers sont dans la page : changer d'univers ne recharge rien (voir <x-enfant.decor>). --}}
            <section class="flex flex-col gap-3" x-show="ecran === 'accueil'" aria-labelledby="univers">
                <h2 id="univers" class="etiquette">Change d’univers</h2>
                <div class="flex flex-wrap gap-3">
                    @foreach (\App\Support\Univers::cases() as $choix)
                        <button
                            type="button"
                            class="bouton"
                            :class="univers === '{{ $choix->value }}' && 'bouton--principal'"
                            :aria-pressed="univers === '{{ $choix->value }}'"
                            x-on:click="changerUnivers('{{ $choix->value }}')"
                        >{{ $choix->nom() }}</button>
                    @endforeach
                </div>
            </section>

            <footer class="text-sm opacity-80">
                Version de découverte : la vraie application garde le parcours de chaque enfant, ses révisions et un espace parent.
            </footer>
        </main>

        <x-enfant.decor />
    </body>
</html>
