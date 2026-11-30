<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PointAttention extends Model
{
    use SoftDeletes;

    protected $table = 'points_attention';

    protected $fillable = [
        'projet_id', 'tache_id', 'revue_id', 'gravite', 'libelle', 'detail', 'origine',
        'signale_par', 'statut', 'leve_le', 'leve_par', 'motif_levee',
    ];

    protected function casts(): array
    {
        return ['leve_le' => 'datetime'];
    }

    public function scopeOuverts($query)
    {
        return $query->where('statut', 'ouvert');
    }

    public function lever(User $par, ?string $motif): void
    {
        $this->update([
            'statut' => 'leve', 'leve_le' => now(), 'leve_par' => $par->id, 'motif_levee' => $motif,
        ]);
    }

    public function projet()    { return $this->belongsTo(Projet::class); }
    public function tache()     { return $this->belongsTo(Tache::class); }
    public function revue()     { return $this->belongsTo(RevueDoyen::class, 'revue_id'); }
    public function signaleur() { return $this->belongsTo(User::class, 'signale_par'); }
    public function leveur()    { return $this->belongsTo(User::class, 'leve_par'); }
}
