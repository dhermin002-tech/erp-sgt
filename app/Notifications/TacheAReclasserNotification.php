<?php

namespace App\Notifications;

use App\Models\Tache;
use App\Models\User;
use Illuminate\Notifications\Notification;

// PROJETS-001 : tâche créée depuis une ancienne version de l'application mobile, sans projet.
class TacheAReclasserNotification extends Notification
{
    public function __construct(private Tache $tache, private User $createur) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'     => 'a_reclasser',
            'tache_id' => $this->tache->id,
            'tache'    => $this->tache->titre,
            'createur' => $this->createur->nom_complet,
            'message'  => "La tâche « {$this->tache->titre} » de {$this->createur->nom_complet} n'a pas de projet : rattachez-la.",
            'url'      => route('projets.reclasser'),
        ];
    }
}
