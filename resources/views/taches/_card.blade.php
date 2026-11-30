<div class="kt-task-row {{ $isMine ? 'mine' : '' }}" style="--rail-color: {{ $railVar[$tache->priorite] ?? 'var(--slate-300)' }}">
    <span class="rail"></span>
    <div class="content">
        <a href="{{ route('taches.show', $tache) }}" class="task-row-link">
            <div class="task-top">
                <div>
                    <div class="task-titre">{{ $tache->titre }}</div>
                    @if($tache->sousTaches->count() > 0)
                    <div class="task-sub">{{ $tache->sousTaches->where('termine',true)->count() }}/{{ $tache->sousTaches->count() }} sous-tâches terminées</div>
                    @endif
                </div>
                <div class="task-badges">
                    @if($tache->projetRattache && ! $tache->projetRattache->technique)
                    @php $pc = crc32($tache->projet); $ph = $pc % 360; @endphp
                    <span style="display:inline-flex;align-items:center;font-size:.62rem;font-weight:800;letter-spacing:.04em;padding:.18rem .5rem;border-radius:6px;background:hsl({{ $ph }},70%,94%);color:hsl({{ $ph }},65%,32%);border:1px solid hsl({{ $ph }},60%,85%)">{{ $tache->projetRattache->libelle }}</span>
                    @endif
                    @if($isMine)
                    <span class="badge-mine"><i class="bi bi-person" aria-hidden="true"></i> Moi</span>
                    @endif
                    @if($tache->estEnRetard())<span class="badge-retard"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> En retard</span>@endif
                    @include('partials.badge_statut', ['statut' => $tache->statut])
                    @include('partials.badge_priorite', ['priorite' => $tache->priorite])
                </div>
            </div>

            <div class="task-meta">
                @if($tache->site)
                <span class="meta-item kt-site"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $tache->site->nom }}</span>
                @endif
                @if($tache->date_echeance)
                <span class="meta-item echeance {{ $tache->estEnRetard() ? 'late' : '' }}">
                    <i class="bi bi-calendar3" aria-hidden="true"></i> {{ $tache->date_echeance->format('d/m/Y') }}
                </span>
                @endif
                <span class="meta-item kt-prog">
                    <span class="track"><span class="fill" style="width:{{ $tache->progression }}%"></span></span>
                    <span class="val">{{ $tache->progression }}%</span>
                </span>
                @if($tache->responsables->count())
                <span class="meta-item avatar-stack">
                    @foreach($tache->responsables->take(4) as $i => $r)
                    <span class="kt-avatar" style="background:{{ $r->couleur_avatar }}" title="{{ $r->prenom }} {{ $r->nom }}">{{ $initiales($r) }}</span>
                    @endforeach
                    @if($tache->responsables->count() > 4)
                    <span class="kt-avatar" style="background:var(--slate-400)">+{{ $tache->responsables->count() - 4 }}</span>
                    @endif
                </span>
                @endif

                {{-- Créateur : pastille sombre si agent IA, sinon mention discrète --}}
                @if($tache->createur)
                    @if($tache->createur->type_compte === 'agent_ia')
                    <span class="meta-item" title="Créé par {{ $tache->createur->nom_complet }}">
                        <span style="display:inline-flex;align-items:center;gap:.3rem;font-size:.68rem;font-weight:700;letter-spacing:.02em;padding:.18rem .55rem;border-radius:999px;background:#1E293B;color:#D6E0EE;border:1px solid #0E2350;white-space:nowrap">
                            <i class="bi bi-cpu" aria-hidden="true"></i> {{ $tache->createur->agent_code }}
                        </span>
                    </span>
                    @else
                    <span class="meta-item" style="color:var(--slate-400);font-size:.74rem" title="Créé par {{ $tache->createur->nom_complet }}">
                        <i class="bi bi-pencil" aria-hidden="true"></i> {{ $tache->createur->prenom }}
                    </span>
                    @endif
                @endif
            </div>
        </a>

        <div class="task-actions">
            <a href="{{ route('taches.show', $tache) }}" class="btn btn-ghost btn-sm">Voir</a>
            <a href="{{ route('taches.edit', $tache) }}" class="btn btn-ghost btn-sm">Éditer</a>
            @if(auth()->user()->isManager())
            <form method="POST" action="{{ route('taches.destroy', $tache) }}" onsubmit="return confirm('Supprimer cette tâche ?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">✕</button>
            </form>
            @endif
        </div>
    </div>
</div>
