<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionAgent extends Model
{
    protected $table = 'sessions_agents';

    protected $fillable = [
        'user_id', 'projet', 'contexte',
        'demarree_a', 'terminee_a', 'statut', 'resume',
    ];

    protected function casts(): array
    {
        return [
            'demarree_a'  => 'datetime',
            'terminee_a'  => 'datetime',
            'resume'      => 'array',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }

    public function getDureeAttribute(): ?string
    {
        if (! $this->terminee_a) {
            return 'En cours';
        }
        // Carbon 3 renvoie un nombre décimal : arrondi à la minute, affiché « 2 min » ou « 16 h 42 ».
        $minutes = (int) round(abs($this->demarree_a->diffInMinutes($this->terminee_a)));
        if ($minutes < 60) {
            return max(1, $minutes) . ' min';
        }
        $heures = intdiv($minutes, 60);
        $reste = $minutes % 60;

        return $reste ? sprintf('%d h %02d', $heures, $reste) : "{$heures} h";
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }
}
