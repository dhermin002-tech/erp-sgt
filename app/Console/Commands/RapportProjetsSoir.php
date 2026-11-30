<?php

namespace App\Console\Commands;

use App\Services\RapportProjetService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

// RAPPORT-PROJETS-001 — instantané quotidien de l'avancement et rapport d'évolution chiffré.
class RapportProjetsSoir extends Command
{
    protected $signature = 'sgt:rapport-projets-soir {--jour= : Date AAAA-MM-JJ (heure de Libreville), aujourd\'hui par défaut}';

    protected $description = "Enregistre l'instantané d'avancement de chaque projet et publie le rapport d'évolution du jour";

    public function handle(RapportProjetService $service): int
    {
        $jour = $this->option('jour')
            ? CarbonImmutable::parse($this->option('jour'), config('projets.fuseau'))
            : null;

        $bilan = $service->rapportDuSoir($jour);
        $this->info("Instantanés : {$bilan['instantanes']} · rapports d'évolution : {$bilan['syntheses']}");

        return self::SUCCESS;
    }
}
