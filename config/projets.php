<?php

// RAPPORT-PROJETS-001 — regroupement des variantes du champ libre taches.projet.
// Clé d'un projet = libellé en majuscules, sans accents ni ponctuation
// (« ERP SUP'ISTEM » et « ERP-SUPISTEM » donnent ERPSUPISTEM).
// « fusions » rattache une clé à une autre quand l'écriture diffère vraiment.
return [
    'sans_projet' => 'SANSPROJET',

    // Relevé de la production le 30/11/2026 (champ projet et préfixes des titres).
    'fusions' => [
        'ERPSUP'              => 'ERPSUPISTEM',
        'ERPSUPMGT'           => 'ERPSUPISTEM',
        'ERPSUPMANAGEMENT'    => 'ERPSUPISTEM',
        'ERPPORTAILSUPMGT'    => 'ERPSUPISTEM',
        'PORTAILERPSUPMGT'    => 'ERPSUPISTEM',
        'ERPPORTAILSUPISTEM'  => 'ERPSUPISTEM',
        'PORTAILERPSUPISTEM'  => 'ERPSUPISTEM',
        'PORTAILSUP'          => 'PORTAILSUPISTEM',
        'PORTAILSUPMGT'       => 'PORTAILSUPISTEM',
        'MONESPACE'           => 'MONESPACESUP',
        'CHATXRAY'            => 'CHATXRAYPRO',
        'MULUNDUGA'           => 'MULUNDU',
        'ERPASSGSPRINT9'      => 'ERPASSG',
        'SGGRAPPORTSDEGARDECUMCCO' => 'ERPSGG',
        'UDBMULUNDU'          => 'MULUNDU',
        'SGTKAYTECH'          => 'SGT',
        'ERPKAYTECH'          => 'KAYTECH',
        'ASSGSITEWEBERP'      => 'ASSG',
        'CUMCCODPA'           => 'CUMCCO',
        'CUMCCOPLATEFORMEWEB' => 'CUMCCO',
        'KAYTECHNOLOGIE'      => 'KAYTECHCOM',
        'SUPMANAGEMENT'       => 'SUPISTEM',
        'PHARMACIELAMERIDIONALE' => 'PHARMACIE',
        'CLINICUNIONMEDICAL'  => 'OPENCLINIC',
        'AAUTOMARKETSITEWEB'  => 'AAUTOMARKET',
    ],

    // Libellés lisibles des projets (le code reste la clé).
    'libelles' => [
        'ERPSUPISTEM'     => "ERP Sup'ISTEM",
        'PORTAILSUPISTEM' => "Portail Sup'ISTEM",
        'SUPISTEM'        => "Sup'ISTEM",
        'MONESPACESUP'    => 'Mon Espace Sup',
        'CHATXRAYPRO'     => 'Chat X-RAY Pro',
        'ASSGGA'          => 'ASSG.ga (site)',
        'ERPASSG'         => 'ERP ASSG',
        'ERPSGG'          => 'ERP SGG CUMCCO',
        'SGT'             => 'SGT KayTech',
        'SGTCONNECT'      => 'SGT-Connect (mobile)',
        'KAYTECH'         => 'ERP KayTech',
        'KAYTECHCOM'      => 'Site KayTechnologie',
        'MULUNDU'         => 'Mulundu.ga',
        'AAUTOMARKET'     => 'A Auto Market',
        'OPENCLINIC'      => 'OpenClinic CUMCCO',
        'INFRAVPS'        => 'Infrastructure VPS',
        'KDB'             => 'Dashboard KDB',
        'SKILLS'          => 'Skills et agents',
        'PHARMACIE'       => 'Pharmacie La Méridionale',
        'SANSPROJET'      => 'Sans projet',
    ],

    // Préfixes de titre qui ne désignent pas un projet.
    'prefixes_ignores' => ['DONE', 'URGENT', 'BUG', 'FIX', 'TODO', 'WIP', 'QA-AUDIT', 'RAPPORTS', 'NOTE', 'IMPORTANT'],

    // Noms cités dans un titre sans préfixe (clé normalisée => libellé), du plus précis au plus large.
    'mots_cles' => [
        'CUMCCO' => 'CUMCCO',
        'CCPE'   => 'CCPE',
        'REFESEG'=> 'REFESEG',
        'YAMSSA' => 'YAMSSA',
        'MURIMA' => 'MURIMA',
        'SUPISTEM' => "SUP'ISTEM",
        'SUPMANAGEMENT' => "SUP'ISTEM",
    ],

    // Poids de chaque priorité dans l'avancement d'un projet.
    'poids' => ['urgente' => 4, 'haute' => 3, 'normale' => 2, 'basse' => 1],

    // Tâche non terminée sans activité depuis ce nombre de jours = « figée ».
    'jours_figee' => 30,

    'fuseau' => 'Africa/Libreville',

    'verdicts' => [
        'valide', 'corrections', 'refuse',
        'favorable', 'favorable_reserves', 'defavorable',
        'excellent', 'solide', 'fragile', 'a_reprendre',
    ],
    'gravites'  => ['P0', 'P1', 'P2', 'P3'],
    'origines'  => ['doyen', 'agent', 'manager', 'membre'],
    'decisions' => ['go', 'no_go', 'go_reserves', 'en_attente'],

    // PROJETS-001 (SGT #394) — valeurs contrôlées en VARCHAR (Rule::in), jamais en ENUM (revue BDD B4).
    'statuts' => [
        'cadrage'  => 'En cadrage',
        'en_cours' => 'En cours',
        'suspendu' => 'Suspendu',
        'livre'    => 'Livré',
        'clos'     => 'Clos',
    ],
    // Statuts d'un projet qui n'acceptent plus de nouvelle tâche, sauf par le manager (R2).
    'statuts_fermes' => ['suspendu', 'clos'],

    'statuts_sprint' => [
        'propose'  => 'Proposé',   // AUD-005 : plan déposé par le project-agent, à valider par le manager
        'planifie' => 'Planifié',
        'en_cours' => 'En cours',
        'en_revue' => 'En revue',
        'valide'   => 'Validé',
        'bloque'   => 'Bloqué',
    ],
    'origines_sprint' => ['conception' => 'Plan de conception', 'reajustement' => 'Réajustement'],

    'types_reajustement' => [
        'ajout'        => 'Ajout',
        'modification' => 'Modification',
        'report'       => 'Report',
        'retrait'      => 'Retrait',
    ],
    'statuts_reajustement' => [
        'propose' => 'Proposé',
        'accepte' => 'Accepté',
        'refuse'  => 'Refusé',
        'integre' => 'Intégré',
    ],
];
