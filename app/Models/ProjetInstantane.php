<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjetInstantane extends Model
{
    protected $table = 'projets_instantanes';

    public $timestamps = false;

    protected $fillable = [
        'projet_id', 'jour', 'avancement', 'nb_taches', 'nb_terminees',
        'nb_en_retard', 'nb_points_ouverts', 'nb_p0', 'calcule_le',
    ];

    protected function casts(): array
    {
        return ['jour' => 'date', 'calcule_le' => 'datetime'];
    }

    public function projet() { return $this->belongsTo(Projet::class); }
}
