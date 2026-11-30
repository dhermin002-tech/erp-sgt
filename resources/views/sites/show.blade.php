@extends('layouts.app')
@section('title',$site->nom)
@section('content')
<x-page-header :titre="$site->nom" icone="bi-geo-alt" :retour="route('sites.index')" retour-libelle="Retour aux sites"
    :sous-titre="$site->ville . ' · ' . $site->taches->count() . ' tâche' . ($site->taches->count() > 1 ? 's' : '') . ' associée' . ($site->taches->count() > 1 ? 's' : '')" />
@endsection
