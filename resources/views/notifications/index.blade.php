@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
<x-page-header titre="Mes notifications" icone="bi-bell">
    <x-slot:actions>
        <form method="POST" action="{{ route('notifications.tout-lire') }}">
            @csrf @method('PATCH')
            <button type="submit" class="sgt-btn-ph secondaire"><i class="bi bi-check2-all" aria-hidden="true"></i> Tout marquer comme lu</button>
        </form>
    </x-slot:actions>
</x-page-header>

<div style="background:var(--white);border-radius:12px;border:1px solid var(--slate-200);overflow:hidden">
    @forelse($notifications as $notif)
    @php $data = $notif->data; $lue = ! is_null($notif->read_at); @endphp
    <div style="display:flex;gap:.75rem;padding:1rem 1.25rem;border-bottom:1px solid var(--slate-100);background:{{ $lue ? '#fff' : 'var(--slate-50)' }};align-items:flex-start">
        <div style="width:36px;height:36px;border-radius:50%;background:{{ ($data['type'] ?? '') === 'assignation' ? 'var(--kt-navy)' : '#2563EB' }};color:#fff;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0">
            <i class="bi {{ ($data['type'] ?? '') === 'assignation' ? 'bi-person-plus' : (($data['type'] ?? '') === 'creation' ? (!empty($data['par_agent']) ? 'bi-cpu' : 'bi-plus-circle') : 'bi-arrow-repeat') }}" aria-hidden="true"></i>
        </div>
        <div style="flex:1">
            <div style="font-size:.875rem;color:var(--slate-700);font-weight:{{ $lue ? '400' : '600' }};line-height:1.5">
                {{ \App\Support\MessageNotification::texte($data['message'] ?? null) }}
            </div>
            <div style="display:flex;align-items:center;gap:.75rem;margin-top:.35rem">
                <span style="font-size:.75rem;color:var(--slate-400)">{{ $notif->created_at->diffForHumans() }}</span>
                @if(isset($data['url']))
                <a href="{{ $data['url'] }}" style="font-size:.75rem;color:var(--kt-navy);text-decoration:none;font-weight:600">Voir la tâche →</a>
                @endif
                @if(! $lue)
                <span style="background:var(--kt-navy);color:#fff;font-size:.65rem;font-weight:700;padding:.1rem .4rem;border-radius:999px">Nouveau</span>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div style="padding:1.25rem"><x-etat-vide titre="Aucune notification" icone="bi-bell" texte="Vous serez prévenu ici quand une tâche vous est confiée ou change de statut." /></div>
    @endforelse
</div>

@if($notifications->hasPages())
<div style="margin-top:1rem">{{ $notifications->links() }}</div>
@endif
@endsection
