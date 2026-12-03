# expert-cybersecurite-kt — CP-A2 — 03/12/2026
Verdict : Corrections demandées ❌
Score : 78/100
Avis G2 : défavorable en l'état sur la condition R1 du GO ; favorable dès la correction d'une ligne de R1 (avec son test) et la remise en ordre du § 11 (R4). Avis consultatif : le GO / NO-GO appartient au manager.

Périmètre lu :
- ERP `git diff 246aac6..8ec829c` (branche `fix/sec-r10-cloture-agents`) ;
- PWA `git diff 76939e1..b215b29` (branche `fix/sec-r10-pwa-423`).

Méthode :
- copies `git archive` (8ec829c et b215b29) dans le scratchpad, avec des jonctions vers `vendor` et `node_modules` ;
- SQLite en mémoire et APP_KEY éphémère, sans aucun `.env` chargé ;
- 1 fichier de 6 sondes jetables ;
- copies, jonctions et sondes supprimées après usage ;
- aucun commit, aucun changement de branche, aucune action sur la production.

## Tests relancés (copie 8ec829c / b215b29)
- `ConfirmationProvisoireTest` → 28/28 (149 assertions), code 0.
- `tests/Feature/Securite` → 68/68 (235 assertions), code 0.
- `ClotureProvisoireTest` → 36/36 (139 assertions), code 0.
- PWA `npx jest --ci` → 3 suites, 49/49, code 0.

## 🔴 Bloquants (condition R1 du GO)

1. **R1 : on peut encore clôturer une tâche en la rendant provisoire, sans confirmation, en deux requêtes PATCH partielles.**
   - Constat : `ConfirmationProvisoire::actionSensible` (`app/Http/Middleware/ConfirmationProvisoire.php:91-92`) cherche le marqueur dans le titre et la description **reçus dans la requête seulement** : un champ absent compte pour `''`. L'observateur, lui, cherche le marqueur dans le titre et la description **après fusion avec les valeurs en base**. Il les joint par une espace : `porteMarqueur($tache->description, $tache->titre)` (`app/Observers/TacheObserver.php:46`, puis `GardeCloture.php:32`). Le motif `STATUT\s*:\s*PROVISOIRE` (`GardeCloture.php:24`) peut donc enjamber les deux champs. Le marquage se fait alors pendant la sauvegarde (l. 57-58), et `GardeCloture` laisse passer, puisque le canal est humain.
   - Preuve (sonde S1, session PWA du manager, aucune confirmation) :
     - `PATCH /api/v1/taches/{id}` avec `{titre:"PROVISOIRE suivi"}` → `HTTP 200 statut=en_cours prov=false` ;
     - puis `{description:"Note STATUT :", statut:"termine"}` → **`HTTP 200 statut=termine prov=true`**.
     - Variante S1b, ordre inversé (la description d'abord, puis le titre avec la clôture) : même résultat, `HTTP 200 statut=termine prov=true`.
     - Le formulaire web complet (PUT avec titre et description) est bien arrêté : S1c → 302 vers la confirmation, état inchangé.
   - Risque : c'est exactement le scénario visé par R7. Un agent qui pilote le navigateur du manager fabrique une « tâche provisoire clôturée par le manager » sans saisir de mot de passe.
   - Correction exacte, à `ConfirmationProvisoire.php:91-92` : évaluer le marqueur sur l'état fusionné, comme l'observateur.
     ```php
     if ($cloture && ($request->boolean('provisoire') || GardeCloture::porteMarqueur(
         $this->texte($request->input('description', $tache?->description)),
         $this->texte($request->input('titre', $tache?->titre))))) {
         return true;
     }
     ```
     `input($cle, $defaut)` ne rend la valeur par défaut que si la clé est absente. C'est donc cohérent avec l'observateur, y compris quand la requête envoie `description: null`.
   - Test à ajouter (PWA 423 et état inchangé) : la tâche porte en base le titre `PROVISOIRE suivi`, puis `PATCH {description:"Note STATUT :", statut:"termine"}`. Ajouter le cas inverse (description en base, titre dans la requête).

## 🟡 Importants

1. **R4 : l'ordre du § 11 laisse une fenêtre ouverte.**
   - Constat : D2 n'a pas d'interrupteur de configuration. `estCompteServiceAgent()` se fonde sur `agent_code` (`app/Models/User.php:84-90`) : le déploiement du commit active donc D2. Or l'étape 1 utilise `sgt:jetons-agents --creer`, une commande absente de `main` : `git log main -- app/Console/Commands/JetonsAgents.php` est vide, et elle n'existe que depuis `85620d6`. L'étape 1 exige donc que le code D2 soit déjà déployé. L'étape 4 dit pourtant « avant d'activer le code D2 » et compare l'inventaire « à la liste des nouveaux jetons émis au point 1 ».
   - Conséquence : telle qu'elle est écrite, la procédure ne peut pas être suivie dans l'ordre. Exécutée dans l'ordre 1 → 4, elle laisse les anciens jetons Codex (`taches:*`, `mcp:*`, `SgtAgentToken.php:21`) avec la visibilité totale et l'orchestration entre le déploiement et la révocation.
   - La révocation reste en outre conditionnée à un « accord du manager » donné pendant la fenêtre.
   - Correction : ajouter une étape 0, **avant le déploiement**, avec l'outil déjà présent en production :
     - `php artisan sgt:agent-token --list` (`main:SgtAgentToken.php:87-110` affiche l'ID, le nom, l'expiration et les capacités, jamais la colonne `token`) ;
     - accord écrit du manager sur la liste des ID ;
     - `sgt:agent-token --revoke=<ID>` pour chaque jeton Codex ;
     - nouvelle exécution de `--list` : aucun jeton actif pour `codex` ;
     - ensuite seulement, le déploiement, puis l'étape 1.
   - Limites de `--list` : il n'affiche pas `last_used_at` et ne liste pas le jeton manager `mcp-sgt` (compte non `agent_ia`). Pour ces deux points, une requête limitée aux colonnes `id, tokenable_id, name, abilities, expires_at, last_used_at`, jamais `token`, ni `select *`.
   - Aucun jeton n'est affiché en clair dans la procédure : conforme.

2. **R3, voisin (hors décision du manager, à porter à sa connaissance) : un compte de service peut réécrire une tâche dont tous les responsables sont humains.**
   - Preuve (sonde S4, jeton de service) : `PATCH /api/v1/taches/{id}` avec `{titre:"reecrit", statut:"en_arret", responsables:[]}` → `HTTP 200`, titre changé, statut `en_arret`, 0 responsable.
   - Ce que la sonde a aussi vérifié : l'archivage par compte de service après ce retrait → 403, et `restaurer` → 403.
   - Effet : l'archivage et la suppression sont bien fermés, mais une tâche humaine peut être neutralisée (titre, statut, responsables retirés) sans trace d'auteur au-delà de `updated_at`.
   - Correction proposée, au choix du manager :
     - appliquer `peutCloturer` aussi au retrait des responsables et au passage en `en_arret` ;
     - ou journaliser au nom du compte toute modification d'une tâche humaine par un compte de service.

## 🟢 Améliorations
- Fiche web (`resources/views/taches/show.blade.php:648-659`) : le filtre vérifie l'origine. Il refuse bien `javascript:`, `//evil`, `data:` et `user@host` (sonde Node). Il accepte en revanche tout chemin de même origine (`/logout`, par exemple). Pour un filtrage aussi strict que la PWA, ajouter `&& confirmation.pathname === '/confirmer-mot-de-passe'`.
- Confirmation : l'amélioration de CP-A1 reste ouverte. Après 3 échecs consécutifs, alerter le manager et invalider la session.
- Ajouter un test PHPUnit de non-régression du bloquant n° 1 dans `ConfirmationProvisoireTest`, pour l'API et pour le web (le PUT partiel n'est possible qu'en API).

## Réponses aux questions de la saisine
1. **R1 : partiellement levée.**
   - Fermé :
     - une requête qui marque et clôture (marqueur ou `provisoire=true`) → 423 ;
     - les variantes de casse et d'espaces `[provisoire-cas-b]`, `  [PROVISOIRE-CAS-B]`, `statut   :   provisoire`, `STATUT\t:\nPROVISOIRE` → 423 (sonde S2) ;
     - la création PWA `[Provisoire-Cas-B]` + `termine` → 423 ;
     - la synchronisation `type=statut` sur une tâche provisoire → 423 (S3) ;
     - `progression=100` par synchronisation : 204, sans clôture ;
     - le formulaire web complet → 302.
   - Encore ouvert : le marqueur réparti entre la base et la requête (bloquant n° 1).
2. **R3 : levée pour l'archivage et la suppression.**
   - `ArchivesApiController.php:42-44` et `TacheApiController.php:348-350` ; tests verts.
   - `restaurer` est refusé aux comptes `agent_ia` (`ArchivesApiController.php:56`, S4 : 403).
   - Le web est fermé aux comptes d'agents (`routes/web.php:47`, `not-agent-account`).
   - La synchronisation n'archive ni ne supprime.
   - Reste la modification d'une tâche humaine (important n° 2).
3. **R2/R5 : levées.**
   - Fiche web : seule une URL de même origine est suivie, sinon une alerte s'affiche (`show.blade.php:648-659`).
   - PWA : même origine **et** chemin exact `/confirmer-mot-de-passe` (`app/src/api/http.ts:47-56`). L'URL est refiltrée à chaque ouverture, y compris celle relue du stockage (`horsLigne.ts`, `ouvrirConfirmation`).
   - Sonde Node : `javascript:`, `//evil`, `data:` et `https://x@evil` sont refusés des deux côtés.
   - La file hors ligne est conservée : pas de rejeu automatique d'une entrée en attente de confirmation (`traiterFile`, ligne `if (prochaine.confirmation && !(confirmer && …ouverte)) break;`). Le rejeu est manuel (bandeau).
   - `url.intended` renvoie à `/app/` pour l'API et à la fiche pour le web (`ConfirmationProvisoire.php:51-56`).
4. **R4 : partiellement levée.** L'intention est la bonne, mais l'ordre des étapes est impossible à suivre (important n° 1). Aucun jeton n'est affiché en clair.
5. **Fuites : aucune.**
   - JUnit, résumé PHPUnit, rapport CP-A2 et CADRAGE : 0 jeton `id|40 car.`, 0 `Bearer`, 0 mot de passe en clair. Pas de `<system-out>` dans le JUnit.
   - La capture `cp-a2-confirmation-erreur-360.png` montre un champ vide, sans donnée.
   - Aucun `.env` ni `.log` dans les deux diffs.

## Points validés
- Statut des réserves :
  - R1 : partiellement levée ;
  - R2 : levée ;
  - R3 : levée (archivage et suppression) ;
  - R4 : partiellement levée ;
  - R5 : levée (PWA, côté sécurité).
- Invariant tenu : CP-A2 ne remplace aucun `isManager()`. Les gardes humaines (`GardeCloture`, observateur) restent inchangées.
- `peutCloturer` est contrôlé après `GardeCloture::verifier` : l'ordre des refus est correct, et les messages sont des chaînes fixes.

Non vérifié :
- comportement réel de la PWA dans un navigateur (seuls les tests Jest ont été relancés) ;
- état réel des jetons en production ;
- suite complète des 422 tests (seulement 132 tests de sécurité relancés, plus le JUnit fourni).

## 🧠 Bilan d'apprentissage
- **Améliorations** : rejouer la sonde de contournement « marqueur + clôture » avec des PATCH **partiels**, pas seulement avec des requêtes complètes. Le formulaire web complet masquait la faille.
- **Erreurs retenues** : en CP-A1, j'avais proposé `input('description', $tache->description)`. L'exécutant a gardé `input('description')` seul, et ma relecture devait vérifier ce point précis. Règle : quand une garde amont et un observateur aval décident sur le même motif, ils doivent lire exactement le même état fusionné (requête et base). Sinon, un motif à cheval sur deux champs passe entre les deux.
- **Techniques apprises** : marqueur à cheval sur deux champs. `implode(' ', [description, titre])` combiné à un motif `\s*` permet de former `STATUT : PROVISOIRE` à partir de deux champs écrits dans deux requêtes inoffensives. C'est à tester sur tout filtre par motif appliqué à des champs concaténés.
- **Compétences acquises** : contrôler l'ordre d'une procédure de bascule face à la disponibilité réelle des commandes : `git log main -- <commande>` pour savoir si un outil existe avant le déploiement qui active le changement de droits.

— Expert Cybersécurité KT
