<?php

namespace App\Console\Commands;

use App\Models\Tache;
use App\Services\GardeCloture;
use App\Services\SynchroMobile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// SEC-R10-001 (SGT #400, contrôle T400 R1) — reprise des tâches qui portent déjà le marqueur
// [PROVISOIRE-CAS-B] / « STATUT : PROVISOIRE » avant la migration. Même détection que le crochet
// local et l'observateur (GardeCloture::porteMarqueur, en PHP), écriture sans toucher updated_at,
// version mobile augmentée (toucherTache), liste des id écrite dans un journal (plan de retour).
class MarquerProvisoires extends Command
{
    protected $signature = 'sgt:marquer-provisoires {--dry-run : Liste les tâches concernées sans rien modifier}';

    protected $description = 'Marque provisoires (cas B) les tâches ouvertes qui portent déjà le marqueur [PROVISOIRE-CAS-B]';

    public function handle(SynchroMobile $synchro): int
    {
        $simulation = (bool) $this->option('dry-run');
        $aMarquer = [];
        $aArbitrer = []; // terminées ou archivées : décisions passées, listées pour le manager, jamais modifiées

        Tache::query()->where('est_provisoire', false)->whereNull('provisoire_leve_le')
            ->orderBy('id')->select(['id', 'titre', 'description', 'statut', 'archived_at'])
            ->chunkById(200, function ($taches) use (&$aMarquer, &$aArbitrer) {
                foreach ($taches as $tache) {
                    if (! GardeCloture::porteMarqueur($tache->description, $tache->titre)) {
                        continue;
                    }
                    if ($tache->statut === 'termine' || $tache->archived_at !== null) {
                        $aArbitrer[] = $tache->id;
                    } else {
                        $aMarquer[] = $tache->id;
                    }
                }
            });

        if (! $simulation && $aMarquer) {
            DB::transaction(function () use ($aMarquer) {
                // Query Builder : ni observateur ni updated_at (la reprise ne pollue pas la synchronisation).
                DB::table('taches')->whereIn('id', $aMarquer)->where('est_provisoire', false)->update(['est_provisoire' => true]);
            });
            Tache::query()->whereIn('id', $aMarquer)->get()->each(fn (Tache $tache) => $synchro->toucherTache($tache));
        }

        $journal = $this->journaliser($simulation, $aMarquer, $aArbitrer);

        $this->info(($simulation ? '[SIMULATION] ' : '') . 'Tâches ' . ($simulation ? 'à marquer' : 'marquées') . ' : '
            . ($aMarquer ? implode(', ', $aMarquer) : 'aucune'));
        $this->line('Terminées ou archivées, non modifiées (arbitrage du manager) : ' . ($aArbitrer ? implode(', ', $aArbitrer) : 'aucune'));
        $this->line("Journal : {$journal}");

        return self::SUCCESS;
    }

    private function journaliser(bool $simulation, array $aMarquer, array $aArbitrer): string
    {
        $chemin = storage_path('logs/sgt-marquer-provisoires-' . now()->format('Ymd-His') . ($simulation ? '-simulation' : '') . '.log');
        $retour = $aMarquer ? 'UPDATE taches SET est_provisoire = 0 WHERE id IN (' . implode(', ', $aMarquer) . ');' : '-- rien à défaire';
        file_put_contents($chemin, implode(PHP_EOL, [
            'sgt:marquer-provisoires ' . ($simulation ? '--dry-run' : '(exécution réelle)') . ' — ' . now()->toIso8601String(),
            'marquees=' . implode(',', $aMarquer),
            'a_arbitrer=' . implode(',', $aArbitrer),
            'retour=' . ($simulation ? '-- simulation, rien à défaire' : $retour),
        ]) . PHP_EOL);

        return $chemin;
    }
}
