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

    /** Projet existant pour un libellé ou un code saisi, sinon null (jamais de création implicite). */
    public static function trouver(?string $libelle): ?self
    {
        return self::where('code', self::cle($libelle))->first();
    }

    /** Création contrôlée, réservée à la synchronisation depuis les tâches. */
    public static function synchroniser(?string $libelle): self
    {
        $code = self::cle($libelle);
        $projet = self::firstOrCreate(['code' => $code], ['libelle' => trim((string) $libelle) ?: 'Sans projet']);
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
