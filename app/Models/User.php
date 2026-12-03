<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'username', 'nom', 'prenom', 'telephone', 'role', 'direction_ui', 'locale', 'password',
        'type_compte', 'agent_code', 'agent_couleur', 'last_seen_at',
    ];

    /** Ordre hiérarchique des grades humains (du plus haut au plus bas) */
    public const ORDRE_GRADE = [
        'manager'     => 1,
        'developpeur' => 2,
        'technicien'  => 3,
        'agent'       => 4,
        'stagiaire'   => 5,
    ];

    /** Ordre hiérarchique des agents IA par rôle métier */
    public const ORDRE_AGENTS = [
        'le-doyen-kt'     => 1,
        'expert-kt'       => 2,
        'project-agent'   => 3,
        'dev-agent'       => 4,
        'qa-agent'        => 5,
        'design-ui-agent' => 6,
        'audit-agent'     => 7,
    ];

    /** Rang hiérarchique (humain via grade, agent IA via rôle métier) */
    public function rangHierarchique(): int
    {
        if ($this->type_compte === 'agent_ia') {
            return self::ORDRE_AGENTS[$this->agent_code] ?? 99;
        }
        return self::ORDRE_GRADE[$this->role] ?? 99;
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'     => 'hashed',
            'last_seen_at' => 'datetime',
        ];
    }

    public function getNomCompletAttribute(): string
    {
        return trim("{$this->prenom} {$this->nom}");
    }

    public const LIBELLES_ROLE = [
        'manager' => 'Manager', 'technicien' => 'Technicien', 'agent' => 'Agent',
        'developpeur' => 'Développeur', 'stagiaire' => 'Stagiaire',
    ];

    /** Libellé affiché du rôle (accents compris). */
    public function libelleRole(): string
    {
        return self::LIBELLES_ROLE[$this->role] ?? ucfirst((string) $this->role);
    }

    public function isManager(): bool    { return $this->role === 'manager'; }
    public function isTechnicien(): bool  { return $this->role === 'technicien'; }
    public function isDeveloppeur(): bool { return $this->role === 'developpeur'; }
    public function isAgentIa(): bool     { return $this->type_compte === 'agent_ia'; }
    public function isHumain(): bool      { return $this->type_compte === 'humain'; }

    public const COMPTES_SERVICE_AGENTS = ['claude-compte1', 'claude-compte2', 'codex'];

    public function estCompteServiceAgent(): bool
    {
        return $this->isAgentIa() && in_array($this->agent_code, self::COMPTES_SERVICE_AGENTS, true)
            && ! $this->isManager();
    }

    public function voitToutesLesTaches(): bool
    {
        return $this->isManager() || $this->estCompteServiceAgent();
    }

    public function peutOrchestrer(): bool
    {
        return $this->isManager() || $this->estCompteServiceAgent();
    }

    public function peutCloturer(Tache $tache): bool
    {
        return $this->isManager() || ($this->estCompteServiceAgent()
            && $tache->responsables()->where('users.type_compte', 'agent_ia')->exists());
    }

    /** Couleur d'avatar unique par personne, identique sur toutes les pages (DESIGN-3011 N2). */
    public const PALETTE_AVATAR = ['#003366', '#CC5500', '#0E7490', '#8B0000', '#15885A'];

    public function getCouleurAvatarAttribute(): string
    {
        if ($this->agent_couleur) {
            return $this->agent_couleur;
        }
        return self::PALETTE_AVATAR[((int) $this->id) % count(self::PALETTE_AVATAR)];
    }

    /** Initiales d'avatar sur deux lettres (« HD »), identiques sur toutes les pages. */
    public function getInitialesAttribute(): string
    {
        $prenom = trim((string) $this->prenom);
        $nom = trim((string) $this->nom);
        if ($prenom !== '' && $nom !== '') {
            $initiales = mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1);
        } else {
            // Agent IA (prénom vide) ou nom seul : une lettre, comme sur les cartes de tâches
            $initiales = mb_substr($prenom . $nom ?: (string) $this->agent_code ?: '?', 0, 1);
        }

        return mb_strtoupper($initiales);
    }

    public function getBadgeAvatarHtmlAttribute(): string
    {
        if ($this->isAgentIa()) {
            $couleur = $this->agent_couleur ?? '#64748B';
            $initiale = strtoupper(substr($this->agent_code ?? 'A', 0, 2));
            return "<span class=\"agent-badge\" style=\"background:{$couleur}\" title=\"{$this->nom_complet}\">{$initiale}</span>";
        }
        $initiales = strtoupper(substr($this->prenom ?? '', 0, 1) . substr($this->nom ?? '', 0, 1));
        return "<span class=\"avatar-initiales\" title=\"{$this->nom_complet}\">{$initiales}</span>";
    }

    public function canAccessTache(Tache $tache): bool
    {
        if ($this->voitToutesLesTaches()) {
            return true;
        }
        return $tache->createur_id === $this->id
            || $tache->responsables()->where('users.id', $this->id)->exists();
    }

    public function tachesCreees()
    {
        return $this->hasMany(Tache::class, 'createur_id');
    }

    public function taches()
    {
        return $this->belongsToMany(Tache::class, 'tache_user');
    }

    public function commentaires()
    {
        return $this->hasMany(Commentaire::class);
    }

    public function rapportsAgents()
    {
        return $this->hasMany(RapportAgent::class);
    }

    public function sessionsAgents()
    {
        return $this->hasMany(SessionAgent::class);
    }

    public function sessionActive(): ?SessionAgent
    {
        return $this->sessionsAgents()->where('statut', 'en_cours')->latest()->first();
    }
}
