# Verdict consolidé — CP-A3 (tâche SGT #400 SEC-R10-001) — 03/12/2026

**Commits contrôlés** : ERP **00adc45** (branche `fix/sec-r10-cloture-agents`), PWA `sgt_mobile` **d341dfd** (branche `fix/sec-r10-pwa-423`), passerelle c4b6f6b inchangée. Non poussés, non déployés, aucun jeton révoqué.
**Objet** : bloquants B1 (R1) et B2 (R5) du CP-A2, décision du manager B3, réserve R4, finitions design et éditoriales.

## Tableau des doyens

| Doyen | Verdict | Note | Fiabilité du rendu | Fichier |
|---|---|---|---|---|
| le-doyen-kt | Validé sous réserve ⚠️ | 89/100 | Fiable ✅ — ERP 428/428 relancé, 5 sondes hors dépôt ; réserve « compte de service compté comme agent » vérifiée (`User.php:102-106`) | doyens/CP-A3/le-doyen-kt.md |
| expert-cybersecurite-kt | Validé sous réserve ⚠️ — G2 favorable avec réserves | 88/100 | Fiable ✅ — sondes sur copie `git archive`, S4 rejouée (200 → 403) ; réserve « garde limitée aux comptes de service » vérifiée (`GardeCloture.php:42`) | doyens/CP-A3/expert-cybersecurite-kt.md |
| le-doyen-audit-controle-kt | Validé sous réserve ⚠️ | 89/100 | Fiable ✅ — ERP 428/428 (1 926 assertions, JUnit comparé cas par cas), PWA 72/72, tsc + lint verts, 6 sondes | doyens/CP-A3/le-doyen-audit-controle-kt.md |
| le-doyen-design | Validé sous réserve ⚠️ — Solide | 82/100 | Fiable ✅ | doyens/CP-A3/le-doyen-design.md |
| expert-controle-editorial-conformite | Validé ✅ | 97/100 | Fiable ✅ | doyens/CP-A3/expert-controle-editorial-conformite.md |

Rendus fiables : 5/5. Domaines non contrôlés : aucun.

## État des conditions du GO
| Condition | État |
|---|---|
| R1 / B1 (clôture provisoire sans confirmation) | ✅ Levée — état fusionné, 4 cas testés, contournement en deux PATCH fermé (423 PWA, 302 web) |
| R3 (archivage, suppression, restauration) | ✅ Maintenue |
| R4 (jetons Codex) | ✅ Procédure écrite (§ 11 étape 0), commande `sgt:agent-token --list/--revoke` présente — outillage perfectible (R4 ci-dessous) |
| R5 / B2 (file PWA) | ✅ Levée — refus définitifs retirés, transitoires conservés, 423 seulement sur geste |
| B3 (décision du manager) | ✅ Levée pour les comptes de service — update (sous verrou), statut, progression, sous-tâches, synchronisation ; retrait du dernier agent refusé |

## Bloquants
Aucun.

## Réserves importantes
- **R1 — Agents IA hors comptes de service** (cybersécurité) : `GardeCloture::verifierModification` ne teste que `estCompteServiceAgent()` (`GardeCloture.php:42`). Un agent IA comme `dev-agent` muni d'un jeton `taches:update` peut modifier une tâche 100 % humaine qu'il a créée (sonde : 200, statut `en_arret`). Correction : appliquer la garde à `isAgentIa()`, ou révoquer ces jetons à l'étape 0. **Arbitrage du manager.**
- **R2 — Le compte de service compte comme « agent IA responsable »** (le-doyen-kt) : `peutCloturer` (`User.php:102-106`) et `contientAgentIa` (`TacheApiController.php:370-373`) acceptent le compte de service lui-même. Sur une tâche de `dev-agent`, `codex` peut se mettre seul responsable (200). Correction proposée : exclure les comptes de service du contrôle « agent responsable ». **Arbitrage du manager.**
- **R3 — Commentaires et rapports** d'un compte de service acceptés par l'API sur une tâche humaine (201), refusés par la synchronisation. **Le manager tranche en une ligne** (aligner ou accepter).
- **R4 — Outillage des jetons** : `--list` sans `last_used_at` ; `--revoke` ne vérifie pas le propriétaire (une faute d'ID peut révoquer le jeton mobile du manager) ; aucun inventaire du jeton manager `mcp-sgt` (étape 4 du § 11).
- **R5 — Confirmation redemandée après levée du marquage** (audit I1) : `ConfirmationProvisoire.php:91-95` relit le texte enregistré et `GardeCloture::lever` (`GardeCloture.php:92-112`) n'efface pas le marqueur → 423 inutile en PWA et en synchronisation. Correction : ignorer le marqueur lorsque la tâche n'est plus `est_provisoire` après levée, ou retirer le marqueur à la levée ; test.
- **R6 — Test manquant** : 423 sur l'archivage dans `DetailTache` (audit I2).
- **R7 — Page 429** : hors charte pour un invité (`errors::minimal`, la plus vue : connexion à 5 essais/min), pas de carte, lien « Retour » bleu par défaut d'environ 18 px (`429.blade.php:13-17`).

## Réserves mineures
- Statut, progression et sous-tâches écrits sans verrou (course possible avec le retrait du dernier agent — risque faible).
- Bandeau PWA : deux boutons orange identiques sans hiérarchie, textes sans style, trois éléments annoncés comme alertes (`BandeauHorsLigne.tsx:36-63`) ; bandeau absent de l'APK (`Platform.OS === 'web'`, antérieur).
- Éditorial : antécédent « cette URL » au CADRAGE § 9 (antérieur, prochaine révision).

## Verdict consolidé
**Validé sous réserve ⚠️ — 82/100** (note la plus basse : le-doyen-design ; aucun bloquant, 7 réserves importantes).
Les conditions techniques du GO posées par le manager (R1, R3, R4, R5, B3) sont réunies. R1, R2 et R3 ci-dessus demandent une décision du manager ; R4 à R7 sont des corrections à faire avant la bascule ou en CP-A4.
Avis consultatif. Décision GO / NO-GO : manager.
