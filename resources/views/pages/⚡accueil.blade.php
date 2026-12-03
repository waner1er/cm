<?php

use App\Models\Child;
use App\Support\SessionEnfant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Accueil')] class extends Component
{
    #[Computed]
    public function enfant(): ?Child
    {
        return SessionEnfant::enfant(request());
    }

    public function changerDeProfil(): void
    {
        SessionEnfant::deconnecter();

        $this->redirectRoute('enfant.profils');
    }
};
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <span class="flex size-14 items-center justify-center rounded-full text-2xl font-bold text-white {{ $this->enfant?->couleurAvatar() }}">
                {{ $this->enfant?->initiale() }}
            </span>
            <h1 class="text-2xl font-bold">Bonjour {{ $this->enfant?->prenom }} !</h1>
        </div>

        <button type="button" wire:click="changerDeProfil" class="text-sm text-slate-600 underline">
            Changer de profil
        </button>
    </div>

    <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-slate-600">
        Les matières arrivent bientôt.
    </p>
</div>
