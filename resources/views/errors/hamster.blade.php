{{--
    Page d'erreur avec le hamster. Volontairement autonome (styles en ligne, image fixe, sans Vite ni JavaScript) :
    elle doit s'afficher même quand le reste de l'application est en panne.
    Variables : $titre, $message, $humeur (nom de la bande), $image (rang de l'image dans la bande, 0 à 11).
--}}
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $titre }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/hamster/favicon.png') }}">
        <style>
            body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f8fafc; color: #0f172a; font-family: ui-sans-serif, system-ui, sans-serif; }
            main { max-width: 28rem; padding: 2rem 1rem; text-align: center; }
            .hamster { width: 10rem; height: 10rem; margin: 0 auto; background-repeat: no-repeat; background-size: 1200% 100%; }
            h1 { font-size: 1.75rem; margin: 1rem 0 0.5rem; }
            p { color: #475569; font-size: 1.125rem; line-height: 1.5; }
            a { display: inline-block; margin-top: 1rem; padding: 0.75rem 1.5rem; border-radius: 0.75rem; background: #0284c7; color: #fff; font-weight: 600; text-decoration: none; }
        </style>
    </head>
    <body>
        <main>
            <div class="hamster" role="img" aria-label="Le hamster" style="background-image: url('{{ asset('images/hamster/'.$humeur.'.webp') }}'); background-position: {{ round($image / 11 * 100, 4) }}% 0"></div>
            <h1>{{ $titre }}</h1>
            <p>{{ $message }}</p>
            <a href="{{ url('/') }}">Retour à l’accueil</a>
        </main>
    </body>
</html>
