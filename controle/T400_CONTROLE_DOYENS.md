# Contrôle des doyens — T400 (tâche SGT #400 SEC-R10-001) — 01/12/2026

**Objet** : barrière serveur de clôture des tâches provisoires, avant tout déploiement (GO du manager conditionné au contrôle)
**Commit contrôlé : 1265e1f** (branche `fix/sec-r10-cloture-agents`, base main `e3852f2`, non poussée)
**Doyens convoqués** : le-doyen-kt (code), le-doyen-bd-kt (migration), expert-cybersecurite-kt (sécurité G2), le-doyen-audit-controle-kt (preuves, tests, consigne)

## Tableau des doyens

| Doyen | Verdict | Note | Fiabilité du rendu | Fichier |
|---|---|---|---|---|
| le-doyen-kt | Corrections demandées ❌ | 78/100 | Fiable ✅ — B1 vérifié par la session principale (`app/Observers/TacheObserver.php:45-46`) ; 3 tests de contrôle hors dépôt | doyens/T400/le-doyen-kt.md |
| le-doyen-bd-kt | Corrections demandées ❌ | 72/100 | Fiable ✅ — même B1, vérifié ; 27/27 relancés | doyens/T400/le-doyen-bd-kt.md |
| expert-cybersecurite-kt | Corrections demandées ❌ | 68/100 | Fiable ✅ — B1 sécurité vérifié par la session principale (`routes/api.php:53` : `ability:mobile` accepte un jeton `*`) ; 5 sondes locales, aucun appel en production | doyens/T400/expert-cybersecurite-kt.md |
| le-doyen-audit-controle-kt | Validé sous réserve ⚠️ | 86/100 | Fiable ✅ — suite complète relancée 317/317 (1447 assertions, code 0) ; sonde indépendante | doyens/T400/le-doyen-audit-controle-kt.md |

Rendus fiables : 4/4. Domaines non contrôlés : aucun.

## Réserves

**Bloquantes**
- **R1** (le-doyen-kt B1, le-doyen-bd-kt B1) — les tâches qui portent déjà `[PROVISOIRE-CAS-B]` en production (#399, #401) ne sont jamais marquées : la migration ne reprend pas les données et l'observateur exclut un marqueur « déjà présent ». *Correction* : commande de reprise `--dry-run` (même détection que le crochet, sans toucher `updated_at`, liste des id conservée) ; critère de l'observateur fondé sur `provisoire_leve_le === null` au lieu du marqueur antérieur ; test sur une tâche antérieure à la migration.
- **R2** (expert-cybersecurite-kt B1) — un jeton `*` passe `ability:mobile` : il crée un compte manager (`POST /api/v1/gestion/membres`), obtient un jeton `mobile` et clôture la tâche provisoire. *Correction* : canal humain = capacités **exactement** `['mobile']` (dans `GardeCloture` et sur `gestion/*`) ; création de membre et changement de rôle soumis à la même garde ; test de régression. La révocation des jetons `*` en production est liée à D2 (sans jeton dédié, elle couperait les agents).

**Importantes**
- **R3** (audit AUD-T400-01, cybersécurité I2) — ordre inversé : tâche créée « termine » sans marqueur, marqueur ajouté ensuite → provisoire et terminée sans décision humaine. *Correction* : refuser par un canal non humain l'ajout du marqueur sur une tâche terminée.
- **R4** (le-doyen-kt I2) — `erreurApi` du serveur MCP (`sgt-mcp-server/src/tools.js:3-22`) ne recopie pas le message d'un refus 403 ; le CADRAGE § 6 affirme le contraire. *Correction* : recopier le message 403 et corriger le cadrage.
- **R5** (le-doyen-bd-kt I1-I3) — migration hors fenêtre de sauvegarde et du rapport du soir ; export des dates et auteurs de levée avant tout `down` ; `lever()` dans une transaction.
- **R6** (cybersécurité I1, le-doyen-kt I1) — sans marqueur, un agent crée une tâche directement « termine » : la barrière ne tient que si l'agent marque lui-même. Dépend de **D1/D2** (décision du manager).
- **R7** (cybersécurité I3) — un agent qui pilote le navigateur du manager agit avec sa session ; mesure proposée : redemander le mot de passe pour clôturer ou lever une tâche provisoire.
- **R8** (audit) — tests à ajouter : création web provisoire en « termine », archivage et suppression web par un non-manager, session PWA, ordre inversé.

**À signaler au manager** : D1 (toute tâche d'agent provisoire par défaut) contredit l'option 1 (cas A clôturé par expert-project-agent sans saisine) : elle rendrait toutes les tâches d'agents non clôturables par les agents. D2 (jeton dédié aux agents, sans rôle manager) est la priorité des doyens.

## Verdict consolidé
**Corrections demandées ❌ — 68/100** (note la plus basse ; 2 bloquants).
Déploiement suspendu jusqu'aux corrections et à un nouveau contrôle sur le commit corrigé.

Recommandation : Non validable
