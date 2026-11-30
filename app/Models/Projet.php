<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Référentiel des projets (RAPPORT-PROJETS-001). taches.projet reste un texte libre :
// ses variantes sont rattachées à un projet par Projet::cle().
class Projet extends Model
{
    protected $fillable = ['code', 'libelle', 'alias', 'actif', 'ordre'];

    protected function casts(): array
    {
        return ['alias' => 'array', 'actif' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $v) => self::cle($v));
    }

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

    public static function cleTache(Tache $tache): string
    {
        return self::cle(self::libelleDe($tache->projet, $tache->titre));
    }

    /** Projet existant pour un libellé ou un code saisi, sinon null (jamais de création implicite). */
    public static function trouver(?string $libelle): ?self
    {
        return self::where('code', self::cle($libelle))->first();
    }

    /** Création contrôlée, réservée à la synchronisation depuis les tâches. */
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

    public function revues()      { return $this->hasMany(RevueDoyen::class); }
    public function points()      { return $this->hasMany(PointAttention::class); }
    public function notes()       { return $this->hasMany(NoteProjet::class); }
    public function instantanes() { return $this->hasMany(ProjetInstantane::class); }
}
