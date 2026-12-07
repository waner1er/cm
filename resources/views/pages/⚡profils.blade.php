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

        $this->redirectRoute('enfant.accueil');
    }
};
?>

<div class="space-y-8">
    @if ($this->parent === null)
        <x-hamster-bulle humeur="attente" :attentif="false" class="justify-center">
            Zzz… Je dors tant qu’un parent n’a pas allumé cet appareil.
        </x-hamster-bulle>

        <div class="rounded-xl border border-slate-200 bg-white p-6 text-center">
            <h1 class="text-2xl font-bold">Bienvenue !</h1>
            <p class="mt-3 text-slate-600">
                Cet appareil n’est pas encore reconnu. Un parent doit s’y connecter une première fois.
            </p>
            <a href="{{ url('/parent/login') }}" class="mt-5 inline-block rounded-lg bg-slate-900 px-4 py-2 font-medium text-white">
                Connexion parent
            </a>
        </div>
    @elseif ($this->enfant === null)
        <x-hamster-bulle :humeur="$this->enfants->isEmpty() ? 'reflexion' : 'neutre'" class="justify-center">
            {{ $this->enfants->isEmpty() ? 'Il n’y a encore personne avec qui jouer…' : 'Coucou ! Qui vient travailler avec moi ?' }}
        </x-hamster-bulle>

        <h1 class="text-center text-3xl font-bold">Qui es-tu ?</h1>

        @if ($this->enfants->isEmpty())
            <p class="text-center text-slate-600">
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
                        class="flex w-32 flex-col items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 hover:border-slate-400"
                    >
                        <span class="flex size-20 items-center justify-center rounded-full text-3xl font-bold text-white {{ $profil->couleurAvatar() }}">
                            {{ $profil->initiale() }}
                        </span>
                        <span class="font-medium">{{ $profil->prenom }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    @else
        <x-hamster-bulle :humeur="$erreur ? 'surprise' : 'neutre'" :attentif="false" class="justify-center" wire:key="bulle-pin-{{ $erreur ? 'erreur' : 'ok' }}">
            {{ $erreur ? 'Oups ! Essaie encore, je cache mes yeux.' : 'Tape ton code secret, je cache mes yeux !' }}
        </x-hamster-bulle>

        <div class="mx-auto max-w-xs space-y-6 text-center">
            <span class="mx-auto flex size-20 items-center justify-center rounded-full text-3xl font-bold text-white {{ $this->enfant->couleurAvatar() }}">
                {{ $this->enfant->initiale() }}
            </span>
            <h1 class="text-2xl font-bold">Salut {{ $this->enfant->prenom }} !</h1>
            <p class="text-slate-600">Tape ton code secret.</p>

            <div class="flex justify-center gap-3" aria-label="Code saisi">
                @for ($i = 0; $i < 4; $i++)
                    <span class="size-4 rounded-full {{ $i < strlen($pin) ? 'bg-slate-900' : 'border-2 border-slate-300' }}"></span>
                @endfor
            </div>

            @if ($erreur)
                <p class="font-medium text-red-600" role="alert">{{ $erreur }}</p>
            @endif

            <div class="grid grid-cols-3 gap-3">
                @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $chiffre)
                    <button type="button" wire:key="touche-{{ $chiffre }}" wire:click="taper('{{ $chiffre }}')" class="rounded-xl border border-slate-200 bg-white py-4 text-2xl font-bold hover:bg-slate-100">
                        {{ $chiffre }}
                    </button>
                @endforeach
                <button type="button" wire:click="retour" class="rounded-xl py-4 text-sm text-slate-600 hover:bg-slate-100">
                    Retour
                </button>
                <button type="button" wire:click="taper('0')" class="rounded-xl border border-slate-200 bg-white py-4 text-2xl font-bold hover:bg-slate-100">
                    0
                </button>
                <button type="button" wire:click="effacer" class="rounded-xl py-4 text-sm text-slate-600 hover:bg-slate-100" aria-label="Effacer">
                    ⌫
                </button>
            </div>
        </div>
    @endif
</div>
