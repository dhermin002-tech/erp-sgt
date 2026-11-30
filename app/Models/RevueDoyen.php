<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RevueDoyen extends Model
{
    use SoftDeletes;

    protected $table = 'revues_doyens';

    protected $fillable = [
        'projet_id', 'tache_id', 'sprint_id', 'auteur_id', 'doyen_code', 'domaine', 'verdict', 'score',
        'points_valides', 'risques', 'corrections', 'contenu',
        'decision_manager', 'decision_le', 'source', 'empreinte', 'revue_le',
    ];

    protected function casts(): array
    {
        return ['score' => 'integer', 'decision_le' => 'datetime', 'revue_le' => 'datetime'];
    }

    public const LIBELLES_VERDICT = [
        'valide' => 'Validé', 'corrections' => 'Corrections demandées', 'refuse' => 'Refusé',
        'favorable' => 'Favorable', 'favorable_reserves' => 'Favorable avec réserves', 'defavorable' => 'Défavorable',
        'excellent' => 'Excellent', 'solide' => 'Solide', 'fragile' => 'Fragile', 'a_reprendre' => 'À reprendre',
    ];

    public const LIBELLES_DECISION = [
        'go' => 'GO', 'no_go' => 'NO-GO', 'go_reserves' => 'GO avec réserves', 'en_attente' => 'En attente',
    ];

    public function libelleVerdict(): string
    {
        return self::LIBELLES_VERDICT[$this->verdict] ?? $this->verdict;
    }

    /** ok / attention / ko selon le verdict. */
    public function tonVerdict(): string
    {
        return match ($this->verdict) {
            'valide', 'favorable', 'excellent', 'solide' => 'ok',
            'refuse', 'defavorable', 'a_reprendre'       => 'ko',
            default                                       => 'attention',
        };
    }

    public function projet() { return $this->belongsTo(Projet::class); }
    public function tache()  { return $this->belongsTo(Tache::class); }
    public function sprint() { return $this->belongsTo(Sprint::class); }
    public function auteur() { return $this->belongsTo(User::class, 'auteur_id'); }
}
