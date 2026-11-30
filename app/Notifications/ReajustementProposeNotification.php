<?php

namespace App\Notifications;

use App\Models\Reajustement;
use App\Models\User;
use Illuminate\Notifications\Notification;

// PROJETS-001 (audit AUD-006) : le manager est prévenu de chaque réajustement à décider.
class ReajustementProposeNotification extends Notification
{
    public function __construct(private Reajustement $reajustement, private User $auteur) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $projet = $this->reajustement->projet;

        return [
            'type'      => 'reajustement',
            'reference' => $this->reajustement->reference,
            'message'   => "Réajustement {$this->reajustement->reference} à décider ({$projet->libelle}) : « {$this->reajustement->titre} », proposé par {$this->auteur->nom_complet}.",
            'url'       => route('projets.reajustements', [$projet, 'statut' => 'propose']),
        ];
    }
}
