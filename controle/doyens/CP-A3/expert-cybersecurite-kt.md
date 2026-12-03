# expert-cybersecurite-kt — CP-A3 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Avis G2 : favorable avec réserves
Score : 88/100

Objet : ERP `fix/sec-r10-cloture-agents` 00adc45 (`git diff 928b60a 00adc45`), PWA `fix/sec-r10-pwa-423` d341dfd (`git diff b215b29 d341dfd`), passerelle MCP inchangée.
Méthode : lecture du code, puis sondes PHPUnit sur une copie `git archive 00adc45` (scratchpad, jonction vers vendor, `.env` jetable sans secret, SQLite en mémoire). Aucun fichier suivi modifié, aucun système réel touché.
Tests relancés : `tests/Feature/Securite` + `ConfirmationProvisoireTest` → 102 tests, 429 assertions, réussis. PWA `jest tests/mobile.test.tsx` à d341dfd → 64/64 réussis.

## 🔴 Bloquants
Aucun.

## 🟡 Importants

1. **B3 ne couvre que les trois comptes de service : les autres agents IA modifient encore une tâche 100 % humaine dont ils sont créateurs.**
   - Preuve : `GardeCloture.php:40-43` teste `estCompteServiceAgent()`, limité à `claude-compte1`, `claude-compte2` et `codex` (`User.php:84-90`). `sgt:agent-token --agent=dev-agent` émet toujours un jeton `taches:create, taches:update` (`SgtAgentToken.php:20-28`). `authorizeAccess` admet le créateur (`TacheApiController.php:375-383`).
   - Sonde X : un jeton `dev-agent` (`taches:update`) sur une tâche qu'il a créée, avec un seul responsable humain : `PATCH {titre, statut:en_arret}` → **HTTP 200**, titre et statut changés. `PATCH {responsables:[dev-agent]}` → **HTTP 200**.
   - Portée : il faut un jeton d'agent hors service encore actif. Ces jetons ne sont ni dans `COMPTES_SERVICE_AGENTS` ni dans le périmètre de révocation du § 11.
   - Correction exacte : dans `GardeCloture::verifierModification`, remplacer la condition par `$user->isAgentIa() && ! $user->isManager() && ! $tache->responsables()->where('users.type_compte', 'agent_ia')->exists()`. Appliquer le même test au contrôle du retrait du dernier agent (`TacheApiController.php:234`). Autre solution : à l'étape 0 du § 11, révoquer tous les jetons des agents IA hors service et retirer les entrées `taches:update` de `$scopesParAgent`. Ajouter le test de régression « agent hors service, créateur, tâche humaine → 403 ».

2. **R4 : l'outil d'inventaire et de révocation est incomplet pour la procédure écrite.**
   - Preuve : `SgtAgentToken.php:94-118`. `--list` ne lit que les comptes `type_compte = agent_ia`. Il n'affiche ni `last_used_at` ni `created_at`, données que l'ancienne étape 4 du CADRAGE exigeait et que la nouvelle étape 0 a retirées. `--revoke` (`SgtAgentToken.php:121-133`) appelle `PersonalAccessToken::destroy($id)` sans vérifier le propriétaire : une faute de frappe d'ID révoque le jeton mobile du manager ou d'un technicien. L'étape 4 (`CADRAGE.md` § 11) demande d'inventorier le jeton manager `mcp-sgt` et les jetons génériques, mais aucune commande ne le permet, puisque `--list` ignore les comptes humains.
   - Bon point : la commande existe. Elle liste bien les jetons actifs de `agent.codex` (agent_ia, agent_code `codex`), dont les `sgt_codex_*` et `sgt-agent-codex-*`. La colonne `token` n'est pas affichée.
   - Correction exacte : `--list` affiche aussi `created_at` et `last_used_at`, et une option `--user=<username>` permet d'inventorier le compte manager (ID, nom, capacités, dates, jamais `token`). `--revoke` refuse un jeton dont le propriétaire n'est pas `agent_ia`, sauf avec `--user=` explicite et confirmation `--force`. Le § 11, étape 4, cite la commande à utiliser.

3. **Commentaires et rapports d'un compte de service sur une tâche 100 % humaine : la règle diffère entre l'API et la synchronisation, et la décision reste à acter.**
   - Preuve : sondes S4l et S4m, `POST /taches/{id}/commentaires` → 201 et `POST /taches/{id}/rapports` → 201 (`RapportController.php:20-35`, sans garde). La synchronisation refuse les mêmes contributions (`SynchronisationMobileController.php:35`, sonde J* commentaire → 403).
   - Le compte rendu de Codex justifie ce choix (« contributions autonomes »). La décision du manager vise la *modification*. L'écart est donc défendable, mais un commentaire d'agent sur une tâche humaine est lu ensuite par les assistants IA, ce qui en fait une voie d'injection.
   - Correction : que le manager tranche en une ligne. Pour un alignement strict, appeler `GardeCloture::verifierModification` dans `CommentaireApiController::store` et `RapportController::store` sur le canal jeton. Sinon, documenter l'exception dans le CADRAGE.

## 🟢 Améliorations
- Sur une tâche qui a un agent responsable, un compte de service peut remplacer **tous** les responsables par lui-même (sonde « R remplacement par service lui-même » → 200), ce qui retire le manager et les humains. La décision le permet. Proposition : refuser le retrait d'un responsable humain par un compte de service, ou au moins le journaliser.
- Un compte de service reçoit 422 (validation) avant 403 (sonde S4n). Aucune donnée sensible n'est révélée, mais placer `verifierModification` avant `validate()` donnerait un refus homogène.
- `changerStatut` et `majProgression` ne verrouillent pas la ligne, contrairement à `update`. La course est théorique (il faut un retrait concurrent de l'agent).
- Le test de synchronisation de Codex simule une capacité `mobile` pour un compte de service. Ma sonde J* (jeton `['*']`) couvre le cas réel d'un ancien jeton : 403.

## Points validés
- **B1 (R1)** : `ConfirmationProvisoire.php:91-95` lit `input('description', $tache?->description)` et `input('titre', …)`, donc l'état fusionné, dans le même ordre que l'observateur (`TacheObserver.php:46`). Sondes : API PWA, en deux PATCH réels dans les deux ordres → 1er 200, 2e **423**, statut inchangé. Web, 2e PATCH partiel dans les deux ordres → **302 vers /confirmer-mot-de-passe**, statut inchangé. Une clôture qui retire le marqueur dans la même requête reste confirmée, car `est_provisoire` d'avant est lu (`:98-104`).
- **B3** : rejeu de ma sonde S4 du CP-A2 (`{titre:"reecrit", statut:"en_arret", responsables:[]}` avec un jeton de service) → **403** motivé (avant : 200). Sont aussi refusés en 403 « Modification réservée au manager » : échéance seule, projet_id seul, auto-affectation `responsables_codes:[claude-compte1]`, `/statut en_arret`, `/progression`, création, bascule et suppression de sous-tâche, synchronisation (jeton `*`). L'état final est intact (titre, statut, progression, sous-tâche). Garde évaluée sur l'état d'avant la requête, donc sans auto-éligibilité. `update` est verrouillé en transaction (`TacheApiController.php:170-176`).
- **Retrait du dernier agent** : `responsables` null, `[]`, humains seuls, `responsables_codes:[]`, humain + codes vides → **403** ; codes inconnus → 422 sans écriture. L'agent reste responsable.
- **Inventaire des chemins d'écriture** : web fermé aux comptes `agent_ia` (`routes/web.php:40,47`, `EnsureNotAgentAccount`), émission de jeton et session mobile refusées aux agents (`ApiTokenController.php:25`, `SessionMobileController.php:19`). Les ordres IA n'écrivent qu'un commentaire (`OrdresIa.php:47`). Projets, points d'attention et sessions ne modifient aucune tâche. La passerelle MCP passe par ces mêmes routes.
- **R3 maintenu** : archivage 403 (`ArchivesApiController.php:43`), suppression 403 (`TacheApiController.php:362`), restauration refusée à tout `agent_ia` (`ArchivesApiController.php:56`), levée du marquage 403 même avec un jeton `*`.
- **PWA B2** : les refus définitifs 403, 404, 409 et 422 retirent l'entrée avec un message générique, sans reprendre le message du serveur (`horsLigne.ts:226-229`). 401, 419, 429, 5xx et les erreurs réseau conservent la file. Sur 423, le rejeu automatique s'arrête sans ouvrir de page (l'appel `ouvrirConfirmation(id, true)` a été retiré de `traiterFile`). La navigation n'a lieu que sur l'appui du bouton du bandeau, ou juste après l'action de l'utilisateur dans `DetailTache` (`horsLigne.ts:117-119`). La destination est revalidée à chaque ouverture : même origine et chemin exact `/confirmer-mot-de-passe` (`http.ts:47-57`), donc pas de redirection ouverte, même avec une file relue depuis le stockage local. Le rejeu après confirmation exige `confirmer=true` (bouton « Rejouer l'action »).
- **Page 429** : `(int)` sur `Retry-After` et affichage échappé `{{ }}` ; lien de retour issu de `route()` (`errors/429.blade.php:6-19`), aucune injection possible.
- Aucun secret dans le diff. Les captures et le JUnit ne contiennent pas de jeton.

Risque résiduel non vérifié : état réel des jetons en production (inventaire non exécuté, par consigne), comportement sur MySQL (sondes sur SQLite).

GO / NO-GO : manager du projet.
*— Expert Cybersécurité KT*
