<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NoteProjet extends Model
{
    use SoftDeletes;

    protected $table = 'notes_projet';

    protected $fillable = ['projet_id', 'tache_id', 'auteur_id', 'contenu', 'epinglee'];

    protected function casts(): array
    {
        return ['epinglee' => 'boolean'];
    }

    public function projet() { return $this->belongsTo(Projet::class); }
    public function tache()  { return $this->belongsTo(Tache::class); }
    public function auteur() { return $this->belongsTo(User::class, 'auteur_id'); }
}
