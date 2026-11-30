@props(['titre', 'sousTitre' => null, 'icone' => null, 'retour' => null, 'retourLibelle' => 'Retour', 'ia' => false])
{{-- En-tête de page unique du SGT (DESIGN-3011) --}}
<header {{ $attributes->merge(['class' => 'sgt-ph']) }}>
    <div class="sgt-ph-texte">
        @if($retour)
            <a href="{{ $retour }}" class="sgt-ph-retour"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ $retourLibelle }}</a>
        @endif
        <h1>
            @if($icone)<i class="bi {{ $icone }}" aria-hidden="true"></i>@endif
            <span>{{ $titre }}</span>
            @if($ia)<span class="sgt-chip-ia"><i class="bi bi-cpu" aria-hidden="true"></i> IA</span>@endif
        </h1>
        @if($sousTitre || isset($sous))
            <p class="sgt-ph-sous">{{ $sous ?? $sousTitre }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="sgt-ph-actions">{{ $actions }}</div>
    @endisset
</header>
