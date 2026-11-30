<?php

// PROJETS-001 (revue Le-Doyen-Design §2.1) — palette d'états UNIQUE.
// Chaque état est projeté sur les 5 jetons --st-* existants selon son sens :
// todo = pas commencé / sans suite · progress = en mouvement · wait = attend quelqu'un
// stop = bloqué, il faut agir · done = acquis. Le libellé est toujours écrit.
return [
    'tache' => [
        'nouveau'    => ['todo', 'Nouveau', null],
        'en_cours'   => ['progress', 'En cours', null],
        'en_attente' => ['wait', 'En attente', null],
        'en_arret'   => ['stop', 'En arrêt', null],
        'termine'    => ['done', 'Terminé', null],
    ],
    'projet' => [
        'cadrage'  => ['todo', 'En cadrage', null],
        'en_cours' => ['progress', 'En cours', null],
        'suspendu' => ['wait', 'Suspendu', 'bi-pause-circle'],
        'livre'    => ['done', 'Livré', 'bi-check2-circle'],
        'clos'     => ['todo', 'Clos', 'bi-lock'],
    ],
    'sprint' => [
        'propose'  => ['wait', 'Proposé', 'bi-lightbulb'],
        'planifie' => ['todo', 'Planifié', null],
        'en_cours' => ['progress', 'En cours', null],
        'en_revue' => ['wait', 'En revue', null],
        'bloque'   => ['stop', 'Bloqué', 'bi-exclamation-octagon'],
        'valide'   => ['done', 'Validé', 'bi-check2-circle'],
    ],
    'reajustement' => [
        'propose' => ['wait', 'À décider', null],
        'accepte' => ['progress', 'Accepté', null],
        'integre' => ['done', 'Intégré', 'bi-check2-circle'],
        'refuse'  => ['todo', 'Refusé', 'bi-x-circle'],   // un refus n'est pas une alarme
    ],
    'sante' => [
        'ok'        => ['done', 'Dans les temps', null],
        'attention' => ['wait', 'À surveiller', null],
        'ko'        => ['stop', 'En retard', null],
    ],
];
