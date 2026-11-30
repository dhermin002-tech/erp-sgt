@props(['titre', 'texte' => null, 'icone' => 'bi-inbox', 'action' => null, 'actionLibelle' => null, 'actionIcone' => 'bi-plus-lg'])
{{-- État vide standard du SGT (DESIGN-3011) --}}
<div {{ $attributes->merge(['class' => 'sgt-vide']) }}>
    <span class="sgt-vide-icone" aria-hidden="true"><i class="bi {{ $icone }}"></i></span>
    <div class="sgt-vide-titre">{{ $titre }}</div>
    @if($texte)<p class="sgt-vide-texte">{{ $texte }}</p>@endif
    @if($action && $actionLibelle)
        <a href="{{ $action }}" class="sgt-vide-action"><i class="bi {{ $actionIcone }}" aria-hidden="true"></i> {{ $actionLibelle }}</a>
    @endif
</div>
