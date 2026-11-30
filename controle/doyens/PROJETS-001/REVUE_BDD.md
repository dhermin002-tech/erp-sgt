# REVUE BDD — PROJETS-001 (SGT #394) — Le-Doyen-BD-KT

**Date** : 30/11/2026 · **Objet** : schéma directeur V0, section 4 · **SGBD** : MySQL 8 (prod), SQLite :memory: (tests) · **Mode** : lecture seule, aucun fichier de code modifié.

## 1. Verdict

**SOUS RÉSERVE — 72/100.** Le découpage (projets / sprints / reajustements + FK sur taches) est juste, sobre et 3FN. Six corrections sont obligatoires avant L1 : miroir texte non réversible (prouvé), observateur qui crée des projets fantômes, ENUM fragiles sous SQLite, numérotation RAJ non protégée, cycle de FK sprints/reajustements, curseur `max(updated_at)` qui rate des changements.

Preuve (PHP Laragon, `config/projets.php`) : 8 libellés sur 20 ne redonnent pas leur code par `Projet::cle()` : ASSGGA (« ASSG.ga (site) » donne ASSGGASITE), ERPSGG, SGTCONNECT, KAYTECHCOM, OPENCLINIC, INFRAVPS, KDB, SKILLS. Si le miroir `taches.projet` reçoit le libellé, `TacheObserver` (ligne 21-22, `Projet::synchroniser`) crée à la prochaine sauvegarde un projet fantôme (ex. ASSGGASITE) et la tâche est reclassée à tort.

## 2. Corrections du modèle

| # | Prio | Élément | Correction |
|---|---|---|---|
| B1 | P0 | Miroir `taches.projet` | Alimenter avec `projets.code` (≤ 40, toujours réversible), **jamais le libellé** (120 car. > varchar(40), et 8 libellés non réversibles). |
| B2 | P0 | `TacheObserver::saved` | Supprimer l'appel à `Projet::synchroniser()` dès que `projet_id` existe : la source est `projet_id`, le texte est écrit **depuis** lui (R1 : aucune création implicite). |
| B3 | P0 | `Projet::trouver()` (résolution MCP/mobile) | Résoudre dans l'ordre : code exact, `cle()`, libellé exact, alias JSON ; sinon 422. Test : chaque libellé de `config/projets.libelles` se résout vers son code. |
| B4 | P0 | ENUM `statut`, `origine`, `type` (projets, sprints, reajustements) | `VARCHAR(20)` + `Rule::in(config('projets.*'))` + `CHECK` MySQL seulement (`if DB::getDriverName()==='mysql'`), comme `chk_revues_score`. Un ENUM Laravel devient CHECK sous SQLite : ajouter une valeur imposerait de reconstruire la table. |
| B5 | P0 | Numérotation RAJ / sprints | Dans **une transaction** : `Projet::whereKey($id)->lockForUpdate()->first()` puis `max(numero)+1` calculé **withTrashed** (un numéro supprimé ne se réutilise jamais) ; `UNIQUE(projet_id, numero)` reste le filet ; 1 nouvel essai sur violation 23000. |
| B6 | P0 | Référence imprimée | Stocker `reference VARCHAR(50) UNIQUE` (`RAJ-<CODE>-NNN`) figée à la création ; interdire le renommage de `projets.code` dès qu'une tâche y est rattachée (le code est la clé de route). |
| B7 | P1 | Cycle sprints <-> reajustements | Ordre : créer `reajustements` sans `sprint_id`, puis `sprints` (avec `reajustement_id`), puis ajouter `reajustements.sprint_id` dans une migration séparée. Tester `migrate:rollback` sous SQLite. |
| B8 | P1 | Cohérence sprint / projet (R3) | Contrôle applicatif obligatoire (`Rule::exists('sprints','id')->where('projet_id', …)`). Renfort recommandé : `UNIQUE(id, projet_id)` sur sprints et FK composite `(sprint_id, projet_id)` en **RESTRICT** (pas SET NULL : en MySQL, SET NULL sur FK composite tenterait de mettre `projet_id` à NULL). Idem `reajustement_id`. |
| B9 | P1 | ON DELETE | `taches.projet_id`, `sprints.projet_id`, `reajustements.projet_id` : RESTRICT (conforme). `sprint_id` / `reajustement_id` sur taches : SET NULL acceptable, mais les sprints sont en softDeletes : refuser côté application la suppression d'un sprint qui a des tâches. `propose_par` NOT NULL RESTRICT, `decide_par` / `valide_par` / `chef_projet_id` NULL RESTRICT (piste d'audit ; users est déjà en softDeletes). |
| B10 | P1 | Types | `numero` SMALLINT **UNSIGNED** ; `impact_delai_jours` SMALLINT signé, `impact_budget_fcfa` BIGINT signé (conforme, entiers FCFA, jamais FLOAT) ; `budget_fcfa` BIGINT UNSIGNED ; `score_qa` TINYINT UNSIGNED + CHECK ≤ 100 (MySQL) ; `mode_gouvernance` CHAR(1) + CHECK IN ('A','B') ; `verdict` VARCHAR(30) validé par `config('projets.verdicts')` ; dates prévues/réelles en DATE ; `valide_le`, `decide_le` en DATETIME stocké en UTC. |
| B11 | P1 | CHECK de cohérence (MySQL) | `date_fin_prevue >= date_debut_prevue`, `date_cible >= date_debut` ; `statut IN ('accepte','refuse','integre')` implique `decide_par` et `decide_le` non NULL. |
| B12 | P1 | `projets.actif` vs `statut` | Doublon : `actif` devient dérivé (`statut NOT IN ('clos')`) ou supprimé dans le lot de nettoyage ; ne pas laisser deux vérités. |
| B13 | P1 | SANSPROJET | Ajouter `technique BOOLEAN DEFAULT 0` (=1 pour SANSPROJET) au lieu de détourner `statut = cadrage` ; exclu des indicateurs, n'accepte de nouvelles tâches que pendant la transition (client sans projet), jamais de sprint ni de RAJ. |
| B14 | P1 | Journal R7 | Les colonnes `decide_par/le` ne gardent que la dernière décision. Ajouter `projets_evenements` (projet_id, objet_type, objet_id, action, auteur_id, motif, avant/après JSON, created_at), en ajout seul. |
| B15 | P2 | `sprints.score_qa` vs revues | Le score QA officiel reste sur le sprint ; les avis des doyens restent dans `revues_doyens`. Pas de recopie de scores de revue dans `sprints`. |

## 3. Questions ouvertes

**Q1 — Garder `taches.projet` en miroir ?** Oui, **une version** (jusqu'à ce que l'APK et la passerelle MCP envoient `projet_id` / `projet_code`), puis suppression dans un lot daté. Conditions : (a) valeur = `projets.code` (B1) ; (b) écrite uniquement par le modèle depuis `projet_id`, retirée de `$fillable` ; (c) une entrée texte n'est qu'une **saisie** résolue par `trouver()` vers `projet_id` ; (d) l'index `taches_projet_index` reste jusqu'à la suppression ; (e) `RapportAgent.projet` (observateur ligne 63) lit `projet->code`. La supprimer tout de suite casserait les clients mobiles/MCP déjà installés sans gain d'intégrité.

**Q2 — `revues_doyens.sprint_id` ou table dédiée ?** Étendre `revues_doyens` : même nature de donnée (auteur, verdict, score, décision du manager, empreinte d'import), déjà reliée aux points d'attention. Une table dédiée dupliquerait le schéma et l'import. Ajouter `sprint_id` NULL FK `sprints` **nullOnDelete** + index `(sprint_id, revue_le)` + contrôle « sprint du même projet » (B8). Le score QA d'un sprint reste dans `sprints.score_qa` (B15).

## 4. Reprise des données (sûre et rejouable)

Ordre des migrations (une par étape, chacune avec `down`) :
1. `projets` enrichi (+ `technique`, statut VARCHAR, softDeletes) ; `down` = dropColumn.
2. `reajustements` (sans sprint_id) -> 3. `sprints` -> 4. `reajustements.sprint_id` -> 5. `revues_doyens.sprint_id` -> 6. `projets_evenements`.
7. `taches` : `projet_id`, `sprint_id`, `reajustement_id` **NULLables** (SQLite n'accepte pas l'ajout d'une colonne NOT NULL sans défaut).
8. **Reprise** (migration de données) :
   - créer d'abord les projets manquants pour toutes les clés calculées (`firstOrCreate` sur code, libellé de `config('projets.libelles')`) : aucune FK orpheline ;
   - `UPDATE … WHERE projet_id IS NULL` par lots de 200 (`chunkById`) via `Projet::cleTache()` : **idempotent**, rejouable sans effet sur les lignes déjà reprises ;
   - désactiver l'observateur pendant la reprise (`Tache::withoutEvents` ou `DB::table`) et **ne pas toucher `updated_at`** (sinon le curseur mobile déclenche 382 rechargements et l'historique est faussé) ;
   - écrire la table de correspondance `reprise_projets_001` (tache_id, projet_texte_avant, code_calcule, repris_le) : preuve, contrôle avant/après, base du retour arrière ;
   - `down` : `UPDATE taches SET projet_id = NULL` (le texte d'origine n'a pas été modifié : retour sans perte).
9. **NOT NULL** : migration séparée, exécutée seulement si `SELECT COUNT(*) FROM taches WHERE projet_id IS NULL` = 0 (sinon exception explicite, inclut les tâches soft-deleted). `->change()` (rebuild SQLite géré par Laravel 13) ; `down` = `->nullable()->change()`.

Production : `mysqldump --single-transaction --routines` de la base SGT, vérifié par restauration sur une base jetable **avant** `migrate` ; annoncer l'environnement ; `migrate --pretend` relu ; requêtes de contrôle après : nombre de tâches par code = rapport actuel `/rapports/projets` (aucun changement visible), 0 NULL, 0 projet fantôme (`SELECT code FROM projets WHERE code NOT IN (config)` relu). Tests : `migrate:fresh` + `migrate:rollback` complets sous SQLite dans la CI.

## 5. Index

| Besoin | Index |
|---|---|
| Liste des projets | `projets(statut, ordre)` ; agrégats tâches : `taches(projet_id, statut, archived_at)` (couvre aussi la FK, éviter l'index simple en double) |
| Fiche : onglet Tâches par sprint | `taches(sprint_id, statut)` (couvre la FK) ; `taches(reajustement_id)` (FK) |
| Fiche : sprints / RAJ | `UNIQUE sprints(projet_id, numero)`, `sprints(projet_id, statut)` ; `UNIQUE reajustements(projet_id, numero)`, `reajustements(statut, projet_id)` (RAJ en attente, tous projets) |
| Évaluations | `revues_doyens(sprint_id, revue_le)` (existant : `projet_id, revue_le`) |
| Visibilité non-manager | `tache_user(user_id, tache_id)` : la PK `(tache_id, user_id)` ne sert pas une recherche par utilisateur |
| Curseur mobile | `max(updated_at)` seul est **insuffisant** : précision à la seconde (deux écritures dans la même seconde), désassignation (`tache_user`) et suppression définitive invisibles. Recommandé : table `synchro_versions(user_id PK, version BIGINT UNSIGNED, updated_at)`, `UPDATE … SET version = version + 1` par les observateurs pour les personnes concernées : lecture O(1) par clé primaire, exacte. À défaut : empreinte = hash(max(updated_at), count(*), max(id)) par table, avec index `taches(updated_at)`, `sous_taches(updated_at)`, `commentaires(updated_at)`. |

**Verdict Doyen-BD-KT : favorable avec réserves (72/100)** : le modèle est bon ; L1 peut démarrer dès que B1 à B6 sont intégrés au schéma directeur et que la reprise suit la section 4 (sauvegarde restaurée, colonnes NULL, reprise idempotente sans toucher updated_at, NOT NULL conditionnel).
