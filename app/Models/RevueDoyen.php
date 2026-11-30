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

    public const LIBELLES_DOYEN = [
        'le-doyen-kt' => 'Le-Doyen-KT', 'expert-kt' => 'Expert-KT', 'le-doyen-bd-kt' => 'Le-Doyen-BD-KT',
        'le-doyen-design' => 'Le-Doyen-Design', 'expert-cybersecurite-kt' => 'Expert Cybersécurité KT',
        'le-doyen-audit-controle-kt' => 'Le-Doyen-Audit', 'le-doyen-infratech-kt' => 'Le-Doyen-InfraTech',
        'doyen-controle-editorial-conformite' => 'Doyen Éditorial', 'expert-controle-editorial-conformite' => 'Expert Éditorial',
        'le-doyen-reseaux-batiments-kt' => 'Le-Doyen-Réseaux', 'le-doyen-com-market' => 'Le-Doyen-Com',
    ];

    public function libelleDoyen(): string
    {
        return self::LIBELLES_DOYEN[$this->doyen_code] ?? $this->doyen_code;
    }

    public function libelleDomaine(): string
    {
        return ['technique' => 'Technique', 'bdd' => 'Base de données', 'design' => 'Design', 'securite' => 'Sécurité',
            'audit' => 'Audit', 'editorial' => 'Éditorial', 'infrastructure' => 'Infrastructure'][$this->domaine] ?? ucfirst($this->domaine);
    }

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
