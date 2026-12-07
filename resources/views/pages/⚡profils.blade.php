<?php

use App\Models\Child;
use App\Models\User;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Qui es-tu ?')] class extends Component
{
    /** Essais de PIN autorisés avant blocage temporaire. */
    public const ESSAIS_MAX = 5;

    /** Durée du blocage, en secondes. */
    public const BLOCAGE_SECONDES = 60;

    #[Locked]
    public ?int $enfantId = null;

    public string $pin = '';

    public ?string $erreur = null;

    #[Computed]
    public function parent(): ?User
    {
        return AppareilDeConfiance::parent(request());
    }

    /**
     * @return Collection<int, Child>
     */
    #[Computed]
    public function enfants(): Collection
    {
        return $this->parent?->children()->orderBy('prenom')->get() ?? collect();
    }

    #[Computed]
    public function enfant(): ?Child
    {
        return $this->enfantId === null ? null : $this->enfants->firstWhere('id', $this->enfantId);
    }

    public function choisir(int $id): void
    {
        if ($this->enfants->firstWhere('id', $id) === null) {
            return;
        }

        $this->enfantId = $id;
        $this->pin = '';
        $this->erreur = null;
    }

    public function retour(): void
    {
        $this->reset('enfantId', 'pin', 'erreur');
    }

    public function taper(string $chiffre): void
    {
        if ($this->enfant === null || ! ctype_digit($chiffre) || strlen($chiffre) !== 1 || strlen($this->pin) >= 4) {
            return;
        }

        $this->erreur = null;
        $this->pin .= $chiffre;

        if (strlen($this->pin) === 4) {
            $this->verifier();
        }
    }

    public function effacer(): void
    {
        $this->pin = substr($this->pin, 0, -1);
    }

    public function verifier(): void
    {
        $enfant = $this->enfant;

        if ($enfant === null) {
            $this->retour();

            return;
        }

        $cle = 'pin:'.$enfant->id.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS_MAX)) {
            $this->pin = '';
            $this->erreur = 'Trop d’essais. Attends '.RateLimiter::availableIn($cle).' secondes avant de réessayer.';

            return;
        }

        if (! $enfant->verifierPin($this->pin)) {
            RateLimiter::hit($cle, self::BLOCAGE_SECONDES);
            $this->pin = '';
            $this->erreur = 'Ce n’est pas le bon code. Réessaie !';

            return;
        }

        RateLimiter::clear($cle);
        SessionEnfant::connecter($enfant);

        // Premier lancement : l'enfant choisit d'abord son univers.
        $this->redirectRoute($enfant->theme_slug === null ? 'enfant.univers' : 'enfant.accueil');
    }
};
?>

<div class="flex flex-col items-center gap-8">
    @if ($this->parent === null)
        <x-hamster-bulle humeur="attente" :attentif="false">
            Zzz… Je dors tant qu’un parent n’a pas allumé cet appareil.
        </x-hamster-bulle>

        <div class="cadre flex max-w-xl flex-col items-center gap-4 p-6 text-center md:p-8">
            <h1 class="text-3xl">Bienvenue !</h1>
            <p>Cet appareil n’est pas encore reconnu. Un parent doit s’y connecter une première fois.</p>
            <a href="{{ url('/parent/login') }}" class="bouton bouton--principal">Connexion parent</a>
        </div>
    @elseif ($this->enfant === null)
        <x-hamster-bulle :humeur="$this->enfants->isEmpty() ? 'reflexion' : 'neutre'">
            {{ $this->enfants->isEmpty() ? 'Il n’y a encore personne avec qui jouer…' : 'Coucou ! Qui vient travailler avec moi ?' }}
        </x-hamster-bulle>

        <h1 class="text-3xl md:text-4xl">Qui es-tu ?</h1>

        @if ($this->enfants->isEmpty())
            <p class="cadre max-w-xl p-6 text-center">
                Aucun profil pour l’instant. Un parent peut en créer un depuis
                <a href="{{ url('/parent') }}" class="underline">l’espace parent</a>.
            </p>
        @else
            <div class="flex flex-wrap justify-center gap-6">
                @foreach ($this->enfants as $profil)
                    <button
                        type="button"
                        wire:key="profil-{{ $profil->id }}"
                        wire:click="choisir({{ $profil->id }})"
                        class="cadre flex w-40 cursor-pointer flex-col items-center gap-3 p-5"
                    >
                        <span class="avatar-matiere size-20! text-2xl!" @if ($profil->codeAvatar()) data-matiere="{{ $profil->codeAvatar() }}" @endif aria-hidden="true">
                            {{ $profil->initiale() }}
                        </span>
                        <span class="text-lg font-bold">{{ $profil->prenom }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    @else
        <x-hamster-bulle :humeur="$erreur ? 'surprise' : 'neutre'" :attentif="false" wire:key="bulle-pin-{{ $erreur ? 'erreur' : 'ok' }}">
            {{ $erreur ? 'Oups ! Essaie encore, je cache mes yeux.' : 'Tape ton code secret, je cache mes yeux !' }}
        </x-hamster-bulle>

        <div class="flex flex-col items-center gap-5 text-center">
            <span class="avatar-matiere size-20! text-2xl!" @if ($this->enfant->codeAvatar()) data-matiere="{{ $this->enfant->codeAvatar() }}" @endif aria-hidden="true">
                {{ $this->enfant->initiale() }}
            </span>
            <h1 class="text-3xl">Salut {{ $this->enfant->prenom }} !</h1>
            <p>Tape ton code secret.</p>

            <div class="pin" role="img" aria-label="{{ strlen($pin) }} chiffre{{ strlen($pin) > 1 ? 's' : '' }} sur 4 saisi{{ strlen($pin) > 1 ? 's' : '' }}">
                @for ($i = 0; $i < 4; $i++)
                    <span class="pin-point" @if ($i < strlen($pin)) data-rempli @endif></span>
                @endfor
            </div>

            @if ($erreur)
                <p class="font-bold" role="alert">{{ $erreur }}</p>
            @endif

            <div class="pave" role="group" aria-label="Pavé numérique">
                @foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3'] as $chiffre)
                    <button type="button" wire:key="touche-{{ $chiffre }}" wire:click="taper('{{ $chiffre }}')" class="touche">{{ $chiffre }}</button>
                @endforeach
                <button type="button" wire:click="effacer" class="touche touche--effacer" aria-label="Effacer">
                    <svg aria-hidden="true" width="30" height="22" viewBox="0 0 30 22"><path d="M9 2 H27 V20 H9 L2 11 Z" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/><path d="M14 7 L21 15 M21 7 L14 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                </button>
                <button type="button" wire:click="taper('0')" class="touche">0</button>
                <button type="button" wire:click="retour" class="touche touche--effacer text-base!" aria-label="Retour au choix du profil">Retour</button>
            </div>
        </div>
    @endif
</div>
