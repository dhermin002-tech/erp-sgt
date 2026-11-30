# AUDIT — Suivi et échanges du SGT après PROJETS-001 (SGT #394)

**Auditeur** : le-doyen-audit-controle-kt (Expert-AUDIT-TECH-35), méthode AUDIT-6V, lecture seule · **Date** : 30/11/2026
**Avis consultatif** : le manager décide seul du GO / NO-GO.
**Code audité (commité)** : ERP `feature/projets-001` ec7de31 · MCP `feature/projets-001` fe8d61d · mobile `feature/projets-001` 4544f77.
**Entrées** : schéma directeur §8 V2 (R1-R11, arbitrages 1-8), revues BDD, architecture, design, G1, G2 (81/100).

## 1. Méthode et preuves

- Lecture des services, contrôleurs, observateur, migrations et vues du diff, ainsi que de `tools.js` (MCP), `synchro.ts`, `GestionTache.tsx` et `horsLigne.ts` (mobile).
- **Sonde d'audit** : 8 tests PHPUnit écrits **hors dépôt** (dossier temporaire, aucun fichier du projet modifié), exécutés sur ec7de31 avec `phpunit --filter`. Résultat : **8/8 OK, 24 assertions, code de sortie 0**. Chaque test prouve un comportement **constaté** (S1 à S8 ci-dessous).
  Un premier passage sur le code non commité donnait 7/8 : l'échec venait d'une erreur de la sonde (la factory remplit la description), pas du code. La sonde a été corrigée.
- Suites complètes non relancées (poste saturé). Résultats annoncés par l'exécutant : PHPUnit 269/269, Jest 41/41, MCP 29/29.
- Production non consultée : la volumétrie (≈ 382 tâches, 30 projets, 45 « Sans projet ») est **non mesurée** par l'auditeur.

## 2. Synthèse dirigeant

| Axe | Score /100 | En bref |
|---|---|---|
| A1 Traçabilité du suivi | **66** | R1 tenue à la création sur les 4 canaux. Mais le sprint d'une tâche change sans journal et sans contrôle, et l'archivage contourne R6. |
| A2 Échanges entre acteurs | **70** | Curseur mobile bien conçu. En revanche : réajustement proposé sans notification, archivage invisible au mobile, reclassement possible par jeton MCP. |
| A3 Reprise des données | **70** | Idempotente, sans `updated_at`, avec table de correspondance. Pas de répétition sur une copie de prod, `down` incomplet, relance impossible après un échec partiel. |
| A4 Gouvernance opérationnelle | **55** | Personne n'est désigné pour reclasser ou créer les sprints. Le project-agent n'a aucune voie pour alimenter les sprints, et le rapport du soir ignore sprints et réajustements. |
| **Global** (pondéré 35/25/20/20) | **66** | Ces scores sont une **appréciation d'auditeur**, pas une mesure. |

**Avis technique : NO-GO en l'état. GO conditionnel** une fois les 5 P1 du code corrigés et la reprise répétée sur une copie de prod (§6).
Aucun P0 : aucune perte de données immédiate n'a été constatée. Le « foutoir » est résolu **à la création** des tâches, pas encore **pendant leur vie** (sprint, archivage, reclassement).

## 3. Constats

### P1 — à corriger avant la mise en production

| ID | Constat (preuve) | Impact | Correction attendue |
|---|---|---|---|
| AUD-001 | **Archiver contourne R6.** Les tâches archivées sont exclues des tâches bloquantes (`GestionProjets.php:187`). Tout membre peut archiver une tâche **non terminée** : `Api/ArchivesApiController.php:34-38` et `TacheController.php:262-267` ne contrôlent pas le statut. Sonde S3 : le sprint est validé avec `validation_forcee = false`. | Un sprint est validé « propre » alors que du travail reste ouvert. Le journal du forçage est contourné. | Refuser l'archivage d'une tâche non terminée rattachée à un sprint (sauf manager, avec motif journalisé). Compter les tâches archivées non terminées dans `bloquantsValidation`. Ajouter un test. |
| AUD-002 | **Le sprint d'une tâche change sans journal ni contrôle.** `RattachementTache.php:76-77` accepte `sprint_id = null` de tout membre, et seul le changement de projet est journalisé (`TacheController.php:147`, `Api/TacheApiController.php:219`). Le formulaire web n'offre que les sprints non validés (`TacheController.php:198`, `_rattachement.blade.php:31`). **Modifier une tâche d'un sprint validé la retire donc du sprint.** Sondes S2 (web, manager) et S4 (API, membre). | Le contenu d'un sprint validé peut changer après validation. Des retraits de sprint ne laissent aucune trace. | Interdire tout changement de `sprint_id` quand l'ancien ou le nouveau sprint est validé. Journaliser `tache_sprint_change` (avant/après). Dans la vue, garder le sprint validé affiché et non modifiable. Ajouter deux tests. |
| AUD-003 | **Reclassement par un jeton MCP.** `RattachementTache.php:67-68` ne vérifie que `isManager()`. Le jeton `mcp:*` du manager change le projet d'une tâche (`Api/TacheApiController.php:213-221`) et l'outil l'annonce (`sgt-mcp-server/src/tools.js:459`). Sonde S5. Cela contredit l'arbitrage 6 du §8 (« reclasser = session web uniquement ») et l'exigence G1 E1.1. **La G2 a déclaré S2 levée sans tester ce chemin.** | Un assistant IA, exposé à l'injection de consignes, peut déplacer des tâches entre projets : on retrouve le « tout est confondu ». | Dans `pourModification`, exiger un canal humain (session web ou jeton `mobile`). Sinon renvoyer 403 avec un message explicite. Retirer `projet` de `mettre_a_jour_tache` ou le décrire « lecture seule ». Ajouter un test `mcp:*` → 403. |
| AUD-004 | **Un membre ne peut plus modifier ses tâches « Sans projet ».** Le formulaire renvoie le `projet_id` technique en champ caché (`_rattachement.blade.php:9-10`). `projetDemande` filtre sur `reels()` (`RattachementTache.php:104`), donc la saisie est refusée. Le message affiché est « Projet « 45 » inconnu » : c'est l'identifiant, pas le libellé. Sonde S1. | Les 45 tâches reprises dans « Sans projet » restent figées pour leurs responsables jusqu'au reclassement. Les membres perdent confiance dans l'outil. | Si `projet_id` est égal à l'actuel, ne rien résoudre et ne rien changer. Message d'erreur avec le libellé. Ajouter un test. |
| AUD-005 | **Le plan de conception ne peut pas être alimenté.** Les sprints se créent uniquement sur le web par le manager (`ProjetController.php` `storeSprint`). L'API ne fait que lire (`routes/api.php:163-167`), et le MCP propose seulement des réajustements. | Le project-agent ne peut pas transformer TASKS.md en sprints. Les ≈ 30 projets restent « Hors plan », et le menu Projets risque de rester vide. | **Décision du manager attendue** : soit un outil MCP `proposer_plan` (sprints à l'état « proposé », validés sur le web), soit une saisie manuelle planifiée (voir §5). |

### P2 — sous 7 à 30 jours

| ID | Constat (preuve) | Correction |
|---|---|---|
| AUD-006 | La proposition d'un réajustement ne notifie personne, alors que le message dit « Le manager en est informé » (`ProjetController.php:269`, `Api/ProjetApiController.php:85`). Il n'y a qu'un compteur dans la barre web (`AppServiceProvider.php:46`). Sonde S6 : 0 notification. | Notifier les managers humains (base + push), comme `notifierAReclasser`. |
| AUD-007 | L'archivage par l'API passe par le constructeur de requêtes, sans observateur (`Api/ArchivesApiController.php:37-38`) : le curseur n'augmente pas. Sonde S8. | `toucherTache()` après l'archivage. |
| AUD-008 | Le reclassement garde le réajustement d'un autre projet (`GestionProjets.php:344-345`). L'observateur ne remet à zéro que le sprint (`TacheObserver.php:25-29`). Sonde S7. Cela viole R4. | Remettre `reajustement_id` à null au changement de projet (dans l'observateur). |
| AUD-009 | Le journal est en ajout seul **au niveau ORM seulement** (`ProjetEvenement.php:24-25`). La fusion le réécrit directement (`GestionProjets.php:93`) : on perd le projet d'origine des événements. | Ne plus réécrire : journaliser `projet_fusionne` côté source et côté cible. En MySQL, ajouter des déclencheurs qui refusent UPDATE et DELETE sur `projets_evenements`. |
| AUD-010 | `SynchroMobile` est un *singleton* (`AppServiceProvider.php:35`) avec un drapeau `planifie` et `afterCommit` (`SynchroMobile.php:42`). Après un *rollback* dans le worker de file, le drapeau reste levé et plus rien n'est écrit. **Risque non mesuré.** | Déclarer `scoped()` au lieu de `singleton()`, ou remettre le drapeau à zéro au rollback. |
| AUD-011 | Reprise : `Schema::create` sans garde (`..._000004:17`), donc relance impossible après un échec partiel. `down` ne supprime pas les projets créés (`:59-69`). Aucune ligne de journal. La migration dépend de `config/projets.php` en vigueur le jour J. | Ajouter `hasTable`, tracer les projets créés (colonne `cree_par_reprise`), journaliser avec le canal `migration`. Répétition à blanc sur un dump de prod (§4). |
| AUD-012 | Le filet de l'observateur range en « Sans projet » sans prévenir personne (`TacheObserver.php:22-24`). Le passage de `projet_id` à NOT NULL, prévu par la revue BDD (étape 9), n'existe pas. | Notifier comme pour une APK ancienne. Migration NOT NULL conditionnelle au lot E. |
| AUD-013 | On n'est membre d'un projet qu'en étant chef ou responsable d'une de ses tâches (`Projet.php:91-94`). Un nouvel arrivant ne peut donc créer aucune tâche. | Le manager nomme un chef de projet, ou une liste de membres est ajoutée au lot E. |

### P3 — observations
Le journal `tache_deplacee` est écrit hors de la transaction de mise à jour (`Api/TacheApiController.php:217-221`). L'erreur MCP 403 reste opaque (`tools.js:6`, seuls les codes 422 et 409 sont détaillés). Un membre peut fixer `impact_budget_fcfa` par l'API, alors que le web le retire. Le libellé `tache_hors_plan` n'est jamais écrit. R5 ne s'applique pas à une tâche créée directement « en cours ». Sur mobile : une erreur de chargement des projets bloque la création sans message, et une file hors ligne bloquée en 5xx suspend le curseur sans rien signaler (`synchro.ts:76`). Le mot-clé `SUPISTEM` crée un doublon avec ERPSUPISTEM et PORTAILSUPISTEM : il faudra fusionner.

## 4. Reprise des données (axe A3)

**Points forts constatés** :
- traitement par lots `whereNull('projet_id')` : rejouable sur les lignes déjà reprises ;
- `DB::table` utilisé : pas d'observateur, pas de `updated_at`, donc les mobiles ne sont pas réveillés ;
- table `reprise_projets_001` avec le texte d'avant : base du retour arrière ;
- tâches supprimées incluses.

**Conditions avant la production**, toutes à faire sur une **copie restaurée** du dump :
1. `mysqldump --single-transaction --routines`, restauré puis vérifié.
2. `migrate --pretend` relu.
3. Requêtes de contrôle :
   - 0 `projet_id` NULL ;
   - tâches par code identiques au rapport actuel ;
   - liste des projets créés, relue par le manager pour repérer les **projets fantômes** issus de la règle « Préfixe : » (par exemple « Correction : … ») ;
   - nombre de tâches « Sans projet ».
4. Essai de `migrate:rollback --step=4` puis nouveau `migrate`.

Rien de tout cela n'est outillé dans le dépôt : `deploy-vps.sh:61` exécute seulement `migrate --force`.

## 5. Gouvernance : ce qui relève de l'organisation (axe A4)

| Besoin | Proposition (décision du manager) |
|---|---|
| Reclasser les 45 tâches « Sans projet » et fusionner les doublons | Le manager seul (R8, R11). Créneau dédié sous 72 h après la mise en production. Objectif : « Sans projet » = 0. Suivi par une tâche SGT. |
| Créer les sprints de conception | Le manager, sur la base de TASKS.md préparé par le project-agent. Priorité aux projets actifs (Sup'ISTEM, SGT, CCPE). Voir AUD-005. |
| Réajustements | Proposés par les membres et les agents (MCP). Décision du manager **sous 48 h** : délai à notifier (AUD-006) et à surveiller. |
| Évaluation des sprints | Revue du doyen du domaine, puis validation par le manager. Tout forçage doit avoir un motif. |
| Rapport du soir | Ajouter : sprints en cours ou en retard, réajustements en attente, nombre « à reclasser » et « hors plan ». Aujourd'hui, `RapportProjetService::rapportDuSoir` ignore tout cela. |
| Mobile | Diffuser la nouvelle APK (signature par le manager). Tant que l'ancienne APK circule, chaque tâche créée tombe dans « Sans projet » : surveiller le compteur. |

## 6. Plan de correction priorisé

| Ordre | Constat | Responsable proposé | Effort estimé |
|---|---|---|---|
| 1 | AUD-003 (canal humain pour reclasser) + test | dev-agent, contrôle expert-cybersecurite-kt | 0,5 j |
| 2 | AUD-001, AUD-002 (sprint figé, archivage, journal) + tests | dev-agent | 1 j |
| 3 | AUD-004 (Sans projet modifiable) + test | dev-agent | 0,25 j |
| 4 | Répétition de la reprise (§4) | db-agent + manager (lecture de la liste des projets créés) | 0,5 j |
| 5 | AUD-005 : décision du manager, puis outil ou procédure | manager / project-agent | 0,5 à 1 j |
| 6 | AUD-006 à AUD-013 | dev-agent | 1,5 j |
| 7 | Contre-vérification : rejouer la sonde S1-S8, qui doit échouer sur chaque défaut corrigé | le-doyen-audit-controle-kt | 0,25 j |

**Coût du risque en FCFA** : **non chiffré**. Il manque les données client (coût journalier du manager et des membres, valeur d'un sprint facturable). Formule proposée : jours de reclassement manuel × coût journalier, plus le coût d'un litige client sur un sprint déclaré validé à tort (AUD-001, AUD-002).

**Risque résiduel après correction** : faible sur la traçabilité. Moyen sur la gouvernance tant que le §5 n'est pas tenu (ce risque relève de l'organisation, pas du code).

Mon verdict d'Expert-AUDIT-TECH-35 : la fondation est saine (R1 tenue à la création, journal, curseur, reprise rejouable), mais le suivi peut encore être réécrit pendant la vie des tâches. Je recommande un NO-GO technique en l'état, et un GO après correction des 5 P1 et une reprise répétée sur une copie de prod. Ces corrections représentent environ 3 jours de travail. Décision au manager.
