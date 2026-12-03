# Verdict consolidé — CP-A1 (tâche SGT #400 SEC-R10-001) — 03/12/2026

**Commit contrôlé : 30e4b64** (ERP, branche `fix/sec-r10-cloture-agents`, périmètre `9738ba0..30e4b64`) et **c4b6f6b** (passerelle MCP, branche `fix/sec-r10-erreur-403`). Non poussé, non déployé.
**Objet** : R7 (confirmation du mot de passe), R4 (motif 403 dans la passerelle), D2 (comptes de service et jetons dédiés).

## Tableau des doyens

| Doyen | Verdict | Note | Fiabilité du rendu | Fichier |
|---|---|---|---|---|
| le-doyen-kt | Validé sous réserve ⚠️ | 84/100 | Fiable ✅ — 126/126 + node 4/4 relancés ; panne silencieuse vérifiée par la session principale (`resources/views/taches/show.blade.php:687-694`, `app/Http/Middleware/ConfirmationProvisoire.php:62`) | doyens/CP-A1/le-doyen-kt.md |
| expert-cybersecurite-kt | Validé sous réserve ⚠️ — avis G2 favorable avec réserves | 86/100 | Fiable ✅ — 8 sondes sur copie `git archive`, 126 tests relancés, aucun jeton dans captures ni journaux | doyens/CP-A1/expert-cybersecurite-kt.md |
| le-doyen-audit-controle-kt | Validé sous réserve ⚠️ | 82/100 | Fiable ✅ — suite complète relancée 416/416 (1 844 assertions, code 0, JUnit errors=0 failures=0), passerelle 34/34 ; contournement R7 vérifié (`ConfirmationProvisoire.php:94-96`) | doyens/CP-A1/le-doyen-audit-controle-kt.md |
| le-doyen-design | Validé sous réserve ⚠️ — Solide | 72/100 | Fiable ✅ — bouton bleu en style en ligne vérifié (`confirmer-mot-de-passe.blade.php:25`), absence de `resources/views/errors/` vérifiée | doyens/CP-A1/le-doyen-design.md |
| expert-controle-editorial-conformite | Validé sous réserve ⚠️ | 88/100 | Fiable avec réserves ⚠️ — I-2 vérifié (`TacheApiController.php:195`) ; reformulation I-1 écartée (contraire à la règle du 02/12) | doyens/CP-A1/expert-controle-editorial-conformite.md |

Rendus fiables : 5/5. Domaines non contrôlés : aucun.

## Arbitrage
- Éditorial I-1 (`TacheApiController.php:16`) : la reformulation proposée « ce compte de service n'est pas désigné responsable » est **écartée** ; la règle du 02/12/2026 autorise la clôture quand **un** responsable de la tâche est un agent IA. Le message actuel est exact ; seule une amélioration de clarté reste possible, sans changer le sens.

## Réserves (aucune bloquante ; R1 à R4 à corriger avant toute mise en production)
- **R1** (cybersécurité 1, audit I1) — R7 contourné : une requête web ou PWA d'une session manager qui ajoute le marqueur `[PROVISOIRE-CAS-B]` (ou `provisoire=true`) **et** `statut=termine` sur une tâche non provisoire passe sans confirmation (`ConfirmationProvisoire.php:94-96` ne lit que l'état d'avant la requête). *Correction* : dans `actionSensible`, traiter comme sensible une clôture qui rend la tâche provisoire dans la même requête (marqueur dans titre/description entrants, ou `provisoire` vrai) ; 2 tests (web et PWA).
- **R2** (le-doyen-kt 1, cybersécurité 4) — fiche web : « Terminé » sur une tâche provisoire ne fait rien et n'affiche rien (fetch sans `Accept: application/json` → 302 suivie, `.catch(() => {})`). *Correction* : `Accept: application/json` dans `changerStatut`, gestion du 423 dans `sgtFetch` (redirection vers l'URL `confirmer`, retour à la fiche), test du parcours AJAX.
- **R3** (le-doyen-kt 3, cybersécurité 2, audit I2) — un compte de service archive une tâche dont tous les responsables sont humains (204), sans trace d'auteur, et ne peut pas la restaurer. *Correction* : appliquer `peutCloturer` dans `ArchivesApiController::archiver` (ligne 36). Suppression (`destroy`, 200) : **décision du manager**.
- **R4** (cybersécurité 3) — jetons Codex préexistants : visibilité totale et droits d'orchestration dès le déploiement. *Correction* : inventaire et révocation **dans la fenêtre de déploiement** (CADRAGE § 11), pas après.
- **R5** (le-doyen-kt 2) — PWA `sgt_mobile` : clôture, archivage, suppression et levée d'une tâche provisoire bloqués (423) tant que le client n'est pas adapté. **Décision du manager** : déploiement couplé, ou perte temporaire acceptée par écrit.
- **R6** (le-doyen-design 1-4) — écran de confirmation : cibles ≥ 48 px (champ et boutons, boutons empilés sous 640 px), bouton « Confirmer » en `.btn-save` (règle D5), `resources/views/errors/429.blade.php` en français dans la mise en page, message d'erreur ≥ 14 px relié au champ (`aria-invalid`, `aria-describedby`) + capture de l'état d'erreur.
- **R7** (éditorial I-2) — harmoniser « Seul le manager peut clôturer une tâche. » (`TacheApiController.php:195` porte « un manager »).
- **R8** (le-doyen-kt 4, audit) — preuve brute : joindre le rapport JUnit de la suite complète dans `controle/captures/CP-A1/` ; donner `fichier:ligne` des `isManager()` remplacés.

## Verdict consolidé
**Validé sous réserve ⚠️ — 72/100** (note la plus basse : le-doyen-design ; aucun bloquant, 8 réserves dont 4 importantes avant production).
Avis consultatif : la décision de GO / NO-GO appartient au manager. Déploiement recommandé seulement après R1 à R4 et décision sur R3 (suppression) et R5.

## Décisions du manager — 03/12/2026
- **R3 (suppression)** : interdire à un compte de service de supprimer une tâche dont aucun responsable n'est un agent IA — même règle que l'archivage (`peutCloturer` dans `TacheApiController::destroy` et `ArchivesApiController::archiver`).
- **R5 (PWA)** : l'ERP et la PWA `sgt_mobile` adaptée (gestion du 423 et de la confirmation, file hors ligne conservée) sont **déployés ensemble** ; aucune coupure temporaire acceptée.
- **GO conditionnel** : mise en production autorisée après R1, R3 (archivage et suppression), R4 et R5, vérifiés par un nouveau contrôle des doyens sur le commit corrigé (CP-A2). R2, R6, R7 et R8 restent dans la consigne CP-A2.
