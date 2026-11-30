@extends('layouts.app')
@section('title', 'Ordre IA #'.$ordre->id)

@include('ordres-ia.styles')

@section('content')
<x-page-header :titre="'Ordre IA n° ' . $ordre->id" icone="bi-inboxes" :ia="true"
    :retour="route('ordres-ia.index')" retour-libelle="Retour aux ordres IA"
    :sous-titre="$ordre->libelleStatut() . ' · ' . $ordre->libelleCible() . ' · ' . $ordre->projet_dossier" />

<div class="ordres-detail">
    <article class="ordres-carte">
        <h2><i class="bi bi-check2-square" aria-hidden="true"></i> Tâche</h2>
        <p><a href="{{ route('taches.show', $ordre->tache) }}">{{ $ordre->tache->titre }}</a></p>
        <dl class="ordre-infos">
            <div><dt>Statut</dt><dd><span class="ordre-statut ordre-statut--{{ $ordre->statut }}">{{ $ordre->libelleStatut() }}</span></dd></div>
            <div><dt>Émis par</dt><dd>{{ $ordre->emetteur?->nom_complet ?? 'Compte supprimé' }}, le {{ $ordre->created_at->timezone('Africa/Libreville')->format('d/m/Y à H:i') }}</dd></div>
            @if($ordre->pris_par_agent)
                <div><dt>Pris par</dt><dd>{{ $ordre->pris_par_agent }}, le {{ $ordre->pris_le?->timezone('Africa/Libreville')->format('d/m/Y à H:i') }}</dd></div>
            @endif
        </dl>
    </article>
    <section class="ordres-carte">
        <h2><i class="bi bi-chat-left-text" aria-hidden="true"></i> Consigne</h2>
        <p class="ordres-texte">{{ $ordre->consigne }}</p>
    </section>
    <section class="ordres-carte">
        <h2><i class="bi bi-journal-check" aria-hidden="true"></i> Compte rendu</h2>
        <p class="ordres-texte">{{ $ordre->compte_rendu ?: 'Aucun compte rendu disponible.' }}</p>
    </section>
</div>
@endsection
