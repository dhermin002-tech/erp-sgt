# PROJETS-001 — Security Gate G2 (fin de sprint) — expert-cybersecurite-kt — 30/11/2026

> Avis consultatif. La décision GO / NO-GO appartient au manager du projet.
> Base : code non commité des worktrees `erp.sgt_projets001`, `sgt-mcp-server` (diff `feature/mcp-v2`), `sgt_mobile_projets001`. Lecture seule.
> Contrôles exécutés : `composer audit` (ERP) = **0 avis** ; `npm audit --omit=dev` (MCP) = 12 (1 critique, 9 hautes, 2 moyennes) ;
> PHPUnit ciblé sécurité (10 tests, 34 assertions) = vert ; sonde temporaire (hors dépôt, scratchpad) sur la fuite d'existence = **confirmée**.

## 1. Avis

**Favorable avec réserves — 81/100.** Aucun point critique. S2 levée, S1 levée en lecture, S3 levée partiellement.
Quatre corrections obligatoires avant la mise en production (C1 à C4), toutes de faible effort (< 1 j au total).

## 2. Réserves G1

| Réserve | État | Preuve |
|---|---|---|
| S1 — créateur seul rend le projet visible | **Levée en lecture**, résiduelle en écriture (C4) | `Projet.php:81-95` (chef + responsables), `RapportProjetService.php:100-103` et `:143-145`, `ProjetController.php:336-337` ; test `test_createur_seul_ne_rend_pas_le_projet_visible`. Mais `ProjetRapportController.php:102-107` et `Api/ProjetRapportApiController.php:134-135` gardent l'ancienne règle (tâches `visiblePar`, créateur inclus) pour **écrire** une note. |
| S2 — décision par un assistant IA du manager | **Levée** | Aucune route API de décision (`routes/api.php:163-167`) ; décisions dans le groupe web `auth` + `not-agent-account` (`routes/web.php:47`, `:89-112`) ; outils MCP lecture + proposition seulement (`sgt-mcp-server/src/tools.js` fin du diff) ; test `test_aucune_route_api_de_decision`. |
| S3 — throttle numérique à clé partagée | **Partielle** | Curseur sorti du groupe, limiteur nommé par utilisateur (`AppServiceProvider.php` `RateLimiter::for('synchro')`, `api.php:192`). Restent `throttle:60,1` (`api.php:35`) et `throttle:30,1` (`api.php:167` nouveau, `:172`) sur la même clé `sha1(user_id)` : chaque proposition compte deux fois, et le rechargement déclenché par le curseur (`invalidateQueries`) consomme le compteur général. |

## 3. Exigences E1-E7

| Exigence | État | Preuve / écart |
|---|---|---|
| E1 matrice des droits | Conforme | `exigerManager` sur create/store/edit/update/fusionner/sprints/décider/intégrer/reclasser (`ProjetController.php:82-321`) ; R8 `RattachementTache.php:69-72` ; agents IA = création + proposition, jamais décision (§8). |
| E1.2 refus identique non-membre / inconnu | **Non conforme → C1** | Voir §4. |
| E1.3 R2 projet suspendu/clos | Conforme pour les tâches | `Projet.php:98-105`, `RattachementTache.php:42-44` ; test suspendu. Écart mineur : la proposition API accepte un projet clos (R2) alors que le web la refuse (`ProjetController.php:358`). |
| E2 champs réservés | **Partielle → C3** | Budget, dépôt, motif de décision masqués (`show.blade.php:60-68`, `reajustements.blade.php:26,77,87`, `ProjetApiController.php:56,60`) ; onglet Évaluations 404 (`ProjetController.php:192`). Mais score et verdict de l'évaluation du sprint sont montrés au membre : `projets/sprints.blade.php:42` et `:74-84`, `Api/ProjetApiController.php:40`. Le §8 dit « revues : manager seul ». |
| E3 IDOR / validation | Conforme | `scopeBindings()` (`web.php:105-111`, test 404) ; `sprint()`/`reajustement()` du même projet, sprint non validé, réajustement accepté (`RattachementTache.php:118-142`) ; `$fillable` sans champs de décision (`Sprint.php:15`, `Reajustement.php:15`, `Projet.php:19-23`) ; verrou projet en 1re instruction (`Projet.php:228-233`) + unique + 2e essai ; reclassement ≤ 200 + une ligne de journal par tâche (`GestionProjets.php:324-350`) ; LIKE échappé (`ProjetController.php:303`). |
| E4 abilities API / MCP | Conforme | `ability:` sur chaque route (`api.php:164-167`) ; MCP : `lister_projets`, `lister_sprints`, `lister_reajustements`, `proposer_reajustement` seulement. |
| E5 curseur | Conforme | `ability:mobile` (`api.php:192`) ; HMAC clé APP_KEY tronqué à 16 hex (`SynchroMobile.php:74-79`) ; `private, no-store` (`ProjetApiController.php:86-87`) ; retrait d'affectation pris en compte (`Tache::affecter`) ; mobile : pause `Retry-After` sur 429 (`synchro.ts:46-49`). |
| E6 push `maj` | Sans objet (arbitrage §8.1) | Aucun envoi `maj` dans `app/` (recherche vide) ; mise à jour par interrogation au premier plan. |
| E7 journal | Conforme avec remarques | Ajout seul au niveau Eloquent (`ProjetEvenement.php:22-26`) ; canal, jeton, IP (`GestionProjets.php:354-367`) ; décisions uniques sous verrou + 409 (`:284-287`, `:215-217`). Remarques : `marquerIntegre` sans verrou (`:306-319`, double clic = 2 lignes) ; la fusion réécrit `projets_evenements.projet_id` en SQL direct (`:93`) — admissible, à documenter. |

## 4. Nouvelles constatations

**C1 — Fuite d'existence et du code d'un projet invisible (moyenne, E1.2/E2).** `RattachementTache.php:40` affiche `$projet->code` quand la saisie est un `projet_id` ; `:111-113` résout le préfixe du titre avant le contrôle de droit. Sonde (jeton `mobile`, compte non membre) :
- `projet_id` d'un projet existant → 422 « Projet « SECRETCLIENT » inconnu ou non accessible » ; `projet_id` 99999 → « Projet « 99999 » … ». **Énumération des identifiants = liste des codes de tous les projets (noms de clients).**
- titre `[SECRETCLIENT] X` → 422 ; titre `[INCONNUZZ] X` → 201 dans « Sans projet ». Oracle d'existence.
Même défaut sur le web (`POST /taches` avec `projet_id` forgé). Le test `test_non_membre_recoit_le_meme_422_qu_un_code_inconnu` ne compare ni le message ni la voie `projet_id`.

**C2 — S3 non terminée (faible, disponibilité mobile).** Voir §2.

**C3 — Évaluations de sprint visibles du membre (faible, E2).** Voir §3. Soit masquer, soit enregistrer une décision explicite du manager (« score de sprint visible de l'équipe »).

**C4 — Note de projet écrite par un non-membre (faible, S1 résiduelle).** Un créateur seul peut `POST /rapports/projets/{code}/notes` (web) ou `/api/v1/projets/{code}/notes` dans un projet qu'il ne voit pas ; la réponse 302/201 contre 404 est aussi un oracle d'existence.

Autres points (recommandés, non bloquants) :
- R1 `Api/ProjetApiController.php:68-77` : le non-manager peut fixer `impact_budget_fcfa` (le web l'efface, `ProjetController.php:263-265`) et proposer sur un projet clos.
- R2 `ProjetController.php:113` : `motif_statut` non validé (tableau → 500, longueur libre dans le journal). Ajouter `nullable|string|max:1000`.
- R3 `RattachementTache.php:66-72` : non-manager, `projet_id` d'un autre projet existant → 403, inconnu → 422 (oracle d'identifiant, sans code). Répondre 422 identique.
- R4 `GestionProjets.php:293-297` : `$raj->projet` (lecture non verrouillante) précède le verrou de `prochainNumero` ; instantané figé avant le verrou (REPEATABLE READ). Risque très faible (manager seul) ; charger le projet sous `lockForUpdate` en tête.
- R5 `SynchroMobile.php:42-47` (singleton) : si la transaction est annulée, `planifie` reste vrai dans un processus long (file d'attente) et plus aucune version n'est écrite. Remettre l'indicateur à zéro sur rollback ou ne pas mémoriser hors requête.
- R6 Liens `depot_git`/`url_production` : `url:https` validé (`ProjetController.php:386-387`), échappés, `rel="noopener"` présent ; ajouter `noreferrer` (adresse de l'ERP envoyée au dépôt).
- R7 MCP `npm audit` : 12 vulnérabilités dont `proxy-addr` (critique), `axios`, `@modelcontextprotocol/sdk`, `zod` (hautes). Le lot ne modifie pas `package-lock.json` : **transverse**, lot DEPS séparé à planifier avant le prochain déploiement du MCP.
- R8 Migration `2026_12_01_000004_reprise_projets_des_taches` : mysqldump préalable non automatisé ; à inscrire dans la procédure de déploiement.
- XSS : aucun `{!! !!}` dans les nouvelles vues ; client, motif, périmètre, titres échappés ; aucun champ libre injecté dans un script ou un attribut d'événement. CSRF : 15 formulaires POST, 15 `@csrf`.

## 5. Corrections obligatoires avant mise en production

| # | Fichier:ligne | Correction | Test à ajouter |
|---|---|---|---|
| C1 | `app/Services/RattachementTache.php:40` et `:102-116` | `projetDemande()` ne renvoie que les projets où `peutCreerDans()` est vrai (sinon `null`, donc même chemin qu'un inconnu, y compris le repli « Sans projet » de l'ancienne APK) ; `refuserProjet()` ne cite que la saisie brute (`projet` ou `projet_id`), jamais `$projet->code`. | `projet_id` existant invisible vs inexistant, et préfixe de titre : statut **et** message identiques (web + API). |
| C2 | `routes/api.php:35`, `:167`, `:172` | Limiteurs nommés à clé distincte (`api-v1`, `proposition`, `rapports`) par utilisateur ; plafond du groupe mesuré en recette avec le rechargement du curseur. | Deux comptes, même IP, aucun 429 croisé (test 22). |
| C3 | `resources/views/projets/sprints.blade.php:74-84`, `app/Http/Controllers/Api/ProjetApiController.php:40` | Score et verdict au manager seul, ou décision écrite du manager consignée dans SECURITY.md. | `assertDontSee` score pour le membre. |
| C4 | `app/Http/Controllers/ProjetRapportController.php:102-107`, `app/Http/Controllers/Api/ProjetRapportApiController.php:134-135` | Visibilité par `Projet::reels()->visiblesPar($user)` (agents IA : règle §8). | Créateur seul → 404 sur l'ajout de note. |

## 6. Couverture des 26 tests de la G1

- **Couverts (10)** : 4 (variante : aucune route API de décision), 5, 6, 11, 14, 15, 17, 19, 20, 21.
- **Partiels (11)** : 1 (modification de projet et API non testées), 3 (validation de sprint par non-manager), 7 (message et voie `projet_id` → C1), 8 (cas positif), 9 (API/MCP), 10 (dépôt, motif de décision), 12 (`update`), 13 (réajustement d'un autre projet), 18 (pas de concurrence), 25 (aucune route, contrôle Eloquent seul), 26 (motif et périmètre).
- **Manquants (3)** : 2 (agent IA ne crée ni projet ni sprint — couvert par `not-agent-account`, non testé), 16 (affectation de masse), 22 (throttle par utilisateur).
- **Sans objet (2)** : 23, 24 (pas de push `maj`, arbitrage §8.1).

## 7. Non vérifié / risque résiduel
Suite complète non relancée (consigne) ; comportement en 3G et plafond réel du limiteur ; serveur MCP en production ; APK finale. SECURITY.md et REVIEW.md non modifiés (lecture seule demandée) : à mettre à jour par le project-agent avec cet avis et la décision du manager.

*— Expert Cybersécurité KT*
