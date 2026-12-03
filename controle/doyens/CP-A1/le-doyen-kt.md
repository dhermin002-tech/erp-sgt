# le-doyen-kt — CP-A1 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 84/100

Périmètre relu : `git diff 9738ba0..30e4b64` (ERP, branche `fix/sec-r10-cloture-agents`), `sgt-mcp-server` commit `c4b6f6b`. Lecture seule, aucun secret ni `.env*` lu, aucune écriture hors de ce fichier.

Tests relancés par moi (pas repris du rapport) :
- `APP_KEY=<clé éphémère> php-8.4.28 vendor/bin/phpunit tests/Feature/Securite tests/Feature/Taches/ConfirmationProvisoireTest.php tests/Feature/Taches/ClotureProvisoireTest.php` → `{"result":"passed","tests":126,"passed":126,"assertions":486}`.
- `node --test src/tools.test.js` (sgt-mcp-server) → 4/4 réussis.

## 🔴 Bloquants
Aucun.

## 🟡 Importants

1. **Régression silencieuse pour le manager sur la fiche web (menu de statut).** Le menu « statut » de la fiche appelle `sgtFetch('/taches/${tacheId}/statut', {method:'PATCH', headers:{'Content-Type':'application/json',…}})` (`resources/views/taches/show.blade.php:688-694`). Cet appel n'envoie ni `Accept: application/json` ni `X-Requested-With` : `expectsJson()` est faux. L'intergiciel prend donc la branche web et renvoie une 302 vers `password.confirm` (`app/Http/Middleware/ConfirmationProvisoire.php:423-434`). `fetch` suit la redirection et reçoit la page HTML en 200. `res.json()` lève alors une exception (`show.blade.php:652-656`), avalée par `.catch(() => {})` (`show.blade.php:694`). Résultat : quand le manager clique « Terminé » sur une tâche provisoire, **rien ne se passe et aucun message ne s'affiche**. Le formulaire PUT, lui, fonctionne. Le test web (`ConfirmationProvisoireTest.php:44-51`) passe par `call()` avec un formulaire et ne couvre pas ce parcours AJAX.
   Correction exacte, avant la mise en production : (a) dans `ConfirmationProvisoire::handle`, traiter `$request->isJson() || $request->expectsJson()` hors `api/*` en 423 JSON `{message, confirmer}`, avec `url.intended = route('taches.show', $tache)` et non `/app/`. Réserver `url('/app/')` au seul cas `$request->is('api/*')`. (b) Dans `sgtFetch`, si `res.status === 423`, faire `location.href = (await res.json()).confirmer`. (c) Ajouter un test : `actingAs($manager)->patchJson(route('taches.statut', $provisoire), ['statut'=>'termine'])` → 423, avec `url.intended` égal à la fiche.

2. **Mise en production liée au client PWA.** Tant que `sgt_mobile` ne traite pas le 423, la PWA ne peut plus clôturer, archiver, supprimer ni lever une tâche provisoire. Sa file hors ligne (`POST /taches/{id}/synchroniser`) reçoit aussi 423 (`routes/api.php:125`). Le risque est documenté (`CADRAGE.md:183`, rapport § 2) mais n'est pas bloquant pour la sécurité. Décision au manager : déployer #400 en même temps que l'adaptation PWA, ou accepter par écrit la perte temporaire de cette fonction (le web et l'APK restent utilisables : `test_apk_jeton_mobile_non_concerne`).

3. **L'archivage et la suppression contournent l'esprit de `peutCloturer`.** Un compte de service ne peut pas terminer une tâche dont tous les responsables sont humains (`TacheApiController.php:264-265`). Il peut pourtant l'**archiver** si elle n'appartient à aucun sprint : `ArchivesApiController.php:36` (`canAccessTache`, qui vaut désormais vrai pour tout compte de service, `User.php:147`) puis `:38` (blocage seulement si `sprint_id`). Il peut aussi la **supprimer** : `TacheApiController.php:343` (`peutOrchestrer`). La suppression est voulue par la consigne (§ 4.3.4). L'archivage n'y est pas tranché. Ce n'est pas une régression, car le jeton manager le permettait déjà, mais c'est une incohérence avec la règle du 02/12. Recommandation à proposer au manager : appliquer `peutCloturer($tache)` (ou `isManager()`) dans `ArchivesApiController::archiver` pour les comptes de service, et tracer ce choix dans la matrice.

4. **La preuve PHPUnit livrée n'est qu'un résumé.** `controle/captures/CP-A1/phpunit.txt` tient en une ligne JSON (416/416). Ce n'est pas la « sortie complète » demandée en § 6, et le rapport mentionne un « bootstrap de recette isolé » sans le décrire. Ma relance ciblée confirme le vert sur les suites du lot (126/126), mais pas la suite complète. Correction : joindre la sortie détaillée (`--testdox` ou journal JUnit) et nommer le bootstrap utilisé.

## 🟢 Améliorations

- `test_lecture_mcp_conserve_le_contenu_accessible_au_manager` (`UsagesMcpAgentTest.php:187-213`) compare l'égalité stricte avec la réponse du manager. Le réajustement de test n'a ni `impact_budget_fcfa` ni `motif_decision`, si bien que le masquage E2 (`ProjetApiController.php:58,62`, resté à `isManager()` à juste titre) n'est pas prouvé. Ajouter un budget non nul et vérifier `null` côté compte de service.
- `estCompteServiceAgent()` se fonde sur `agent_code`, qui n'est pas unique en base (`2026_06_11_113305_add_agent_fields_to_users_table.php:16`). La commande refuse bien les doublons (`JetonsAgents.php:122`), mais le modèle non. Plus tard, et par une migration distincte de ce lot : prévoir un index unique sur `agent_code`.
- Le CADRAGE § 11, point 4 (`CADRAGE.md:212`), a remplacé la requête SQL d'inventaire de la consigne (§ 4.3.6) par « via la commande d'administration ». Réintégrer la requête (sans la colonne `token`) et la règle « jamais de DELETE sans liste d'id ». Ajouter aussi le point 9 de la consigne (tâche **non marquée** clôturable, conséquence de D1 non retenue), que le point 8 ne reprend qu'en partie.
- Le message ternaire de refus est dupliqué trois fois dans `TacheApiController` (lignes 123-125, 264-265, 290-292). Une méthode privée `refusCloture()` suffirait.
- `ConfirmationProvisoire.php:419` : `DELAI_SECONDES - 1` rend la confirmation valable 599 s et non 600. Ce choix est prudent, mais il faut l'écrire dans le docblock.

## Points validés

**(1) Branchement R7, par nom de route.**
- Web : `middlewareFor(['store','update','destroy'])` (`routes/web.php:60-61`) sans changer les noms. `taches.archiver`, `taches.statut` et `taches.provisoire.lever` sont couverts (`web.php:63-65`).
- API : les 7 routes du § 4.1.5 sont toutes branchées **après** `ability:` (`routes/api.php:49, 80-84, 125-126`). C'est confirmé par `route-list.txt:29-34, 51-56, 114-119, 142-168, 208-212`.
- La détection se fait par nom de route (`routeIs('taches.archiver','api.taches.archiver','taches.provisoire.lever','api.taches.provisoire.lever')`, `ConfirmationProvisoire.php:472`) et par la méthode DELETE. Aucune détection par `str_contains` sur le chemin.
- La synchronisation est filtrée par `api.taches.synchroniser` et `type=statut` (`:459`). La création provisoire terminée est couverte par `provisoire` ou par le marqueur (`:463-466`).
- Le throttle porte des préfixes propres et deux plafonds (`web.php:57-60`, `route-list.txt:225-226`). Le journal d'échec ne contient pas le mot de passe (`ConfirmationMotDePasseController.php:356`).
- Aucune autre route web ou API ne fait passer une tâche à `termine` : seuls `TacheApiController:181,266` et `SynchronisationMobileController:24` acceptent cette valeur, et `majProgression` ne touche que `progression` (`TacheApiController.php:315-330`).

**(2) D2 sans élévation.**
- Les 35 outils sont recomptés dans `tools.js` : 16 `server.tool` et 19 `ajouter(...)`. La matrice est complète.
- La clôture d'une provisoire est refusée par `GardeCloture::verifier`, qui refuse tout `agent_ia` via `canalHumain` (`GardeCloture.php:45-47, 67`), dans l'ordre : garde puis `peutCloturer` (`TacheApiController.php:192-195, 269-293`). `destroy` a reçu sa garde explicite (`:347`).
- La règle est évaluée sur les responsables **d'avant** la requête : le contrôle `:193` s'exécute avant la résolution des codes `:197-218`. L'anti-contournement est en place (`:220-223`) et testé (`UsagesMcpAgentTest.php:61-74`).
- Création de membre et changement de rôle : refusés (`UsagesMcpAgentTest.php:140-162`). Aucun jeton mobile n'est obtenable par un compte de service (`:303-309`). La variante d'escalade est verte (`:76-93`).
- Ce que la consigne réserve au manager garde `isManager()` : épinglage (`ProjetRapportApiController.php:151`), annulation d'ordre (`OrdreIaController.php:75`), commentaire d'autrui (`CommentaireApiController.php:41`), budget (`ProjetApiController.php:50,80`), changement de projet (`RattachementTache.php:75`), archivage de sprint (`ArchivesApiController.php:38`). Aucun `isManager()` n'a été remplacé hors de la matrice.
- Capacités exactement `['mcp:read','mcp:write']` (`JetonsAgents.php:23,85`). Le jeton est affiché une seule fois et le journal n'en contient aucun (`:96-107`). La commande refuse un compte manager, non `agent_ia`, en double ou supprimé (`:122-127`) et borne `--expires` (`:39-46`).

**(3) Régressions.**
- APK : les jetons `['mobile']` ne passent pas par la confirmation (`ConfirmationProvisoire.php:443-445`, test `test_apk_jeton_mobile_non_concerne`).
- PWA (`TransientToken`) : 423 et `confirmer` comme spécifié, voir les réserves 🟡2 et 🟡1.
- Manager : les tâches non provisoires sont inchangées (`test_tache_non_provisoire_inchangee`). Les tests existants ont seulement reçu une confirmation de session ; `test_regression_escalade_jeton_generique_vers_canal_humain` n'a pas été modifié (absent du diff).
- Gain fonctionnel : `prendre_ordre` et `rendre_compte` exigent `isAgentIa()` (`OrdreIaController.php:52,62`) et deviennent utilisables par les comptes de service.

**(4) Dette, production et réversibilité.**
- Aucune migration (`git diff --stat 9738ba0..30e4b64 -- database` est vide).
- Retour arrière : `git revert` plus révocation des jetons `sgt-agent-*`. Les comptes de service créés restent en base sans danger (rôle `agent`). La réouverture de R10 est écrite (`CADRAGE.md:213`).
- Séparation `voitToutesLesTaches` / `peutOrchestrer` / `peutCloturer` (`User.php:84-106`) : le code a le même corps pour les deux premières, mais la sémantique est séparée, ce qui est sain pour faire évoluer l'une sans l'autre.

**(5) Fichiers interdits intacts dans le périmètre.**
`git diff --stat 9738ba0..30e4b64 -- app/Services/GardeCloture.php app/Http/Middleware/JetonMobileStrict.php app/Http/Controllers/MembresController.php app/Http/Controllers/Api/ApiTokenController.php app/Observers/TacheObserver.php database config/auth.php` renvoie une sortie vide. Dans la passerelle, seuls `src/tools.js` (+2/−2, `export` et `|| statut === 403`) et `src/tools.test.js` ont changé (`git diff c4b6f6b~1 c4b6f6b --stat`).

**R4** : conforme au mot près (`tools.js:3,15`), 4 cas verts.

---

## 🧠 Bilan d'apprentissage — le-doyen-kt
- **Améliorations** : j'ai relu le client JavaScript web (`sgtFetch`) en plus de l'intergiciel serveur pour juger un intergiciel qui distingue web et JSON.
- **Erreurs retenues** : aucune.
- **Techniques apprises** : `fetch()` sans `Accept` ni `X-Requested-With` rend `expectsJson()` faux dans Laravel. Une 302 vers une page HTML est alors suivie en 200, puis `res.json()` échoue en silence dans un `.catch(() => {})`. Pour tout intergiciel qui redirige, il faut tester le parcours AJAX réel de la vue, pas seulement `call()` avec un formulaire ou `patchJson()`.
- **Compétences acquises** : aucune.
