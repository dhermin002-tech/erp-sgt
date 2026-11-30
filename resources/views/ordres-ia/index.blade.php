@extends('layouts.app')
@section('title', 'Ordres IA')

@include('ordres-ia.styles')

@section('content')
<x-page-header titre="Ordres IA" icone="bi-inboxes" :ia="true"
    sous-titre="Consignes confiées aux agents IA depuis une tâche, avec leur suivi et leur compte rendu. Un ordre ne vaut jamais accord de mise en production." />

<form class="ordres-filtres" method="get" action="{{ route('ordres-ia.index') }}">
    <div class="ordres-champ-filtre">
        <label for="filtre-statut">Statut</label>
        <select name="statut" id="filtre-statut">
            <option value="">Tous les statuts</option>
            @foreach(\App\Models\OrdreIa::LIBELLES_STATUTS as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(($filtres['statut'] ?? '') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <div class="ordres-champ-filtre">
        <label for="filtre-cible">Cible</label>
        <select name="cible" id="filtre-cible">
            <option value="">Toutes les cibles</option>
            @foreach(\App\Models\OrdreIa::LIBELLES_CIBLES as $valeur => $libelle)
                <option value="{{ $valeur }}" @selected(($filtres['cible'] ?? '') === $valeur)>{{ $libelle }}</option>
            @endforeach
        </select>
    </div>
    <button class="ordres-bouton" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
    @if(!empty($filtres['statut']) || !empty($filtres['cible']))
        <a class="ordres-reinit" href="{{ route('ordres-ia.index') }}">Réinitialiser</a>
    @endif
</form>

<div class="ordres-liste">
    @forelse($ordres as $ordre)
        <article class="ordres-carte ordre-ligne">
            <span class="ordre-statut ordre-statut--{{ $ordre->statut }}">{{ $ordre->libelleStatut() }}</span>
            <div class="ordre-corps">
                <h2><a href="{{ route('ordres-ia.show', $ordre) }}">#{{ $ordre->id }} · {{ $ordre->tache->titre }}</a></h2>
                <p class="ordre-meta">
                    <span><i class="bi bi-cpu" aria-hidden="true"></i> {{ $ordre->libelleCible() }}</span>
                    <span><i class="bi bi-folder2" aria-hidden="true"></i> {{ $ordre->projet_dossier }}</span>
                    <span><i class="bi bi-person" aria-hidden="true"></i> {{ $ordre->emetteur?->nom_complet ?? 'Compte supprimé' }}</span>
                    <span><i class="bi bi-clock" aria-hidden="true"></i> {{ $ordre->created_at->timezone('Africa/Libreville')->format('d/m/Y H:i') }}</span>
                </p>
                @if($ordre->compte_rendu)
                    <p class="ordre-extrait">{{ \Illuminate\Support\Str::limit($ordre->compte_rendu, 160) }}</p>
                @endif
            </div>
        </article>
    @empty
        <x-etat-vide titre="Aucun ordre IA" icone="bi-inboxes"
            texte="Aucun ordre ne correspond à ces filtres. Pour confier une consigne à un agent, ouvrez une tâche et utilisez « Confier à un agent IA »."
            :action="route('taches.index')" action-libelle="Ouvrir les tâches" action-icone="bi-arrow-right" />
    @endforelse
</div>

{{ $ordres->links() }}
@endsection
