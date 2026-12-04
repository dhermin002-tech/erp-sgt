# Verdict consolidé — CP-A4 (tâche SGT #400 SEC-R10-001) — 04/12/2026

**Commits contrôlés par les doyens** : ERP **4843c8d**, PWA **1942335**. Corrections faites après le contrôle et vérifiées par la session principale : ERP **ea27da8**, PWA **212d367**. Rien n'est poussé ni déployé, et aucun jeton n'est révoqué.
**Objet** : décisions du manager du 03/12 (R1 oui, R2 et R3 déléguées), puis réserves R4 à R7 et réserves mineures du CP-A3. Le correctif a été codé dans la session principale (skills laravel-php et expert-kt), sans Codex.

## Tableau des doyens

| Doyen | Verdict | Note | Fiabilité du rendu | Fichier |
|---|---|---|---|---|
| le-doyen-kt | Validé ✅ | 92/100 | Fiable ✅ : 68 tests ciblés relancés, sonde hors dépôt, recensement complet des routes d'écriture | doyens/CP-A4/le-doyen-kt.md |
| expert-cybersecurite-kt | Validé sous réserve ⚠️, G2 favorable avec réserves | 90/100 | Fiable ✅ : sondes du CP-A3 rejouées sur copie `git archive` ; ordre auto-adressé vérifié par la session principale (`OrdreIaController.php:38`, `OrdresIa.php:47`) | doyens/CP-A4/expert-cybersecurite-kt.md |
| le-doyen-audit-controle-kt | Validé sous réserve ⚠️ | 88/100 | Fiable ✅ : ERP 436/436 et PWA 73/73 relancés, 5 mutants sur 5 tués après correction de sa méthode | doyens/CP-A4/le-doyen-audit-controle-kt.md |
| le-doyen-design | Validé sous réserve ⚠️ (Solide) | 88/100 | Fiable ✅ | doyens/CP-A4/le-doyen-design.md |
| expert-controle-editorial-conformite | Validé ✅ | 97/100 | Fiable ✅ | doyens/CP-A4/expert-controle-editorial-conformite.md |

Rendus fiables : 5 sur 5. Domaines non contrôlés : aucun. Bloquants : aucun.

## Réserves importantes et suite donnée

| N° | Réserve | Source | Suite (session principale, 04/12) | Preuve |
|---|---|---|---|---|
| R1 | Un compte de service s'adresse un ordre sur une tâche humaine, puis écrit un commentaire avec `rendre-compte` (contournement de R3) | sécurité, audit I1 | ✅ Levée : la règle commune est appliquée à l'émission d'un ordre par un agent ; les ordres du manager restent exécutables | ea27da8 ; test `test_ordre_auto_adresse_refuse_sur_tache_humaine`, qui échoue sans la garde et passe avec |
| R2 | Bouton secondaire affiché au-dessus du bouton principal | design | ✅ Levée : « Rejouer l'action » est affiché en premier | 212d367 ; `captures/CP-A4/pwa-bandeau-confirmation-390.png` |
| R3 | Capture de la PWA indispensable avant la mise en production | design | ✅ Fournie : export web réel à 390 px, file préremplie, API simulée | `captures/CP-A4/pwa-bandeau-confirmation-390.png`, `capture-bandeau.cjs` |
| R4 | Modifications non commitées pendant le contrôle de l'audit | audit I2 | ✅ Commitées (ea27da8, 212d367) ; suite complète relancée : ERP 437/437 (1 994 assertions), PWA 75/75, tsc et lint réussis | `captures/CP-A4/phpunit-cp-a4.junit.xml` |

## Réserves mineures
- Traitée : le code 408 est désormais une erreur passagère, et l'action reste dans la file (212d367, test inclus).
- Traitée : la phrase du compte rendu sur `peutCloturer` est corrigée.
- Acceptées en l'état, sans effet sur le GO (détail dans CP-A4_RAPPORT.md) :
  - un agent peut créer une tâche dont les responsables sont humains, et supprimer son propre commentaire ;
  - `leverPoint` reste ouvert aux agents (points d'attention de projet) ;
  - un agent sans code compte comme exécutant ;
  - `--revoke` s'exécute sans confirmation interactive ;
  - une tâche dont le seul agent responsable est `codex` n'est plus modifiable par aucun agent (effet voulu de R2) ;
  - le verrou n'est pas posé sur l'archivage, la suppression, les commentaires et les rapports ;
  - la page 429 a des améliorations de forme possibles (titre redondant, logo) ;
  - le bandeau n'apparaît pas dans l'APK (point antérieur, en suivi) ;
  - le point A-1 du CADRAGE § 9 reste à reprendre à la prochaine révision.

## Verdict consolidé
**Validé sous réserve ⚠️ : 88/100** aux commits contrôlés (note la plus basse : audit et design ; aucun bloquant).
Les quatre réserves importantes ont été levées par ea27da8 et 212d367. Ces corrections sont petites, chacune a son test de non-régression, et la session principale les a vérifiées (le test échoue sans la garde, suites complètes réussies). Elles n'ont pas été soumises à un nouveau contrôle des doyens, conformément à la consigne du manager : un seul contrôle final.
Toutes les conditions du GO posées par le manager sont réunies (R1, R3, R4, R5, B3, puis R1 à R3 du 03/12).
Avis consultatif. La décision de GO ou de NO-GO pour le déploiement couplé de l'ERP et de la PWA appartient au manager.
