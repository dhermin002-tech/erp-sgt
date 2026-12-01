<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TacheApiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'titre'         => $this->titre,
            'description'   => $this->description,
            'projet'        => $this->projet,
            // PROJETS-001 : rattachement réel (le texte « projet » ci-dessus est le code, miroir).
            'projet_id'     => $this->projet_id,
            'projet_libelle'=> $this->projetRattache && ! $this->projetRattache->technique ? $this->projetRattache->libelle : null,
            'a_reclasser'   => (bool) $this->projetRattache?->technique,
            'sprint_id'     => $this->sprint_id,
            'sprint'        => $this->whenLoaded('sprint', fn () => $this->sprint ? 'S' . $this->sprint->numero . ' · ' . $this->sprint->titre : null),
            'reajustement_id' => $this->reajustement_id,
            'statut'        => $this->statut,
            'est_provisoire'=> (bool) $this->est_provisoire, // SEC-R10-001
            'statut_libelle'=> \App\Models\Tache::libelleStatut($this->statut),
            'priorite'      => $this->priorite,
            'progression'   => $this->progression,
            'est_en_retard' => $this->estEnRetard(),
            'date_debut'    => $this->date_debut?->format('Y-m-d'),
            'date_echeance' => $this->date_echeance?->format('Y-m-d'),
            'archived_at'   => $this->archived_at?->toISOString(),
            'created_at'    => $this->created_at->toISOString(),
            'site'          => $this->whenLoaded('site', fn() => [
                'id'  => $this->site->id,
                'nom' => $this->site->nom,
            ]),
            'createur'      => $this->whenLoaded('createur', fn() => [
                'id'         => $this->createur->id,
                'nom_complet'=> $this->createur->nom_complet,
            ]),
            'responsables'  => $this->whenLoaded('responsables', fn() =>
                $this->responsables->map(fn($r) => [
                    'id'         => $r->id,
                    'nom_complet'=> $r->nom_complet,
                    'role'       => $r->role,
                ])
            ),
            'sous_taches_total'    => $this->whenCounted('sousTaches', default: $this->whenLoaded('sousTaches', fn () => $this->sousTaches->count())),
            'sous_taches_terminees'=> $this->whenCounted('sousTachesTerminees', default: $this->whenLoaded('sousTaches', fn () => $this->sousTaches->where('termine', true)->count())),
        ];
    }
}
