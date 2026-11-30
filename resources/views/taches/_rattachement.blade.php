{{-- PROJETS-001 (SGT #394) : projet obligatoire (R1), sprint du même projet (R3), réajustement accepté (R4). --}}
@php
    $projetChoisi = (int) old('projet_id', $projetChoisi ?? null);
    $sprintChoisi = (int) old('sprint_id', $sprintChoisi ?? null);
@endphp
<div class="form-row">
    <div class="form-group">
        <label class="form-label" for="projet_id">Projet <span class="req">*</span></label>
        @if($projetVerrouille ?? false)
            <input type="hidden" name="projet_id" value="{{ $projetChoisi }}">
            <div class="form-control" style="background:var(--slate-50, #f8fafc)">{{ $projets->firstWhere('id', $projetChoisi)?->libelle ?? '—' }}</div>
            <small style="color:var(--slate-500)">Seul le manager peut changer le projet d’une tâche.</small>
        @else
            <select id="projet_id" name="projet_id" class="form-control @error('projet_id') is-invalid @enderror" required
                    data-sprints-cible="sprint_id">
                <option value="">— Choisir un projet —</option>
                @foreach($projets as $p)
                    <option value="{{ $p->id }}" @selected($projetChoisi === $p->id)>{{ $p->libelle }}</option>
                @endforeach
            </select>
            @error('projet_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @if($projets->isEmpty())
                <small style="color:var(--slate-500)">Aucun projet ne vous est encore ouvert : demandez au manager de vous rattacher à un projet.</small>
            @endif
        @endif
    </div>
    <div class="form-group">
        <label class="form-label" for="sprint_id">Sprint <span style="font-weight:400;color:var(--slate-500)">(facultatif)</span></label>
        @if(! empty($sprintVerrouille))
            <input type="hidden" name="sprint_id" value="{{ $sprintVerrouille->id }}">
            <div class="form-control" style="background:var(--slate-50, #f8fafc)">S{{ $sprintVerrouille->numero }} · {{ $sprintVerrouille->titre }}</div>
            <small style="color:var(--slate-500)">Sprint validé : la tâche n’en sort plus.</small>
        @else
        <select id="sprint_id" name="sprint_id" class="form-control @error('sprint_id') is-invalid @enderror">
            <option value="">— Hors sprint —</option>
            @foreach($sprints as $s)
                <option value="{{ $s->id }}" data-projet="{{ $s->projet_id }}" @selected($sprintChoisi === $s->id)
                        @if($projetChoisi && $projetChoisi !== $s->projet_id) hidden disabled @endif>
                    S{{ $s->numero }} · {{ $s->titre }}
                </option>
            @endforeach
        </select>
        @endif
        @error('sprint_id') <div class="invalid-feedback" style="display:block">{{ $message }}</div> @enderror
    </div>
</div>
@if(! empty($reajustementChoisi))
    <input type="hidden" name="reajustement_id" value="{{ $reajustementChoisi->id }}">
    <p style="font-size:.85rem;color:var(--slate-600);margin-top:-.25rem">
        <i class="bi bi-arrow-repeat"></i> Tâche issue du réajustement <strong>{{ $reajustementChoisi->reference }}</strong> : {{ $reajustementChoisi->titre }}
    </p>
@endif
@error('reajustement_id') <div class="invalid-feedback" style="display:block">{{ $message }}</div> @enderror

@push('scripts')
<script>
(() => {
    const projet = document.getElementById('projet_id');
    const sprint = document.getElementById('sprint_id');
    if (!projet || !sprint) return;
    projet.addEventListener('change', () => {
        for (const o of sprint.options) {
            if (!o.dataset.projet) continue;
            const autre = o.dataset.projet !== projet.value;
            o.hidden = autre; o.disabled = autre;
            if (autre && o.selected) sprint.value = '';
        }
    });
})();
</script>
@endpush
