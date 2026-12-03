<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Référentiel des projets. Depuis PROJETS-001 (SGT #394), toute tâche est rattachée par
// taches.projet_id ; le texte taches.projet n'est plus qu'un miroir du code (revue BDD B1).
class Projet extends Model
{
    use SoftDeletes;

    // Les champs de décision (statut) passent par des méthodes dédiées journalisées.
    protected $fillable = [
        'code', 'libelle', 'alias', 'ordre', 'client', 'objectif', 'description',
        'mode_gouvernance', 'chef_projet_id', 'date_debut', 'date_cible', 'date_livraison',
        'budget_fcfa', 'depot_git', 'url_production',
    ];

    protected function casts(): array
    {
        return [
            'alias' => 'array', 'actif' => 'boolean', 'technique' => 'boolean',
            'date_debut' => 'date', 'date_cible' => 'date', 'date_livraison' => 'date',
            'budget_fcfa' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // B6 : le code est la clé de route et figure dans les références RAJ — figé dès qu'il sert.
        static::updating(function (Projet $p) {
            if ($p->isDirty('code') && ($p->taches()->withTrashed()->exists() || $p->reajustements()->withTrashed()->exists())) {
                throw ValidationException::withMessages(['code' => 'Le code d’un projet qui porte des tâches ne peut plus être modifié.']);
            }
            // B12 : actif est dérivé du statut, une seule vérité.
            if ($p->isDirty('statut')) {
                $p->actif = $p->statut !== 'clos';
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $v) => self::cle($v));
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function taches()        { return $this->hasMany(Tache::class); }
    public function sprints()       { return $this->hasMany(Sprint::class)->orderBy('numero'); }
    public function reajustements() { return $this->hasMany(Reajustement::class)->orderByDesc('numero'); }
    public function evenements()    { return $this->hasMany(ProjetEvenement::class)->orderByDesc('id'); }
    public function chefProjet()    { return $this->belongsTo(User::class, 'chef_projet_id'); }
    public function revues()        { return $this->hasMany(RevueDoyen::class); }
    public function points()        { return $this->hasMany(PointAttention::class); }
    public function notes()         { return $this->hasMany(NoteProjet::class); }
    public function instantanes()   { return $this->hasMany(ProjetInstantane::class); }

    // ── Portées ───────────────────────────────────────────────────────────────

    public function scopeReels(Builder $q): Builder
    {
        return $q->where('technique', false);
    }

    /**
     * Projets visibles (revue sécurité S1/E1) : manager = tous ; sinon chef de projet ou
     * responsable d'au moins une tâche du projet. Être seulement créateur ne suffit pas.
     */
    public function scopeVisiblesPar(Builder $q, User $user): Builder
    {
        if ($user->voitToutesLesTaches()) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('chef_projet_id', $user->id)
            ->orWhereHas('taches', fn ($t) => $t->whereHas('responsables', fn ($r) => $r->where('users.id', $user->id))));
    }

    public function estMembre(User $user): bool
    {
        return $user->isManager() || $this->chef_projet_id === $user->id
            || $this->taches()->whereHas('responsables', fn ($r) => $r->where('users.id', $user->id))->exists();
    }

    /** R2 : un projet suspendu ou clos n'accepte plus de tâche, sauf par le manager. Le projet technique jamais (R1). */
    public function accepteNouvellesTaches(User $user): bool
    {
        if ($this->technique) {
            return false;
        }

        return $user->isManager() || ! in_array($this->statut, config('projets.statuts_fermes'), true);
    }

    public function libelleStatut(): string
    {
        return config("projets.statuts.{$this->statut}", $this->statut);
    }

    public static function sansProjet(): self
    {
        $projet = self::firstOrCreate(['code' => config('projets.sans_projet')], ['libelle' => 'Sans projet', 'ordre' => 999]);
        if (! $projet->technique) {
            $projet->forceFill(['technique' => true])->save();
        }

        return $projet;
    }

    // ── Normalisation des libellés libres (compatibilité, reprise) ───────────

    /** Clé canonique d'un libellé libre : majuscules, sans accents ni ponctuation, fusions appliquées. */
    public static function cle(?string $libelle): string
    {
        $cle = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii((string) $libelle)));
        if ($cle === '') {
            return config('projets.sans_projet');
        }

        return config("projets.fusions.$cle", $cle);
    }

    /**
     * Libellé de projet d'une tâche : le champ projet, sinon le préfixe du titre
     * (« [ERP SUP'MGT] … », « CCPE — … », « KayClone S2 — … »). Les numéros de ticket
     * (« [PERF-001] », « [DONE] ») ne sont pas des projets.
     */
    public static function libelleDe(?string $projet, ?string $titre): ?string
    {
        if (trim((string) $projet) !== '') {
            return $projet;
        }
        $titre = trim((string) $titre);
        if (preg_match('/^\[([^\]]{2,60})\]/u', $titre, $m)) {
            $candidat = trim(preg_split('/\s+[·|]\s+/u', $m[1])[0]);
        } elseif (preg_match('/^([\p{L}\p{N}.\'’_-]{2,30})(?:\s+S\d+)?\s+[—–]\s/u', $titre, $m)
            || preg_match('/^([\p{L}\p{N}][\p{L}\p{N} .\'’&_-]{1,39}?)\s*:\s/u', $titre, $m)) {
            $candidat = trim($m[1]);
        } else {
            $candidat = null;
        }
        if ($candidat !== null && (preg_match('/^[A-Z]+(?:-[A-Z0-9]+)*-[A-Z]?\d+$/', $candidat)
            || in_array(strtoupper($candidat), config('projets.prefixes_ignores'), true))) {
            $candidat = null;
        }
        if ($candidat === null) {
            // Dernier recours : un nom de client ou de projet cité dans le titre.
            $cle = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($titre))); // clé brute, sans fusion
            if (array_key_exists($cle, config('projets.fusions'))) {
                return $titre; // le titre entier est un nom de projet connu (« SGT KAYTECH »)
            }
            foreach (config('projets.mots_cles') as $mot => $libelle) {
                if (str_contains($cle, $mot)) {
                    return $libelle;
                }
            }
        }

        return $candidat;
    }

    /** Clé d'une tâche : son projet rattaché, sinon la déduction historique (reprise uniquement). */
    public static function cleTache(Tache $tache): string
    {
        if ($tache->projet_id && $tache->projetRattache) {
            return $tache->projetRattache->code;
        }

        return self::cle(self::libelleDe($tache->projet, $tache->titre));
    }

    /**
     * Projet existant pour une saisie libre (revue BDD B3) : code exact, clé normalisée,
     * libellé exact, puis alias. Jamais de création implicite (R1). Le projet technique est exclu.
     */
    public static function trouver(?string $saisie): ?self
    {
        $saisie = trim((string) $saisie);
        if ($saisie === '') {
            return null;
        }
        $reels = fn () => self::query()->where('technique', false);

        return $reels()->where('code', $saisie)->first()
            ?? $reels()->where('code', self::cle($saisie))->first()
            ?? $reels()->where('libelle', $saisie)->first()
            ?? $reels()->get()->first(fn (Projet $p) => in_array($saisie, $p->alias ?? [], true)
                || in_array(self::cle($saisie), array_map(fn ($a) => self::cle($a), $p->alias ?? []), true));
    }

    /** Création contrôlée (reprise, rapport historique). Hors reprise, la création passe par le menu Projets. */
    public static function synchroniser(?string $libelle): self
    {
        $code = self::cle($libelle);
        $joli = config("projets.libelles.$code");
        $projet = self::firstOrCreate(['code' => $code], ['libelle' => $joli ?? (trim((string) $libelle) ?: 'Sans projet')]);
        if ($joli && $projet->libelle !== $joli) {
            $projet->update(['libelle' => $joli]);
        }
        $projet->ajouterAlias($libelle);

        return $projet;
    }

    public function ajouterAlias(?string $libelle): void
    {
        $libelle = trim((string) $libelle);
        $alias = $this->alias ?? [];
        if ($libelle !== '' && ! in_array($libelle, $alias, true)) {
            $alias[] = $libelle;
            $this->update(['alias' => $alias]);
        }
    }

    /** Prochain numéro de sprint ou de réajustement, sous verrou de la ligne projet (B5). À appeler dans une transaction. */
    public function prochainNumero(string $modele): int
    {
        self::whereKey($this->id)->lockForUpdate()->first();

        return (int) $modele::withTrashed()->where('projet_id', $this->id)->max('numero') + 1;
    }
}
