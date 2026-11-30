<?php

use App\Models\Projet;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// PROJETS-001 (SGT #394) — reprise : chaque tâche reçoit projet_id selon la règle déjà utilisée
// par le rapport par projet (Projet::cleTache), donc aucun changement visible.
// Revue BDD §4 : projets créés avant toute affectation, lots WHERE projet_id IS NULL (rejouable),
// sans observateur ni updated_at, table de correspondance pour la preuve et le retour arrière.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reprise_projets_001', function (Blueprint $table) {
            $table->unsignedBigInteger('tache_id')->primary();
            $table->string('projet_texte_avant', 255)->nullable();
            $table->string('code_calcule', 40);
            $table->timestamp('repris_le')->useCurrent();
        });

        $libelles = config('projets.libelles');
        $maintenant = now();
        $codes = [];

        DB::table('taches')->whereNull('projet_id')->orderBy('id')
            ->select(['id', 'projet', 'titre'])
            ->chunkById(200, function ($taches) use (&$codes, $libelles, $maintenant) {
                $lignes = [];
                foreach ($taches as $t) {
                    $libre = Projet::libelleDe($t->projet, $t->titre);
                    $code = Projet::cle($libre);
                    if (! isset($codes[$code])) {
                        $id = DB::table('projets')->where('code', $code)->value('id');
                        if (! $id) {
                            $id = DB::table('projets')->insertGetId([
                                'code' => $code,
                                'libelle' => $libelles[$code] ?? mb_substr(trim((string) $libre) ?: 'Sans projet', 0, 120),
                                'statut' => 'en_cours', 'actif' => true, 'ordre' => 0,
                                'technique' => $code === config('projets.sans_projet'),
                                'created_at' => $maintenant, 'updated_at' => $maintenant,
                            ]);
                        }
                        $codes[$code] = $id;
                    }
                    // Pas de updated_at : la reprise ne doit ni réveiller les mobiles ni fausser l'historique.
                    DB::table('taches')->where('id', $t->id)->whereNull('projet_id')
                        ->update(['projet_id' => $codes[$code], 'projet' => $code]);
                    $lignes[] = ['tache_id' => $t->id, 'projet_texte_avant' => $t->projet, 'code_calcule' => $code, 'repris_le' => $maintenant];
                }
                DB::table('reprise_projets_001')->insertOrIgnore($lignes);
            });

        // Les revues, points et notes du rapport par projet gardent leur projet_id : rien à reprendre.
    }

    public function down(): void
    {
        // Retour sans perte : le texte d'origine est dans reprise_projets_001.
        if (Schema::hasTable('reprise_projets_001')) {
            foreach (DB::table('reprise_projets_001')->get() as $r) {
                DB::table('taches')->where('id', $r->tache_id)
                    ->update(['projet_id' => null, 'projet' => $r->projet_texte_avant]);
            }
        }
        Schema::dropIfExists('reprise_projets_001');
    }
};
