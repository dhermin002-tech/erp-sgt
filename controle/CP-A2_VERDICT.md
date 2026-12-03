# Verdict consolidé — CP-A2 (tâche SGT #400 SEC-R10-001) — 03/12/2026

**Commits contrôlés** : ERP **8ec829c** (branche `fix/sec-r10-cloture-agents`), PWA `sgt_mobile` **b215b29** (branche `fix/sec-r10-pwa-423`), passerelle c4b6f6b. Non poussés, non déployés, aucun jeton révoqué.
**Objet** : conditions du GO du manager (R1, R3 archivage + suppression, R4, R5) et consigne R2, R6, R7, R8.

## Tableau des doyens

| Doyen | Verdict | Note | Fiabilité du rendu | Fichier |
|---|---|---|---|---|
| le-doyen-kt | Corrections demandées ❌ | 78/100 | Fiable ✅ — bloquant file PWA vérifié par la session principale (`app/src/api/horsLigne.ts:215-219`) | doyens/CP-A2/le-doyen-kt.md |
| expert-cybersecurite-kt | Corrections demandées ❌ — avis G2 défavorable en l'état | 78/100 | Fiable ✅ — sondes sur copies `git archive`, ERP 132/132, PWA 49/49 ; contournement R1 vérifié par la session principale (`ConfirmationProvisoire.php:91-92` ne lit que les champs reçus, `TacheObserver.php:46` lit l'état fusionné, `GardeCloture.php:32` concatène) | doyens/CP-A2/expert-cybersecurite-kt.md |
| le-doyen-audit-controle-kt | Validé sous réserve ⚠️ | 86/100 | Fiable ✅ — ERP 422/422, PWA 49/49, typecheck + lint verts, 8 sondes R1/R3 | doyens/CP-A2/le-doyen-audit-controle-kt.md |
| le-doyen-design | Validé sous réserve ⚠️ — Solide | 80/100 | Fiable ✅ | doyens/CP-A2/le-doyen-design.md |
| expert-controle-editorial-conformite | Validé ✅ | 93/100 | Fiable avec réserves ⚠️ — constat « Rejoyer » écarté (absent du code, `BandeauHorsLigne.tsx:57` porte « Rejouer ») | doyens/CP-A2/expert-controle-editorial-conformite.md |

Rendus fiables : 5/5 (1 avec réserves). Domaines non contrôlés : aucun.

## Arbitrage
- File PWA : l'audit la classe « importante », le-doyen-kt « bloquante ». Arbitrage technique (le-doyen-kt) : **bloquante** — une seule action refusée définitivement fige toute la file hors ligne de l'utilisateur, ce qui contredit la condition R5 du manager (« file hors ligne conservée »).

## État des conditions du GO
| Condition | État |
|---|---|
| R1 (clôture provisoire sans confirmation) | ❌ **Non levée** — contournable en deux PATCH partiels (titre puis description + `statut=termine`) |
| R3 (archivage + suppression par compte de service) | ✅ Levée (archiver, destroy, restaurer refusés) |
| R4 (jetons Codex) | ⚠️ Sur papier ; ordre du CADRAGE § 11 inexécutable (`sgt:jetons-agents` absent de `main`) |
| R5 (PWA adaptée, déploiement couplé) | ❌ **Non levée** — file bloquée par une entrée confirmée puis refusée (403/404/409/422) |
| R2, R6, R7, R8 | ✅ Levées (R8 : une référence décalée d'une ligne, `TacheApiController.php:123`) |

## Bloquants (à corriger en CP-A3)
- **B1 — R1** : dans `actionSensible`, lire `input('titre', $tache?->titre)` et `input('description', $tache?->description)` (état fusionné, comme l'observateur) ; tests des deux ordres (titre puis description, et inverse), web et PWA.
- **B2 — R5** : dans `traiterFile`, retirer de la file (avec message à l'utilisateur) toute entrée confirmée ou non refusée définitivement (403, 404, 409, 422) ; ne garder que les erreurs transitoires (réseau, 401, 419, 429, 5xx) ; tests.

## Réserves importantes
- **R4** : ajouter une étape 0 au CADRAGE § 11, avant le déploiement : `php artisan sgt:agent-token --list` puis `--revoke=ID` des jetons Codex, avec l'accord du manager.
- Tests manquants : `ouvrirConfirmation`, gestion du 423 dans DetailTache, BandeauHorsLigne.
- Synchronisation automatique : un 423 ouvre la confirmation sans geste de l'utilisateur (`horsLigne.ts:211`) → attendre l'appui sur « Rejouer l'action ».
- Expiration de session : la file est vidée (`session.ts:113,120-124`, antérieur).
- APK Android : le bandeau n'apparaît que sur le web (`BandeauHorsLigne.tsx:33`).
- Compte de service : peut réécrire titre, statut `en_arret` et vider `responsables` d'une tâche 100 % humaine (sonde S4) — **à décider par le manager**.

## Réserves mineures
- Design : `.btn-save` sans forme ni police sur l'écran de confirmation ; page 429 nue (délai, lien retour) ; bandeau PWA à refaire avec le composant `Bouton` ; captures CP-A1 périmées.
- Éditorial : aligner le message 429 ERP (« Patientez avant de réessayer. ») et PWA (« Trop de demandes. Réessayez dans un instant. »).
- Audit A1-A6 : confirmation demandée à tort sur une tâche dont le marqueur a été levé, etc.

## Verdict consolidé
**Corrections demandées ❌ — 78/100** (notes les plus basses : le-doyen-kt et expert-cybersecurite-kt ; 2 bloquants sur des conditions du GO : R1 et R5).
Avis consultatif : les conditions posées par le manager pour son GO ne sont pas encore réunies. Nouveau contrôle (CP-A3) après B1, B2 et R4. Décision GO / NO-GO : manager.

## Décision du manager — 03/12/2026
- **Modification d'une tâche 100 % humaine par un compte de service : INTERDITE**, même règle que l'archivage et la suppression. Un compte de service ne peut modifier (titre, description, statut dont `en_arret`, responsables, échéance…) qu'une tâche dont au moins un responsable est un agent IA (`peutCloturer` appliqué à `TacheApiController::update`, synchronisation mobile et tout chemin d'écriture équivalent). À intégrer en CP-A3 (B3), avec tests : refus 403 motivé sur tâche humaine, accepté sur tâche avec agent responsable, et refus de retirer le dernier agent responsable pour contourner la règle.
