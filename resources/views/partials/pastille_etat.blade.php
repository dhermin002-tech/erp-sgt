{{-- PROJETS-001 : pastille d'état unique. @include('partials.pastille_etat', ['domaine' => 'sprint', 'valeur' => $s->statut]) --}}
@php
    [$jeton, $texte, $icone] = config("etats.$domaine.$valeur", ['todo', $valeur, null]);
    $texte = $libelle ?? $texte;
@endphp
<span class="kt-status" data-st="{{ $jeton }}">
    @if($icone)<i class="bi {{ $icone }}" aria-hidden="true"></i>@else<span class="dot"></span>@endif{{ $texte }}
</span>
