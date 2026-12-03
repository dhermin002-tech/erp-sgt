# CP-A1 — Compte rendu

Lot A · SEC-R10-001 · SGT #400 · 03/12/2026

## 1. Fait

- R7 — La confirmation du mot de passe précède les actions sensibles sur une tâche provisoire depuis une session web ou PWA du manager. Deux limites indépendantes sont appliquées à la confirmation. Preuves — app/Http/Middleware/ConfirmationProvisoire.php:28, route-list.txt et ConfirmationProvisoireTest.
- R4 — La passerelle relaie le motif 403 avec la limite de 500 caractères. Preuves — c4b6f6b et les quatre cas src/tools.test.js.
- D2 — La commande d’inventaire et d’émission cible trois comptes de service. Les deux capacités sont explicites. Les contrôles d’orchestration distinguent les tâches confiées à un agent IA des actions réservées au manager humain. Preuves — app/Console/Commands/JetonsAgents.php:17 et app/Http/Controllers/Api/TacheApiController.php:16
- D1 — La décision du 02/12/2026 figure dans CADRAGE.md § 9. La procédure de bascule figure au § 11.
- Captures — confirmation-1280.png, confirmation-360.png.

## 2. Non fait et pourquoi

- Client PWA et file hors ligne. Le client doit traiter 423 et ouvrir la propriété confirmer avant de proposer le rejeu, en conservant les opérations en attente.
- Bascule et révocation. Ces opérations restent du ressort du manager après validation et sauvegarde.

## 3. Sortie des tests

- Passerelle — 34 tests, 34 réussis, code 0. [Sortie Node](captures/CP-A1/node-test.txt).
- PHP complet — 416/416 tests réussis, 1844 assertions, 47820 ms, code 0. [Sortie PHPUnit](captures/CP-A1/phpunit.txt).
- Passage R7 — 340/342 tests réussis, 1572 assertions, 1226867 ms, code 1.
- Passage D2 — 59/60 tests réussis, 171 assertions, 352220 ms, code 1.
- Le premier contrôle de R7 a réussi 51 tests sur 52. Le cas restant a nécessité une requête PWA avec Origin et configuration Sanctum stateful, afin d’exercer une session réelle dans le test.
- [Routes et intermédiaires](captures/CP-A1/route-list.txt) et [inventaire SQLite en lecture seule](captures/CP-A1/jetons-agents-dry-run.txt).

## 4. Commits

- Passerelle, branche fix/sec-r10-erreur-403 — c4b6f6b, transmission du motif 403.
- ERP, branche fix/sec-r10-cloture-agents — 85620d6 feat(SEC-R10-001): comptes de service et jetons dédiés (D2) — SGT #400
68c8312 feat(SEC-R10-001): confirmation du mot de passe pour les tâches provisoires (R7) — SGT #400

## 5. Matrice MCP

[Matrice des 35 outils et cas correspondants](captures/CP-A1/matrice-mcp.md).

| Fichier | Vérifications adaptées | Motif |
|---|---|---|
| User, Tache, Projet | canAccessTache, visiblePar, visiblesPar | Conserver la visibilité nécessaire avec un jeton sans rôle manager |
| TacheApiController | store, update, changerStatut, destroy, authorizeAccess | Filtrer la clôture selon les responsables antérieurs, appliquer GardeCloture, autoriser l’orchestration ordinaire |
| OrdreIaController et OrdresIa | index et émission | Conserver la lecture et l’émission. Annulation, prise et compte rendu gardent leurs règles |
| AnalyseTaches, SupervisionApiController | Portées de lecture et filtres | Éviter les réponses partielles ou vides pour les comptes de service |
| ProjetApiController, ProjetRapportApiController, RapportProjetService | Lecture des sprints, portefeuille et revues | Conserver les usages de lecture. Budget et épinglage réservés au manager |
| RapportAgentApiController | Index | Conserver la lecture des rapports |
| RattachementTache | Liste des projets | Conserver les projets proposés. Changement de projet maintenu au canal humain |

## 6. Écarts et risques résiduels

- Les tests web et PWA existants de chemins autorisés fournissent une confirmation récente. Le scénario existant de protection des habilitations reste inchangé.
- Le budget des réajustements reste réservé au manager, en lecture et en écriture. Le changement de projet d’une tâche reste une décision humaine.
- Un mot de passe enregistré dans le navigateur peut être rempli automatiquement. Préférer la saisie manuelle et étudier une confirmation TOTP.
- Le connecteur OAuth claude.ai agit avec les droits du compte qui l’autorise. Le jeton OAuth d’un manager conserve ses usages ordinaires.
- Les droits d’émission d’ordres restent ouverts aux comptes de service. L’activation d’un exécutant automatique nécessite une décision sur le canal autorisé.
- Une tâche ordinaire confiée à un agent IA peut être clôturée par un autre compte de service. Les opérations restent tracées au compte courant.
- Les jetons préexistants Codex sont à inventorier avant la bascule. Durée de validité par défaut de 90 jours.
- Pas de push, de déploiement, de redémarrage de passerelle ni de bascule.

### Vérification finale

- PHPUnit complet exécuté avec le bootstrap de recette isolé, une clé éphémère et SQLite en mémoire. Les premiers lancements ont utilisé le bootstrap Laravel standard, qui peut charger le fichier local de configuration. Aucune valeur de ce fichier n’a été consultée.
- La trace d’émission associe le code du compte à l’identifiant du jeton, aux capacités et à la date. Le test contrôle un vrai journal temporaire dans storage/logs sans rendre les jetons visibles dans ses assertions.
- Le test historique de refus d’émission utilise désormais un agent IA ordinaire, tandis que les tests D2 couvrent l’émission par les comptes de service. L’assertion du rapport mobile compare le nom au texte HTML échappé, y compris en présence d’une apostrophe.
- Les deux PNG montrent le rendu Blade de la page en Chromium avec les actifs locaux. Cette capture est distincte de la vérification HTTP et de session effectuée par PHPUnit.
- Les deux documents de consigne et de reprise présents au départ restent des fichiers de travail locaux.
