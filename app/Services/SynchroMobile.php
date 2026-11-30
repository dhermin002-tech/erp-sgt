<?php

namespace App\Services;

use App\Models\Projet;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// PROJETS-001 (SGT #394) — version de synchronisation par utilisateur (revues BDD et le-doyen-kt) :
// chaque écriture qui concerne quelqu'un augmente sa version ; le mobile compare un curseur opaque
// et recharge ses écrans quand il change. Voit aussi les suppressions et les retraits d'affectation.
class SynchroMobile
{
    /** @var array<int, true> identifiants à augmenter en fin de requête */
    private array $enAttente = [];

    /** Personnes qui voient une tâche : managers, créateur, responsables (+ anciens, passés en argument). */
    public function toucherTache(Tache $tache, array $autres = []): void
    {
        $ids = DB::table('tache_user')->where('tache_id', $tache->id)->pluck('user_id')->all();
        $ids[] = $tache->createur_id;
        $this->toucher(array_merge($ids, $autres, $this->managers()));
    }

    /** Membres d'un projet (chef + responsables de ses tâches) et managers. */
    public function toucherProjet(Projet $projet): void
    {
        $ids = DB::table('tache_user')->join('taches', 'taches.id', '=', 'tache_user.tache_id')
            ->where('taches.projet_id', $projet->id)->distinct()->pluck('tache_user.user_id')->all();
        $ids[] = $projet->chef_projet_id;
        $this->toucher(array_merge($ids, $this->managers()));
    }

    public function toucher(array $ids): void
    {
        foreach (array_filter($ids) as $id) {
            $this->enAttente[(int) $id] = true;
        }
        // Après validation de la transaction (E6) ; immédiat hors transaction. Les rappels
        // suivants trouvent la liste vide : aucun double comptage, rien de bloqué après un rollback.
        DB::afterCommit(fn () => $this->ecrire());
    }

    public function ecrire(): void
    {
        $ids = array_keys($this->enAttente);
        $this->enAttente = [];
        if (! $ids) {
            return;
        }
        $maintenant = now();
        $existants = DB::table('synchro_versions')->whereIn('user_id', $ids)->pluck('user_id')->all();
        if ($existants) {
            DB::table('synchro_versions')->whereIn('user_id', $existants)
                ->update(['version' => DB::raw('version + 1'), 'updated_at' => $maintenant]);
        }
        $nouveaux = array_diff($ids, $existants);
        if ($nouveaux) {
            $valides = User::withTrashed()->whereIn('id', $nouveaux)->pluck('id');
            DB::table('synchro_versions')->insertOrIgnore($valides->map(fn ($id) => [
                'user_id' => $id, 'version' => 1, 'updated_at' => $maintenant,
            ])->all());
        }
    }

    /** Curseur opaque (E5) : HMAC tronqué, aucune date ni détail. */
    public function curseur(User $user): string
    {
        $version = (int) DB::table('synchro_versions')->where('user_id', $user->id)->value('version');

        return substr(hash_hmac('sha256', $user->id . ':' . $version, (string) config('app.key')), 0, 16);
    }

    private function managers(): array
    {
        return User::where('role', 'manager')->pluck('id')->all();
    }
}
