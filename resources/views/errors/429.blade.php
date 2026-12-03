@extends(auth()->check() ? 'layouts.app' : 'errors::minimal')
@section('title', 'Trop de tentatives')
@section('code', '429')

@php
    $delai = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $retour = request()->routeIs('password.confirm.store')
        ? route('password.confirm')
        : (auth()->check() ? route('dashboard') : route('login'));
@endphp

@section('message')
<p>Trop de tentatives. Patientez avant de réessayer.</p>
@if ($delai > 0)
    <p>Délai avant une nouvelle tentative : {{ $delai }} s.</p>
@endif
<a href="{{ $retour }}" style="text-decoration:underline">Retour</a>
@endsection

@section('content')
<x-page-header :titre="'Trop de tentatives'" icone="bi-hourglass-split" />
@yield('message')
@endsection
