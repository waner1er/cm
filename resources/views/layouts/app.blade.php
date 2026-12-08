@php
    $univers = \App\Support\Univers::courant(request());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? config('app.name') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/hamster/favicon.png') }}">
        <link rel="preload" href="{{ asset('fonts/'.$univers->policeTexte()) }}" as="font" type="font/woff2" crossorigin>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    {{-- L'univers est posé sur <body> (et non <html>) : wire:navigate remplace le body, donc l'univers suit un changement de profil. --}}
    <body class="antialiased avec-decor" data-univers="{{ $univers->value }}">
        <main class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 py-6 md:px-10 md:py-10">
            {{ $slot }}
        </main>

        <x-enfant.decor :univers="$univers" />

        @livewireScripts
    </body>
</html>
