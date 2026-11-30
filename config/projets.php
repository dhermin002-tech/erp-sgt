<?php

// RAPPORT-PROJETS-001 — regroupement des variantes du champ libre taches.projet.
// Clé d'un projet = libellé en majuscules, sans accents ni ponctuation
// (« ERP SUP'ISTEM » et « ERP-SUPISTEM » donnent ERPSUPISTEM).
// « fusions » rattache une clé à une autre quand l'écriture diffère vraiment.
return [
    'sans_projet' => 'SANSPROJET',

    'fusions' => [
        'ERPSUP'           => 'ERPSUPISTEM',
        'ERPSUPMGT'        => 'ERPSUPISTEM',
        'ERPSUPMANAGEMENT' => 'ERPSUPISTEM',
        'MONESPACE'        => 'MONESPACESUP',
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
];
