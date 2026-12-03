@extends(auth()->check() ? 'layouts.app' : 'errors.invite')
@section('title', 'Trop de tentatives')

@php
    $delai = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $retour = request()->routeIs('password.confirm.store')
        ? route('password.confirm')
        : (auth()->check() ? route('dashboard') : route('login'));
@endphp

@push('styles')
<style>
    .erreur-429 { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 1.75rem; max-width: 500px; width: 100%; }
    .erreur-carte .erreur-429 { border: 0; padding: 0; max-width: none; } /* invité : la carte du gabarit suffit */
    .erreur-429 p { margin: 0 0 .75rem; font-size: .95rem; color: #334155; }
    .erreur-429 .erreur-delai { font-weight: 600; color: #8B0000; }
    .erreur-429-retour {
        display: inline-flex; align-items: center; justify-content: center; min-height: 48px; min-width: 120px;
        margin-top: .5rem; padding: .55rem 1.25rem; border-radius: 7px; background: #8B0000; color: #fff;
        font: inherit; font-weight: 600; text-decoration: none;
    }
    .erreur-429-retour:hover, .erreur-429-retour:focus-visible { background: #6f0000; color: #fff; }
    .erreur-429-retour:focus-visible { outline: 3px solid #CC5500; outline-offset: 2px; }
</style>
@endpush

@section('carte')
<div class="erreur-429">
    <p>Trop de tentatives. Patientez avant de réessayer.</p>
    @if ($delai > 0)
        <p class="erreur-delai">Délai avant une nouvelle tentative&nbsp;: {{ $delai }}&nbsp;s.</p>
    @endif
    <a href="{{ $retour }}" class="erreur-429-retour">Retour</a>
</div>
@endsection

@section('content')
<x-page-header :titre="'Trop de tentatives'" icone="bi-hourglass-split" />
@yield('carte')
@endsection
