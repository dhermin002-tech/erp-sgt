# CP-A4 — SEC-R10-001 · SGT #400 / 2218

Correctif du 3 décembre 2026, fait dans la session principale (skills laravel-php et expert-kt), sans Codex, à la demande du manager. ERP sur `fix/sec-r10-cloture-agents` à partir de `b6f5f05`. PWA sur `fix/sec-r10-pwa-423`, commit `1942335`.

## Décisions du manager (03/12/2026)
- **R1** : oui, la règle B3 s'applique à tous les agents IA.
- **R2** (déléguée) : un compte de service ne compte jamais lui-même comme agent responsable. Vérifié dans le SGT réel : les responsables des tâches sont des agents ordinaires (dev-agent, project-agent…) ; les comptes de service ne figurent pas dans la liste des agents assignables.
- **R3** (déléguée) : l'API s'aligne sur la synchronisation mobile. Les commentaires et rapports d'un agent sont refusés sur une tâche entièrement humaine.

## ERP
- **Règle centrale** (`app/Services/GardeCloture.php`) :
  - `agentRestreint()` désigne tout compte `agent_ia` non manager.
  - `aUnAgentResponsable()` et `contientAgent()` ne retiennent que les agents IA exécutants. Les trois comptes de service sont exclus (R2).
  - `verifierModification()` s'applique à tout agent restreint (R1). Nouveaux messages : `MESSAGE_ECRITURE` et `MESSAGE_DERNIER_AGENT`.
- **Points d'application.** Les chemins suivants passent par cette garde :
  - modification de la tâche (y compris le retrait du dernier agent, désormais refusé à tout agent) ;
  - statut, progression et sous-tâches (création, coche, suppression) ;
  - commentaires et rapports (R3) ;
  - archivage, suppression et synchronisation mobile ;
  - clôture : `User::peutCloturer` utilise la même définition de l'agent responsable (R2). La clôture reste réservée au manager et aux comptes de service : un agent ordinaire ne clôture pas.

  Statut, progression et sous-tâches s'écrivent sous le même verrou que la modification (`lockForUpdate`), comme le demandait la réserve mineure du CP-A3. Les ordres émis par le manager restent exécutables.
- **R4** (`sgt:agent-token`) :
  - `--list` affiche la dernière utilisation de chaque jeton et une section « Jetons mcp-sgt des comptes humains ».
  - `--revoke` refuse tout jeton qui n'appartient ni à un agent IA ni à la famille `mcp-sgt`. Le jeton mobile du manager est donc protégé.
  - Le CADRAGE § 11 est mis à jour (étapes 0 et 4, et nouveau point 9 qui consigne les décisions).
- **R5** : le middleware de confirmation suit la règle de `TacheObserver`. Une fois `provisoire_leve_le` renseigné, le marqueur resté dans le texte ne redemande plus le mot de passe. Le test échoue sur l'ancien code et passe sur le nouveau.
- **R7** : la page 429 a un gabarit invité aux couleurs de la page de connexion (`errors/invite.blade.php`) au lieu de `errors::minimal`. Elle affiche une carte, un délai avec espace insécable et un bouton « Retour » de 48 px (contraste blanc sur #8B0000).

## PWA
- **R6** : nouveau test. Un archivage refusé par un 423 depuis le détail reste dans la file avec sa confirmation, et la tâche n'est pas marquée archivée.
- **Bandeau** :
  - Une seule action principale à la fois : « Rejouer l'action » une fois la confirmation ouverte, avec « Confirmer le mot de passe » en secondaire.
  - La consigne et l'erreur ont un style.
  - Seule l'erreur est annoncée comme alerte. Le bandeau d'état devient une région annoncée poliment.

## Vérifications
- ERP : 437/437 tests, 1 994 assertions après les corrections du 04/12 (436/436 au commit 4843c8d) ([JUnit](captures/CP-A4/phpunit-cp-a4.junit.xml)). Les 34 tests de confirmation et de la page 429 ont été relancés après la dernière retouche de la vue.
- Nouveaux tests ERP :
  - `UsagesMcpAgentTest` : agent ordinaire sur une tâche humaine qu'il a créée (R1), compte de service qui ne se compte pas comme agent (R2), commentaire et rapport (R3) ;
  - `SgtAgentTokenTest` (R4) ;
  - `ConfirmationProvisoireTest` : marquage levé (R5) et page 429 invité (R7).
- PWA : 75/75 tests Jest (73/73 au commit 1942335), `tsc --noEmit` et `expo lint` réussis.
- Captures de la page 429 invité : [360 px](captures/CP-A4/429-invite-360.png) et [1 280 px](captures/CP-A4/429-invite-1280.png). Rendu de la vue réelle avec un délai de 42 s, sous Chrome headless, la vue à 360 px dans un cadre de 360 px.

## Corrections après le contrôle des doyens (04/12)
- **Ordre auto-adressé** (sécurité, important ; audit I1) : un compte de service ne peut plus émettre d'ordre sur une tâche entièrement humaine (`OrdreIaController::store`, `MESSAGE_ECRITURE`). Les ordres du manager restent exécutables (prendre, rendre compte). Test `test_ordre_auto_adresse_refuse_sur_tache_humaine`.
- **Bandeau** (design, important 1) : « Rejouer l'action » (principal) est affiché avant « Confirmer le mot de passe » (secondaire). Capture réelle à 390 px : [pwa-bandeau-confirmation-390.png](captures/CP-A4/pwa-bandeau-confirmation-390.png), export web servi par interception et file préremplie ([script](captures/CP-A4/capture-bandeau.cjs)). L'alerte visible sous le bandeau vient du tableau de bord, dont l'API est simulée (503).
- **408** (audit, amélioration) : traité comme une erreur passagère, l'action reste dans la file. Le test des erreurs passagères inclut 408.
- **Acceptés en l'état, sans effet sur le GO** : un agent peut créer une tâche dont les responsables sont humains, et supprimer son propre commentaire ; `leverPoint` (points d'attention de projet, hors tâche) reste ouvert aux agents ; un agent `agent_ia` sans code compte comme exécutant ; `--revoke` s'exécute sans confirmation interactive (l'ID est validé au préalable par le manager, § 11 étape 0) ; une tâche dont le seul agent responsable est `codex` n'est plus modifiable par aucun agent (effet voulu de R2 : le manager réaffecte un agent exécutant).

## Bascule
Aucun push, déploiement ni révocation de jeton. Le déploiement couplé de l'ERP et de la PWA reste une décision du manager.
