@php
$libellesPrio = ['urgente' => 'Urgente', 'haute' => 'Haute', 'normale' => 'Normale', 'basse' => 'Basse'];
@endphp
<span class="kt-prio" data-prio="{{ $priorite }}" title="Priorité"><i class="bi bi-flag-fill" aria-hidden="true"></i>{{ $libellesPrio[$priorite] ?? ucfirst($priorite) }}</span>
