@extends('layouts.app')
@section('title', 'Confirmer le mot de passe')

@section('content')
<x-page-header :titre="'Confirmer votre mot de passe'" icone="bi-shield-lock" />

<div style="background:var(--white);border-radius:12px;border:1px solid var(--slate-200);padding:1.75rem;max-width:500px;width:100%">
    <p style="font-size:.9rem;color:var(--slate-700);margin:0 0 1.25rem">
        Cette action porte sur une <strong>tâche provisoire</strong> (cas B) : clôture, archivage, suppression ou levée du marquage.
        Par sécurité, saisissez de nouveau votre mot de passe. La confirmation reste valable
        {{ intdiv(\App\Http\Middleware\ConfirmationProvisoire::DELAI_SECONDES, 60) }} minutes.
    </p>

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <div style="margin-bottom:1.25rem">
            <label for="password" style="display:block;font-size:.85rem;font-weight:600;color:var(--slate-700);margin-bottom:.35rem">Mot de passe *</label>
            <input type="password" id="password" name="password" required autofocus autocomplete="current-password"
                style="width:100%;padding:.55rem .875rem;border:1.5px solid {{ $errors->has('password') ? 'var(--kt-maroon)' : 'var(--slate-200)' }};border-radius:8px;font-size:16px;box-sizing:border-box">
            @error('password')<div style="color:var(--kt-maroon);font-size:.78rem;margin-top:.2rem">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex;gap:.75rem">
            <button type="submit" style="background:var(--kt-navy);color:#fff;padding:.55rem 1.1rem;border-radius:7px;border:none;font-size:.875rem;font-weight:600;cursor:pointer">Confirmer</button>
            <a href="{{ session('url.intended', route('taches.index')) }}" style="background:none;border:1px solid var(--slate-200);color:var(--slate-600);padding:.55rem 1.1rem;border-radius:7px;text-decoration:none;font-size:.875rem;font-weight:600">Annuler</a>
        </div>
    </form>
</div>
@endsection
