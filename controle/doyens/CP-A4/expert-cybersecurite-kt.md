# expert-cybersecurite-kt — CP-A4 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Avis G2 : favorable avec réserves
Score : 90/100

Objet : ERP `fix/sec-r10-cloture-agents` 4843c8d (`git diff b6f5f05 4843c8d`) ; PWA `fix/sec-r10-pwa-423` 1942335 (`git diff d341dfd 1942335`).
Méthode : lecture du code, puis sondes PHPUnit jetables (`tests/Feature/SondesCyber/CpA4CyberTest.php`, 6 tests, 30 assertions, réussis) sur une copie `git archive 4843c8d` du scratchpad `CP-A4/cyber/`. La copie utilise une jonction vers vendor, un `.env` jetable sans secret et SQLite en mémoire. Aucun fichier suivi n'a été modifié et aucun système réel n'a été touché.
Tests ciblés relancés sur la copie : `tests/Feature/Securite` → 76/76 (307 assertions) ; `ConfirmationProvisoireTest` → 34/34 (183 assertions).

## 🔴 Bloquants
Aucun.

## 🟡 Importants

1. **R3 est contourné par un ordre auto-émis : un compte de service écrit un commentaire sur une tâche 100 % humaine.**
   - Preuve : `OrdreIaController.php:38` admet `peutOrchestrer()`, donc les comptes de service, à l'émission, sur n'importe quelle tâche. `prendre` (`:53`) et `rendreCompte` (`:63`) n'exigent que `canAccessTache`, ouvert aux comptes de service (`voitToutesLesTaches`). `OrdresIa.php:47` crée ensuite le commentaire au nom de l'agent sans `verifierModification`.
   - Sonde S3 (`claude-compte1`, jeton `mcp:read, mcp:write`, tâche aux seuls responsables humains) : `POST /taches/{id}/commentaires` → 403 et `/rapports` → 403, conformes. Mais `POST /ordres-ia` (cible `claude_code`) → **201**, `prendre` → **200**, `rendre-compte` → **200**. Un commentaire passe de 0 à 1, au nom du compte de service, avec un texte libre, et une notification push est envoyée (`ordreRendu`).
   - Portée : le CADRAGE § 11 point 9 réserve l'exception aux « ordres émis par le manager ». Ici l'émetteur est l'agent lui-même. On retrouve la voie d'injection vers les assistants IA décrite au CP-A3.
   - Correction exacte : dans `OrdreIaController::store` (et `OrdresIa::emettre`), si `! $user->isManager()`, appeler `GardeCloture::verifierModification($user, Tache::findOrFail($donnees['tache_id']), GardeCloture::MESSAGE_ECRITURE)`. Autre solution : dans `rendreCompte`, n'écrire le commentaire que si l'émetteur est le manager ou si la garde passe. Ajouter le test de régression « service émet, prend et rend compte sur une tâche humaine → 403 ».

## 🟢 Améliorations
- **R2, effet de bord à confirmer par le manager.** Une tâche dont le seul agent responsable est `codex` (compte de service) n'est plus modifiable ni clôturable par aucun agent. Sonde S2 : `responsables_codes:[codex]` → 403, car codex n'est pas un « agent exécutant » (`GardeCloture.php:58-61`). Cela respecte la lettre de R2, mais Codex est un exécutant réel : il faudra lui affecter un agent ordinaire, ou le documenter au § 11.
- **R4.** `--revoke` reste sans confirmation. Une faute d'ID peut encore révoquer le jeton `mcp-sgt` d'un autre humain (sonde : jeton `mcp-sgt` d'un technicien révoqué, code 0). L'impact est faible puisque cette famille est vouée à la révocation. Proposition : afficher le propriétaire et demander `--force`. Les jetons `OAuth SGT : …` (1 h) ne figurent pas dans `--list` : le préciser à l'étape 4.
- **R5, risque résiduel assumé.** Après la levée, un marqueur réintroduit par un agent ne remarque plus la tâche (sonde d : PATCH → 200, `est_provisoire` reste faux). C'est cohérent avec `TacheObserver.php:57` (déjà en place) : la levée du manager est définitive pour cette tâche.
- Le commentaire d'un agent reste supprimable par son auteur sur une tâche humaine (`CommentaireApiController::destroy`). C'est sans risque d'écriture, à noter seulement.

## Points validés
- **Sonde 1 (R1)** : `dev-agent`, jeton `taches:create, taches:update, taches:read, taches:delete, rapports:create`, créateur d'une tâche aux seuls responsables humains. Les 15 chemins renvoient **403** : PATCH titre+statut, titre seul, `/statut`, `/progression`, commentaire, rapport, auto-affectation (code et ID + humain), sous-tâche (création, bascule, suppression), DELETE, archivage `mcp`, synchronisation `*` (commentaire, progression). État final intact : titre « Origine », `en_cours`, 10 %, 0 commentaire, 0 rapport, responsables inchangés. Garde : `GardeCloture.php:49-52,77-79`, appelée en `TacheApiController.php:207`.
- **Sonde 2 (R2)** : un compte de service qui s'affecte seul est refusé en 403, sur une tâche humaine (`claude-compte1`, `codex`) comme sur une tâche d'agent (remplacement de dev-agent par lui-même, par lui + un humain, par codex). Le retrait de son dernier agent par dev-agent → 403 (`TacheApiController.php:234-235`). Non-régression : le service modifie une tâche d'agent → 200, dev-agent met à jour sa progression → 200.
- **Sonde 3 (R3, voie directe)** : commentaire, rapport et synchronisation `*` d'un rapport → 403 (`CommentaireApiController.php:30`, `RapportController.php:24`, `SynchronisationMobileController.php:35`).
- **Verrous** : statut, progression et sous-tâches font leur contrôle et leur écriture sous `lockForUpdate` (`TacheApiController.php:286-292,341-347`, `SousTacheApiController.php:79-86`). La réserve mineure du CP-A3 est levée.
- **R4** : `--list` affiche la dernière utilisation, l'échéance et les capacités, ainsi que la section « Jetons mcp-sgt des comptes humains », anciens jetons `*` compris (seul nom historique : `git log -S createToken` → `createToken('mcp-sgt')`). Aucun secret ni empreinte dans la sortie (sonde : recherche des secrets en clair et de leur SHA-256 → aucune occurrence). `--revoke` refuse le jeton mobile du manager et un jeton OAuth (code 1, jeton conservé). Il révoque un jeton d'agent et un `mcp-sgt` (`SgtAgentToken.php:146-165`).
- **R5** : `ConfirmationProvisoire.php:93-99` ne neutralise que le marqueur textuel. Sondes : tâche encore provisoire, non levée → 302 vers `/confirmer-mot-de-passe`. État artificiel `provisoire_leve_le` renseigné avec `est_provisoire` encore vrai → toujours **302** (branche `est_provisoire`, `:102-108`). Le compte de service est refusé en 403 sur la clôture, la levée, l'archivage, la suppression et la synchronisation `termine` d'une tâche provisoire. Aucune écriture de `provisoire_leve_le` ou `est_provisoire` hors `GardeCloture::lever` et la commande console (`git grep`).
- **R3 sécurité maintenu** : l'archivage (`ArchivesApiController.php:43`) et la suppression (`TacheApiController.php:373`) passent désormais par `verifierModification`, plus large que la garde précédente. La restauration et la levée restent réservées.
- **Page 429 invité** : `Retry-After` hostile (`42<script>…`) → `(int)` → « 42&nbsp;s », aucune balise. Liens : `route('login')` et des ressources statiques ; le Referer hostile n'apparaît pas. Requête réelle : 5 × 302 puis 429, sans trace de debug. Seule dépendance externe : Google Fonts, déjà présente sur la page de connexion.
- **PWA 1942335** : changement de présentation du bandeau et un test seulement. L'erreur affichée vient de l'état local, sans message du serveur. Aucun impact de sécurité.
- Aucun secret dans le diff (recherche par motifs → 0).

Risque résiduel non vérifié : jetons réels en production (inventaire non exécuté, par consigne) ; comportement sur MySQL (sondes sur SQLite) ; passerelle MCP non relue (inchangée).

GO / NO-GO : manager du projet.

## 🧠 Bilan d'apprentissage
- **Améliorations** : rejouer les sondes du CP précédent, puis chercher les chemins d'écriture indirects (ordres, notifications) en plus des contrôleurs directs.
- **Erreurs retenues** : un 500 de sonde venait du mélange des gardes de test (jeton, puis `actingAs` web : `RequestGuard::viaRemember`). Règle : `forgetGuards()` + `shouldUse('web')` + `flushHeaders()` avant de repasser en session web, et lire `$response->exception` avant de conclure.
- **Techniques apprises** : une garde d'écriture « tâche humaine » se contourne par un flux secondaire qui écrit au nom de l'agent (ordre auto-émis → `rendreCompte` → commentaire). Il faut énumérer chaque `->commentaires()->create` et `->rapports()->create` du code, pas seulement les routes de commentaire.
- **Compétences acquises** : aucune.

*— Expert Cybersécurité KT*
