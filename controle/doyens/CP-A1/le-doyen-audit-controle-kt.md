# le-doyen-audit-controle-kt — CP-A1 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 82/100

Objet : SGT #400 SEC-R10-001, CP-A1. ERP `fix/sec-r10-cloture-agents` 9738ba0..30e4b64 (68c8312, 85620d6, 30e4b64) ; passerelle `fix/sec-r10-erreur-403` c4b6f6b.
Méthode : lecture seule du code, suites relancées par moi, sonde indépendante hors dépôt (5 cas), aucun `.env` lu, aucun secret affiché, aucune action en production.

## Tests relancés (preuves datées du 03/12/2026)

| Suite | Commande | Résultat | Code de sortie |
|---|---|---|---|
| ERP complète | `APP_KEY=<clé éphémère> php-8.4.28 vendor/bin/phpunit` (worktree, phpunit.xml : SQLite mémoire) | **416 tests, 416 réussis, 1844 assertions**, 386 s | **0** (lu sur phpunit lui-même, pas sur un tube) |
| ERP complète, 2e passage | idem + `--log-junit` (preuve brute, scratchpad) | **416 tests, 1844 assertions, errors=0, failures=0, skipped=0**, 572 s ; ConfirmationProvisoireTest 24, JetonsAgentsTest 8, UsagesMcpAgentTest 58, ClotureProvisoireTest 36, tous à 0 échec | **0** |
| Passerelle MCP | `node --test` dans `sgt-mcp-server`, branche `fix/sec-r10-erreur-403` déjà active (aucun changement de branche, aucun worktree nécessaire) | **34 tests, 34 réussis, 0 échec** | **0** |
| Sonde d'audit | `SondeCpA1Test.php` (scratchpad, lancée par chemin) | 5/5 exécutés, comportements relevés ci-dessous | 0 |

Les passages intermédiaires en échec cités par le rapport (R7 340/342, D2 59/60) sont **résolus** : la suite complète passe à l'identique (416/1844) dans mon passage indépendant.

## 🔴 Bloquants
Aucun.

## 🟡 Importants

**I1 — R7 contourné par « l'ordre inversé » sur le canal humain : une tâche devient provisoire ET terminée sans confirmation du mot de passe.**
- Preuve (sonde S1, web) : manager en session, tâche ordinaire `en_cours`, `PUT /taches/{id}` avec `description = "[PROVISOIRE-CAS-B] …"` et `statut = termine`, **sans** `auth.password_confirmed_at` → `302` vers `/taches/1` (pas vers `password.confirm`), en base : `statut=termine`, `est_provisoire=true`.
- Preuve (sonde S2, PWA) : même requête en `PATCH /api/v1/taches/{id}` (session + Origin) → `200`, `statut=termine`, `est_provisoire=true` (pas de 423).
- Cause : `app/Http/Middleware/ConfirmationProvisoire.php:95-97`. Pour une tâche existante non provisoire, `actionSensible()` renvoie `false` sans examiner le marqueur ou `provisoire=true` envoyés dans la requête. La création est couverte (l. 91-93), la modification ne l'est pas. Un agent qui pilote le navigateur du manager (le scénario même de R7) obtient donc, en 2 requêtes, ce que la consigne lui refuse en 1 (§ 4.1.6 : « à la création : `statut = termine` avec marqueur »).
- Correction exacte : dans `actionSensible()`, avant `if (! $tache->est_provisoire) return false;`, considérer comme sensible le cas `($request->boolean('provisoire') || GardeCloture::porteMarqueur($this->texte($request->input('description')), $this->texte($request->input('titre')))) && ($cloture || $tache->statut === 'termine')`. Ajouter 2 tests (web PUT et PWA PATCH) : 302 vers `password.confirm` / 423, tâche inchangée.

**I2 — Un compte de service supprime ou archive une tâche qu'il n'a pas le droit de clôturer (responsables tous humains). Ce risque résiduel n'est pas documenté.**
- Preuve (sonde S4) : jeton de service `claude-compte1` (`mcp:read`, `mcp:write`), tâche ordinaire hors sprint dont le seul responsable est un technicien humain. `DELETE /api/v1/taches/{id}` renvoie `200` (tâche supprimée de façon douce) et `PATCH /api/v1/taches/{id}/archiver` renvoie `204` (`archived_at` posé). Sur la même tâche, la clôture est refusée en 403 (test `test_agent_ne_peut_pas_cloturer_une_tache_aux_responsables_humains`).
- Origine : `TacheApiController.php:343` (`peutOrchestrer()`) et `ArchivesApiController.php:36` (`canAccessTache`, élargi par `User::voitToutesLesTaches()`). C'est **conforme à la lettre** de la consigne (§ 4.3.2 : « suppression non provisoire » dans `peutOrchestrer`). Mais cela contredit l'esprit de la décision du manager du 02/12 (« un agent clôture seulement les tâches qu'il exécute »). En plus, `CP-A1_RAPPORT.md` § 6 ne liste pas ce point parmi les risques résiduels.
- Correction : (a) ajouter ce risque au rapport et au CADRAGE § 11, et le soumettre au manager ; (b) si le manager le décide, appliquer à `destroy` et `archiver` la même règle que `peutCloturer()` pour les comptes de service, avec des tests.

## 🟢 Améliorations
- **A1 — Preuve PHPUnit** : `captures/CP-A1/phpunit.txt` contient une ligne JSON de synthèse, pas la « sortie complète » demandée au § 6. Mon propre passage produit le même format : c'est l'environnement d'exécution qui compacte la sortie, pas une falsification. Je l'ai vérifié : `vendor/bin/phpunit` est le mandataire Composer standard, et `auto_prepend_file` est vide. Correction : joindre `--log-junit controle/captures/CP-A1/phpunit-junit.xml`.
- **A2 — Rapport § 5** : la consigne (§ 8.5) demande la liste des `isManager()` remplacés au format fichier:ligne. Le rapport donne seulement un tableau par fichier. Le diff compte 25 lignes `isManager()` retirées et 6 ajoutées (`git diff 9738ba0..30e4b64 -- app`). Ajouter fichier:ligne et justification pour chaque ligne.
- **A3 — Rapport § 6** : il manque trois éléments. Les tests existants adaptés ne sont pas listés nommément : `ClotureProvisoireTest` (6 cas reçoivent `auth.password_confirmed_at`, plus Origin et Sanctum stateful pour la PWA), `OrdreIaApiTest:26` (`$codex` remplacé par `$claude`) et `DesignSystemeTest:30` (`e()`). Le test `test_regression_escalade_jeton_generique_vers_canal_humain` n'est pas cité, alors qu'il est **inchangé** (vérifié : absent du diff, `ClotureProvisoireTest.php:323`) et vert. Enfin, le risque I2 est absent.
- **A4 — CADRAGE § 11** : la procédure est paraphrasée. Il manque la requête d'inventaire SQL sans la colonne `token`, le `DELETE … WHERE id IN (<liste relue>)`, les commandes de retour arrière (`POST /api/v1/auth/token client=mcp`, `sgt:agent-token --revoke=<id>`) et la phrase de la consigne § 4.4 « il peut créer et clôturer une tâche non marquée ». Remettre le texte prescrit par la consigne (§ 4.3.6 et § 4.4).
- **A5 — Test d'indépendance du limiteur** (`ConfirmationProvisoireTest.php:149-160`) : la route témoin `profil.updatePassword` utilise un limiteur **nommé** (`throttle:mot-de-passe-web`, `routes/web.php:144`). Il est indépendant par construction, donc le test ne prouve pas l'effet du préfixe. Le plafond horaire 20/60 n'est pas testé non plus. Ajouter un test sur la clé `confirmation-mdp-heure` (21e essai dans l'heure, compteur minute remis à zéro).
- **A6 — `test_ecritures_tracees_au_nom_du_compte_de_service`** (`UsagesMcpAgentTest.php:311`) : il vérifie seulement la tâche, le commentaire et l'affichage « Claude compte 1 ». L'historique de statut, la sous-tâche et le rapport demandés au § 5 ne sont pas contrôlés.
- **A7 — `JetonsAgentsTest`** : `Log::spy()` est remplacé par un vrai canal temporaire, ce qui est acceptable et même plus probant. En revanche, le cas « `username` cible appartenant à un autre compte » (`JetonsAgents.php:116`) n'est pas testé, et la recherche ne porte pas sur tous les fichiers de `storage/logs`.
- **A8 — Arbre non propre** : `controle/CP-A1_CONSIGNE.md` et `controle/CP-A1_REPRISE_CODEX.md` ne sont pas suivis (`git status`). Le rapport le déclare. Les commiter ou les exclure explicitement.
- **A9 — `url.intended` PWA** non vérifié par un test. Ma sonde S5 confirme le 423 et `url.intended = <APP_URL>/app`. Ajouter l'assertion.

## Observations (sans gravité)
- **`.env` chargé par les tests** : `vendor/autoload.php` est le bootstrap de phpunit.xml et aucun `.env.testing` n'existe, donc Laravel charge `.env`. Ma sonde le montre : `APP_URL` vaut l'hôte local `erp.sgt.test`. **Mes propres passages l'ont chargé aussi.** Le risque est faible. phpunit.xml force la base, le courrier, la file, le cache et la session. Le transport push réel n'est appelé qu'avec des appareils simulés (`AppareilPushApiTest.php:27`, `:106`). `storage/logs/laravel.log` contient 0 motif de jeton `id|40 caractères` (comptage seulement, rien d'affiché). Pour l'éviter : créer un `.env.testing` sans secret.
- Le dépôt `sgt-mcp-server` reste sur la branche `fix/sec-r10-erreur-403`, comme la consigne § 4.2 le demande. Si la passerelle locale tourne depuis ce dossier, son prochain redémarrage chargera R4.
- `codex-exec.log` est absent du dépôt et des captures, donc la réserve cybersécurité « log sans jeton réel » est **non vérifiable**. Aucun motif de jeton dans `controle/` ni dans `docs/`.
- Le dossier temporaire de session est partagé entre doyens. Un autre doyen y a exporté une copie de l'arbre (`cpa1/`), et mes fichiers de preuve y ont été écrits sous des noms génériques. Aucun impact sur le dépôt, mais il y a un risque de collision entre rendus parallèles.

## Points validés
- **Objectif § 2** : (a) R7 est branché sur les 13 routes prévues, 6 web et 7 API. Il y a 13 occurrences `ConfirmationProvisoire` dans `route-list.txt`, et les noms de routes sont inchangés. Délai : `DELAI_SECONDES = 600` (`ConfirmationProvisoire.php:28`), sans modification de `config/auth.php`. Les deux `throttle` sont préfixés (`routes/web.php:56`), les échecs sont journalisés sans le mot de passe (`ConfirmationMotDePasseController.php:27`), et le 423 PWA comme la synchronisation sans écriture dans `actions_mobiles_synchronisees` sont testés. (b) R4 : le diff fait exactement 2 lignes (`export`, `|| statut === 403`), avec les 4 cas demandés. (c) D2 : capacités exactement `['mcp:read','mcp:write']` (`JetonsAgents.php:17`), `--dry-run` sans écriture, options exclusives, bornes 1 à 365, transaction, refus BLOQUANT d'un compte manager, `agent.codex` réutilisé, aucun jeton dans le journal (test sur un vrai fichier).
- **Matrice** : les 35 outils sont comptés par programme dans `src/tools.js` (expression régulière multiligne sur `server.tool(`/`ajouter(`). La liste est **identique** à celle de `matrice-mcp.md`. Les tests de lecture comparent le contenu à celui du manager et refusent une liste vide (`UsagesMcpAgentTest.php:211-212`).
- **Fichiers interdits intacts** (`git diff --stat 9738ba0..30e4b64`) : `GardeCloture`, `JetonMobileStrict`, `MembresController`, `ApiTokenController`, `TacheObserver`, les migrations et `config/auth.php` ne sont pas modifiés. Dans la passerelle, seuls `src/tools.js` et `src/tools.test.js` sont touchés. Hors liste, seuls 3 tests existants sont adaptés, et l'adaptation est justifiée.
- **Liste « jamais » respectée** : `leverProvisoire`, l'épinglage, l'annulation d'ordre, le commentaire d'autrui, la restauration et le budget (`ProjetApiController` ~80) sont inchangés. `peutCloturer` est évalué sur les responsables d'avant la requête : avec ma sonde S3 (ajout d'un agent **par identifiant**, pas par code), la réponse est 403 et les responsables restent inchangés. `GardeCloture::verifier` est bien appelé avant `delete()` (`TacheApiController.php:347`).
- **Affirmations du rapport vérifiées** : 416/1844, code 0, 34/34, commits 68c8312, 85620d6 et c4b6f6b, références `ConfirmationProvisoire.php:28`, `JetonsAgents.php:17` et `TacheApiController.php:16`. Les captures font 1280×800 et 360×740, avec les textes exacts (titre, « 10 minutes », Confirmer/Annuler) et des variables CSS définies dans `public/charte-graphique.css`.
- **Aucun push** : `git ls-remote --heads origin` (code 0) ne montre aucune branche `sec-r10` dans les deux dépôts. `main` distant de l'ERP = `e3852f2`.
