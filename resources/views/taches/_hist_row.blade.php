{{-- Partial : une ligne dans la vue Historique & Archives --}}
@php
    $isArchivee = (bool) $tache->archived_at;
    $couleur    = $couleurProjet ?? \App\Models\Tache::couleurProjet($tache->projet);
    $resps      = $tache->responsables->pluck('nom')->implode(', ') ?: '—';
@endphp
<div class="hist-row" style="--proj-color:{{ $couleur }}">
    <div class="hist-row-body">
        <div class="hist-row-title">{{ $tache->titre }}</div>
        <div class="hist-row-meta">
            @if($isArchivee)
                <span class="badge-archive"><i class="bi bi-archive" aria-hidden="true"></i> Archivée</span>
            @else
                <span class="badge-termine"><i class="bi bi-check-circle" aria-hidden="true"></i> Terminée</span>
            @endif
            @if($tache->projetRattache && ! $tache->projetRattache->technique)
            <span><i class="bi bi-folder2-open" aria-hidden="true"></i> {{ $tache->projetRattache->libelle }}</span>
            @endif
            <span><i class="bi bi-person" aria-hidden="true"></i> {{ $resps }}</span>
            <span><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $tache->updated_at?->format('d/m/Y') ?? '—' }}</span>
        </div>
    </div>
    <div class="hist-row-actions">
        <a href="{{ route('taches.show', $tache) }}" class="btn btn-sm btn-view">
            <i class="bi bi-eye"></i>
        </a>
        @if($isArchivee && auth()->user()->isManager())
        <form method="POST" action="{{ route('taches.restaurer', $tache) }}" style="display:inline">
            @csrf @method('PATCH')
            <button type="submit" class="btn btn-sm btn-restore" title="Restaurer">
                <i class="bi bi-arrow-counterclockwise"></i>
            </button>
        </form>
        @endif
    </div>
</div>
