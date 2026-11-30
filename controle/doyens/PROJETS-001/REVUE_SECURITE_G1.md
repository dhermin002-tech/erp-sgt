# PROJETS-001 — Security Gate G1 (conception) — expert-cybersecurite-kt — 30/11/2026

> Avis consultatif. La décision GO / NO-GO appartient au manager du projet.
> Base : schéma directeur §3 et §5, `routes/api.php`, `routes/web.php`, `ProjetRapportController`, `Api/TacheApiController`,
> `Tache::scopeVisiblePar`, `NotificationPush`, `ProjetRapportApiController`, `RapportProjetService`, `AppServiceProvider` (limiteurs). Lecture seule.

## 1. Avis

**Favorable avec réserves — 74/100 (maturité de conception).** Aucun point critique au sens de la grille, mais 3 réserves à lever **avant L3** (S1, S2, S3).

| Constat (preuve) | Effet |
|---|---|
| S1 — Visibilité d'un projet = « au moins une tâche visible » ; `scopeVisiblePar` inclut `createur_id` (Tache.php:66-75) ; `Api\TacheApiController::store` accepte tout `projet` (l.97-113), sans contrôle de rôle. La fiche montre au membre les notes et points **sans tâche** (`RapportProjetService::fiche`, `whereNull('tache_id')`). | Un technicien ou stagiaire **s'inscrit seul** dans n'importe quel projet en y créant une tâche : il voit les notes et points du projet. Déjà vrai en production ; avec client, budget et réajustements, la fuite grandit. |
| S2 — Le manager a des jetons `mcp:read mcp:write` via OAuth (OAuthSgtController.php:91) ; `isManager()` = rôle seul (User.php:67). | Un assistant IA connecté au compte du manager (et exposé au contenu des tâches et commentaires, donc à l'injection de consignes) pourrait **accepter un réajustement ou valider un sprint** au nom du manager. |
| S3 — Le throttle numérique `throttle:60,1` du groupe v1 (api.php:33) et `throttle:30,1` (api.php:166) partagent la clé `sha1(user_id)`. | Avec le curseur toutes les 20 s, puis `invalidateQueries()`, les rafales se cumulent sur un seul compteur ; un 429 sur le curseur figerait l'écran mobile. |

Points forts : refus 404 identique (inconnu ou invisible) côté web, `Rule::in(tachesVisibles)`, liste blanche des champs dans `update`, `afterCommit()` sur les envois push, limiteurs nommés déjà par utilisateur (pas par IP).

## 2. Exigences de sécurité obligatoires

**E1 — Matrice des droits (Policy `ProjetPolicy`, `SprintPolicy`, `ReajustementPolicy`, contrôle côté serveur)**

| Action | Manager (humain) | Chef de projet | Membre du projet | Non-membre | Agent IA (`mcp:write`) |
|---|---|---|---|---|---|
| Créer / modifier / clore un projet | oui | non | non | non | non |
| Créer / modifier un sprint | oui | non (V1) | non | non | non |
| Valider un sprint (R6) | oui | non | non | non | non |
| Proposer un réajustement | oui | oui | oui | 404 | oui si responsable d'une tâche du projet |
| Décider un réajustement (R7) | oui | non | non | non | non |
| Reclassement en masse | oui | non | non | non | non |
| Créer une tâche dans le projet | oui | oui | oui | **422 identique à « inconnu »** | oui si projet visible |
| Changer `projet_id` d'une tâche existante | oui | non | non | non | non |

- E1.1 Une « décision » (créer projet, valider sprint, décider réajustement, reclasser) exige `isManager() && isHumain()` **et** un canal humain : session web ou jeton ability `mobile`. Un jeton n'ayant que `mcp:*` reçoit 403 (traite S2). Si le manager veut des décisions par MCP, il le décide et le canal `mcp` est alors journalisé.
- E1.2 Membre du projet = **responsable** d'au moins une tâche du projet, ou chef de projet. Être seulement créateur ne suffit plus (traite S1). Un non-membre ne peut pas créer de tâche dans un projet : le refus est le même 422 que pour un code inconnu, et `codes_valides` ne liste **que les projets visibles** par l'appelant.
- E1.3 R2 : projet `clos` ou `suspendu` → 422 pour tout non-manager, sur toutes les voies (web, API, MCP, mobile).

**E2 — Visibilité des projets (non-manager)**
- Liste et fiche : uniquement les projets dont il est membre (E1.2). Projet inconnu ou invisible : **même 404, même message, même durée** ; aucune route ne renvoie de compteur global.
- Champs réservés au manager : `budget_fcfa`, `impact_budget_fcfa`, `depot_git`, `url_production` (si non publique), `motif_decision`, revues, rapports d'agents. Le membre voit `client`, `objectif`, ses tâches et les sprints où il a une tâche. Ressources API distinctes (`ProjetMembreResource` / `ProjetManagerResource`), **jamais** de `toArray()` du modèle.
- Notes et points « sans tâche » : visibles des seuls membres (E1.2), pas de quiconque a créé une tâche.
- Agents IA : même règle que les membres. Leur accès actuel à tous les projets comme « rédacteurs » (`estRedacteur`) ne s'étend pas aux budgets ni aux clients, sauf décision du manager.

**E3 — IDOR et validation**
- Routes imbriquées `/projets/{projet:code}/sprints/{sprint}` et `/reajustements/{reajustement}` avec `->scopeBindings()` : un sprint d'un autre projet renvoie 404.
- `sprint_id` : `Rule::exists('sprints','id')->where('projet_id',$projetId)->whereNull('deleted_at')`, et le sprint n'est pas `valide` (R3). `reajustement_id` : même projet **et** `statut = accepte` (R4). `projet_id` : projet visible et autorisé (E1.2). Ces règles s'appliquent aussi à `update` et au reclassement.
- `$fillable` sans `statut`, `valide_par`, `valide_le`, `score_qa`, `verdict`, `decide_par`, `decide_le`, `motif_decision`, `numero`, `propose_par` : ces champs ne s'écrivent que dans des méthodes métier (`Sprint::valider()`, `Reajustement::decider()`).
- Numéros `RAJ-<CODE>-NNN` et sprints : `lockForUpdate` sur la ligne `projets` en **première** instruction de la transaction, puis `max(numero)+1`, plus l'index unique. Jamais `count()+1` après une lecture non verrouillante (leçon REPEATABLE READ).
- Reclassement : au plus 200 identifiants, tâches existantes, projet cible actif, une transaction, CSRF, une ligne de journal par tâche (ancien projet, nouveau projet).
- Entrée MCP en texte libre (R1) : résolue par `Projet::trouver()`, jamais de création implicite ; les sorties Blade échappées `{{ }}` (client, motif, titre).

**E4 — API et MCP (abilities)**
- Lecture projets, sprints, réajustements : `ability:mobile,mcp:read,mcp:write` + Policy. Proposition : `ability:mobile,mcp:write`. Décisions : `ability:mobile` + E1.1 (hors MCP par défaut).
- Nouveaux outils MCP : `lister_projets`, `detail_projet`, `proposer_reajustement` seulement ; **aucun** outil de décision sans accord écrit du manager.

**E5 — Curseur `GET /api/v1/synchro/curseur`**
- `ability:mobile`. Valeur = `hash_hmac('sha256', user_id|max(updated_at) par source|nombre d'éléments visibles|empreinte des id visibles, clé dérivée d'APP_KEY)`, tronquée à 16 caractères hexadécimaux. Aucune date brute ni détail par source.
- Calculé **uniquement** sur le périmètre visible (tâches `visiblePar`, sous-tâches et commentaires de ces tâches, projets, sprints et réajustements des projets visibles, notifications de l'utilisateur). Un retrait de droit ou une suppression doit changer le curseur (d'où le nombre et l'empreinte des id), pour que le mobile n'affiche plus une tâche retirée.
- En-têtes `Cache-Control: private, no-store`. Cache serveur éventuel par utilisateur seulement (clé `curseur:{user_id}`, 5 à 10 s).
- Throttle : limiteur **nommé**, par utilisateur et non par IP (CGNAT Airtel/Moov : des centaines d'abonnés derrière une même IP). Exemple : `RateLimiter::for('synchro', fn($r) => Limit::perMinute(20)->by('synchro:'.$r->user()->id))`. Remplacer aussi `throttle:60,1` et `throttle:30,1` par des limiteurs nommés à clé distincte (S3), avec un plafond qui couvre la rafale d'`invalidateQueries()`, à mesurer en recette. Côté mobile : sur 429, attendre `Retry-After` sans jamais boucler.

**E6 — Push `maj`**
- Charge utile : `{"type":"maj"}`, sans `tache_id`, titre, texte, projet ni nom. Destinataires = les seules personnes qui voient l'objet modifié. Anti-rafale 15 s par `Cache::add('push-maj:{user}', 1, 15)`, envoi `afterCommit()`.
- FCM : message de type « data » uniquement, priorité normale. Web Push : le navigateur exige une notification visible (`userVisibleOnly`). Ne pas envoyer de `maj` en Web Push ; la PWA se recale sur `visibilitychange` et sur le curseur.

**E7 — Journalisation des décisions**
- Table append-only `journal_decisions` : objet, id, action, ancien → nouveau statut, motif (obligatoire en cas de refus ou de report), `user_id`, canal (web / mobile / mcp), id du jeton, IP, date. Aucune route de modification ni de suppression.
- Une décision est unique : transition depuis `propose` sous `lockForUpdate`, sinon 409. Reprise des données (`SANSPROJET`) précédée de mysqldump et journalisée.

## 3. Cas de test de sécurité (PHPUnit, `tests/Feature/Projets/`)

1. `test_non_manager_ne_cree_ni_ne_modifie_un_projet_web_et_api` (403)
2. `test_agent_ia_ne_cree_pas_de_projet_ni_de_sprint` (403)
3. `test_non_manager_ne_valide_pas_un_sprint` / `test_non_manager_ne_decide_pas_un_reajustement`
4. `test_manager_avec_jeton_mcp_seul_ne_peut_pas_decider` (403, E1.1) ; `test_manager_jeton_mobile_peut_decider`
5. `test_decision_double_renvoie_409_et_une_seule_ligne_de_journal`
6. `test_createur_seul_ne_rend_pas_le_projet_visible` (S1)
7. `test_non_membre_creant_une_tache_dans_un_projet_recoit_422_identique_a_code_inconnu`
8. `test_codes_valides_ne_listent_que_les_projets_visibles`
9. `test_projet_invisible_et_inexistant_meme_404` (liste, fiche, API, MCP)
10. `test_membre_ne_voit_ni_budget_ni_depot_ni_motif_decision` (assertJsonMissingPath)
11. `test_sprint_d_un_autre_projet_404_par_scope_bindings`
12. `test_tache_avec_sprint_id_d_un_autre_projet_422` (store et update)
13. `test_tache_avec_reajustement_non_accepte_422` / `..._d_un_autre_projet_422`
14. `test_sprint_valide_refuse_une_nouvelle_tache` ; `test_projet_clos_refuse_tache_non_manager`
15. `test_non_manager_ne_change_pas_projet_id_d_une_tache`
16. `test_affectation_de_masse_ignore_statut_decide_par_valide_par`
17. `test_reclassement_reserve_manager_et_limite_a_200_ids`
18. `test_numero_raj_sequentiel_sous_verrou` (deux créations, numéros distincts)
19. `test_curseur_exige_ability_mobile` (jeton `mcp:*` → 403)
20. `test_curseur_ne_change_pas_si_projet_invisible_modifie` ; `test_curseur_change_au_retrait_de_responsable`
21. `test_curseur_ne_contient_aucune_date` (regex `^[0-9a-f]{16}$`) et `Cache-Control` sans `public`
22. `test_throttle_synchro_par_utilisateur_et_non_par_ip` (deux comptes, même IP, aucun 429 l'un pour l'autre)
23. `test_push_maj_charge_utile_sans_donnee_metier` (Bus::fake, payload === ['type'=>'maj'])
24. `test_push_maj_non_envoye_aux_utilisateurs_sans_visibilite` ; `test_push_maj_anti_rafale_15_s`
25. `test_journal_decisions_sans_route_de_modification` (PATCH/DELETE → 404/405)
26. `test_blade_echappe_client_et_motif` (`<script>` rendu échappé)

## 4. Non vérifié / risque résiduel
Code L1-L4 inexistant (G1 = conception) ; application mobile non lue ; passerelle MCP non lue. À contrôler en G2 : le code réel, `composer audit` et `npm audit`, la latence du curseur sur 3G.

*— Expert Cybersécurité KT*
