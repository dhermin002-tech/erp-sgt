# PROJETS-001 — Schéma directeur (V0 → V2)

**SGT** : #394 · **Mode** : A COMPLET · **Demandeur** : manager (30/11/2026)
**Branche** : `feature/projets-001` (worktree `C:/laragon/www/erp.sgt_projets001`), séparée du chantier DESIGN-3011 non commité sur `main`.

---

## 1. Demande du manager (résumé fidèle)

- Les tâches doivent être **regroupées par projet** : une tâche est **obligatoirement rattachée** à un projet.
- Un **menu Projets** avec toutes les actions attendues : les **sprints proposés par le project-agent dès la conception**, avec leurs **évaluations**.
- Une rubrique **Réajustements** : les **ajouts en cours de projet** et les **modifications du projet**.
- **L'exécution des tâches tient compte** de ces aspects (projet, sprint, réajustement).
- La **version mobile se met à jour automatiquement** dès qu'une information est enregistrée dans le SGT.
- Revue par le-doyen-kt, le-doyen-bd-kt, le-doyen-design, expert-cybersecurite-kt ; audit du suivi et des échanges par le-doyen-audit-controle-kt.

## 2. Constat (état au 30/11/2026, production)

| # | Constat | Effet |
|---|---|---|
| C1 | `taches.projet` = texte libre (40 car.). Le projet est **deviné** par `Projet::libelleDe()` (champ, sinon préfixe du titre, sinon mot-clé) + ~25 fusions dans `config/projets.php`. | ≈ 382 tâches réparties en 30 « projets » dont 45 « Sans projet » et des doublons (SUPISTEM / ERPSUPISTEM / PORTAILSUPISTEM). Une faute de frappe crée un nouveau projet. |
| C2 | La table `projets` (RAPPORT-PROJETS-001) n'a que `code, libelle, alias, actif, ordre`. | Pas de client, d'objectif, de dates, de budget, de chef de projet, de statut. |
| C3 | Aucune table sprint, aucune notion de réajustement. | Les sprints vivent dans des fichiers .md et des préfixes de titre (« S2 — »). Les ajouts en cours de projet sont invisibles. |
| C4 | Évaluations : `revues_doyens` rattachées au projet seulement. | Impossible de savoir quel sprint a été évalué, ni le score QA d'un sprint. |
| C5 | API / MCP : `projet` facultatif, texte libre ; `creer_tache` accepte n'importe quoi. | Les agents IA ré-alimentent le désordre. |
| C6 | Mobile (Expo, APK + PWA) : React Query `staleTime 30 s`, `refetchOnWindowFocus:false`, aucun rafraîchissement au retour au premier plan, push FCM/Web Push seulement pour assignation, échéances et ordres. | Le téléphone affiche des données périmées tant que l'utilisateur ne tire pas l'écran. |

## 3. Cible fonctionnelle

### 3.1 Menu « Projets » (entrée principale de la barre latérale, au-dessus de « Tâches »)

- **Liste** `/projets` : cartes ou tableau, filtre par statut, recherche, avancement pondéré, sprint en cours, retards, réajustements en attente, dernière évaluation. Bouton « Nouveau projet » (manager).
- **Fiche** `/projets/{code}` en onglets :
  1. **Vue d'ensemble** : identité (client, objectif, chef de projet, dates, budget FCFA, mode A/B, dépôt, URL prod), indicateurs, sprint en cours, points d'attention, notes (reprend l'actuel « Rapport par projet »).
  2. **Sprints** : plan de conception (sprints d'origine « conception ») puis sprints ajoutés par réajustement ; pour chaque sprint : objectif, dates prévues / réelles, statut, tâches, avancement, **évaluation** (score QA, verdict, revues des doyens liées).
  3. **Tâches** : toutes les tâches du projet groupées par sprint (+ « Hors sprint »), création d'une tâche pré-rattachée.
  4. **Réajustements** : registre numéroté `RAJ-<CODE>-NNN` (ajout, modification, report, retrait), motif, impact (délai en jours, budget FCFA, périmètre), statut (proposé → accepté / refusé → intégré), décision du manager tracée, tâches générées.
  5. **Évaluations** : toutes les revues (doyens, QA, audit) du projet, par sprint, avec la décision du manager.
- L'ancienne adresse `/rapports/projets/{code}` redirige (301) vers `/projets/{code}`.
- **Reclassement** `/projets/reclasser` (manager) : tâches sans projet réel, rattachement en masse.

### 3.2 Règles d'exécution

| Règle | Contenu |
|---|---|
| R1 | Toute nouvelle tâche a un `projet_id` (web, API, MCP, mobile). Texte libre accepté en entrée MCP pour compatibilité, **résolu** vers un projet existant ; inconnu → refus 422 avec la liste des codes valides (jamais de création implicite). |
| R2 | Un projet `clos` ou `suspendu` n'accepte pas de nouvelle tâche (sauf manager). |
| R3 | `sprint_id` facultatif mais doit appartenir au même projet. Un sprint `valide` (clos) n'accepte plus de tâche. |
| R4 | Une tâche issue d'un réajustement porte `reajustement_id` ; elle ne peut être créée que si le réajustement est **accepté** par le manager. |
| R5 | Passer une tâche en `en_cours` alors que son sprint est `planifie` passe le sprint en `en_cours` (pas de blocage, traçage). |
| R6 | Un sprint ne passe à `valide` que si toutes ses tâches sont terminées ou reportées par réajustement, et si une évaluation (score) est saisie. |
| R7 | Les décisions (réajustement accepté/refusé, sprint validé) sont **réservées au manager** et journalisées (qui, quand, motif). |

### 3.3 Mobile — mise à jour automatique

1. **Curseur de synchronisation** `GET /api/v1/synchro/curseur` → `{curseur}` = empreinte de `max(updated_at)` des tâches visibles, sous-tâches, commentaires, projets, sprints, réajustements, notifications de l'utilisateur. Réponse de quelques octets (3G).
2. L'application interroge le curseur **toutes les 20 s au premier plan**, **au retour au premier plan** (AppState / `visibilitychange` en PWA) et **à la réception d'une notification** ; si le curseur change → `invalidateQueries()` (toutes les données affichées se rechargent).
3. **Push silencieux** (FCM data / Web Push) `type = maj` envoyé aux personnes concernées après toute écriture (tâche, sous-tâche, commentaire, réajustement, sprint), regroupé (anti-rafale 15 s par utilisateur).
4. Nouvelle rubrique mobile **Projets** (liste + fiche : sprints, tâches, réajustements, évaluations) en lecture ; proposition de réajustement depuis le mobile.
5. La PWA se met à jour seule (service worker) ; l'APK garde le bandeau de nouvelle version existant (pas de mise à jour OTA payante).

## 4. Modèle de données (proposition V0)

```
projets (existant, enrichi)
  + client VARCHAR(120) NULL, objectif TEXT NULL, description TEXT NULL
  + statut ENUM(cadrage, en_cours, suspendu, livre, clos) DEFAULT en_cours
  + mode_gouvernance CHAR(1) NULL (A|B)
  + chef_projet_id FK users NULL ON DELETE SET NULL
  + date_debut DATE NULL, date_cible DATE NULL, date_livraison DATE NULL
  + budget_fcfa BIGINT UNSIGNED NULL
  + depot_git VARCHAR(255) NULL, url_production VARCHAR(255) NULL
  + softDeletes

sprints (nouveau)
  id, projet_id FK RESTRICT, numero SMALLINT, titre, objectif TEXT
  origine ENUM(conception, reajustement), reajustement_id FK NULL
  statut ENUM(planifie, en_cours, en_revue, valide, bloque)
  date_debut_prevue, date_fin_prevue, date_debut_reelle, date_fin_reelle
  score_qa TINYINT NULL, verdict VARCHAR(30) NULL, valide_par FK users NULL, valide_le DATETIME NULL
  timestamps, softDeletes ; UNIQUE(projet_id, numero)

reajustements (nouveau)
  id, projet_id FK RESTRICT, numero SMALLINT (→ RAJ-<CODE>-NNN), UNIQUE(projet_id, numero)
  type ENUM(ajout, modification, report, retrait)
  titre, motif TEXT, perimetre TEXT NULL
  impact_delai_jours SMALLINT NULL (signé), impact_budget_fcfa BIGINT NULL (signé)
  sprint_id FK NULL (sprint visé)
  statut ENUM(propose, accepte, refuse, integre)
  propose_par FK users, decide_par FK users NULL, decide_le DATETIME NULL, motif_decision TEXT NULL
  timestamps, softDeletes

taches (existant)
  + projet_id FK projets RESTRICT (NOT NULL après reprise)
  + sprint_id FK sprints NULL ON DELETE SET NULL
  + reajustement_id FK reajustements NULL ON DELETE SET NULL
  taches.projet (texte) conservé en lecture seule, alimenté par le libellé du projet (compatibilité clients MCP / mobile existants), supprimé dans un lot ultérieur.

revues_doyens (existant)
  + sprint_id FK sprints NULL  → les évaluations d'un sprint sont des revues (pas de table en double)
```

**Reprise des données** : migration qui affecte `projet_id` à chaque tâche via `Projet::cleTache()` (même règle que le rapport actuel, donc aucun changement visible), les tâches non classées vont dans le projet `SANSPROJET` (statut `cadrage`, signalé « à reclasser »). Aucune suppression. Sauvegarde mysqldump avant migration en production.

## 5. Sécurité (pistes à valider G1)

- Création / modification de projet, de sprint, décision de réajustement : **manager seul** (Policy + middleware), journalisées.
- Proposition de réajustement : manager, membres responsables d'une tâche du projet, comptes agents (`mcp:write`).
- Visibilité : un non-manager ne voit que les projets où il a au moins une tâche visible ; la fiche ne montre que ses tâches.
- `synchro/curseur` : empreinte opaque, aucune donnée ; limité (`throttle`), jeton Sanctum `mobile`.
- Push `maj` : aucun contenu métier dans la charge utile.
- Validation stricte (Rule::exists avec contrainte même projet), protection contre l'affectation de masse.

## 6. Lots

| Lot | Contenu | Agents |
|---|---|---|
| L1 | Migrations, modèles, reprise, tests unitaires | db-agent (contrôle le-doyen-bd-kt), dev-agent |
| L2 | Web : menu Projets, fiche à onglets, sprints, réajustements, évaluations, reclassement | dev-agent, design-ui-agent (contrôle le-doyen-design) |
| L3 | Règles R1-R7 dans web / API / MCP (`creer_tache` + nouveaux outils projets, sprints, réajustements) | dev-agent |
| L4 | Mobile : rubrique Projets, curseur + push `maj` | dev-agent (mobile) |
| QA | Suite complète, tests de régression, G2 | qa-agent, expert-cybersecurite-kt |
| Audit | Suivi et échanges | le-doyen-audit-controle-kt |

## 7. Questions ouvertes pour les doyens

1. Garder `taches.projet` (texte) en miroir pendant une transition, ou le supprimer tout de suite ?
2. Évaluations : étendre `revues_doyens` avec `sprint_id`, ou table dédiée ?
3. Synchronisation mobile : curseur + push suffisent-ils, ou faut-il du temps réel (SSE / WebSocket) ? (contexte 3G, coût 0 FCFA)
4. Position du menu et organisation des onglets.

---

## 8. V2 consolidée — 30/11/2026 (après revues des doyens)

| Revue | Verdict | Fichier |
|---|---|---|
| Le-Doyen-BD-KT | Favorable avec réserves, 72/100 | `controle/doyens/PROJETS-001/REVUE_BDD.md` |
| Le-Doyen-KT | Sous réserve, 71/100 | `controle/doyens/PROJETS-001/REVUE_ARCHITECTURE.md` |
| Le-Doyen-Design | Solide, 7,5/10 (9/10 si spécification appliquée) | `controle/doyens/PROJETS-001/REVUE_DESIGN.md` |
| Expert-Cybersécurité (G1) | Favorable avec réserves, 74/100 | `controle/doyens/PROJETS-001/REVUE_SECURITE_G1.md` |

### Arbitrages du project-agent

1. **Synchronisation mobile** : pas de push silencieux (Web Push affiche toujours, FCM data ne réveille pas Expo — doyen-kt + cyber). Table `synchro_versions` (version par utilisateur, augmentée après validation de la transaction par toute écriture qui le concerne, suppressions et retraits d'affectation compris — doyen-bd). Curseur `GET /api/v1/synchro/curseur` = HMAC tronqué à 16 caractères, jeton `mobile` seul, limiteur `synchro` par utilisateur (jamais par IP), `Cache-Control: private, no-store`. Le mobile l'interroge toutes les 20 s au premier plan, au retour au premier plan et à la réception d'une notification visible, puis recharge ses écrans (après vidage de la file hors ligne).
2. **Évaluation d'un sprint** = revue (`revues_doyens.sprint_id`), pas de `score_qa` sur le sprint (doyen-kt, hiérarchie). `sprints.validation_forcee` trace un forçage.
3. **ENUM → VARCHAR(20)** + `Rule::in(config('projets.*'))` + CHECK MySQL (B4). Référence `RAJ-<CODE>-NNN` figée ; code de projet non modifiable dès qu'il porte des tâches (B6). Numérotation sous `lockForUpdate` + unique (B5).
4. **Miroir `taches.projet`** = code du projet, écrit par l'observateur depuis `projet_id`, retiré de `$fillable` (B1, B2, R9). Supprimé au lot E. `Projet::trouver()` : code, clé, libellé, alias ; jamais de création implicite (B3). Le rapport du soir ne crée plus de projet.
5. **Visibilité (S1)** : un projet est visible du chef de projet et des responsables de ses tâches ; créateur seul ne suffit plus. Budget, dépôt, motifs de décision, revues : manager seul (E2).
6. **Décisions (S2, E1)** : créer/clore un projet, valider un sprint, décider un réajustement, reclasser, fusionner = manager, **session web uniquement** en V1 (aucun outil MCP de décision). Décision unique (409 sinon). Journal `projets_evenements` en ajout seul avec canal, jeton, IP (E7).
7. **Compatibilité** : MCP `creer_tache` — `projet` texte résolu, sinon préfixe du titre, sinon 422 avec les codes visibles ; nouvel outil `lister_projets`. APK installée (jeton `mobile`, création sans projet) : préfixe du titre, sinon « Sans projet » à reclasser + manager notifié. Toute autre création dans « Sans projet » est refusée.
8. **Design** : palette d'états unique (config + partial), cartes, 5 onglets = 5 adresses, onglets défilants à 390 px, libellés exacts du §3 de la revue design. DESIGN-3011 n'étant pas commité, PROJETS-001 n'en dépend pas : il réutilise `kt-status data-st` et les jetons `--st-*` existants ; alignement sur `x-page-header` / `x-etat-vide` à la fusion.

### Règles d'exécution V2

| Règle | Contenu |
|---|---|
| R1 | Toute tâche a un projet réel ; « Sans projet » seulement pour la compatibilité APK (à reclasser). |
| R2 | Projet suspendu/clos : pas de nouvelle tâche, sauf manager. |
| R3 | `sprint_id` du même projet et non validé ; sinon 422. |
| R4 | `reajustement_id` : réajustement accepté du même projet. Les tâches sans sprint ni réajustement s'affichent « Hors plan », à régulariser (pas de blocage). |
| R5 | Une tâche lancée démarre son sprint planifié (journalisé). |
| R6 | Valider un sprint : évaluation saisie + toutes les tâches terminées ; tâches « en arrêt » bloquantes ; forçage manager avec motif, journalisé. |
| R7 | Décisions = manager, journalisées, uniques. |
| R8 | Changer le projet d'une tâche = manager (reclassement ≤ 200 tâches, une ligne de journal par tâche). |
| R9 | Le texte `projet` n'est jamais une entrée. |
| R10 | Pas de clôture d'un projet qui porte des tâches non terminées. |
| R11 | Fusion d'un doublon dans le projet retenu (tâches, revues, points, notes ; le doublon devient alias). |

### Lots et calendrier (correction 9 du doyen-kt)

| Lot | Contenu | Cible |
|---|---|---|
| A | Base + reprise, R1/R8/R9, reclassement + fusion, rapport sur `projet_id`, curseur mobile | 30/11-01/12 |
| B | Menu Projets web (liste, fiche, onglets) | 01/12 |
| C | Sprints + évaluations | 01/12 |
| D | Réajustements | 01/12 |
| E | Rubrique Projets mobile native, suppression du miroir texte, autres champs projet (rapports_agents, sessions_agents, ordres_ia) | après adoption de la nouvelle APK |
