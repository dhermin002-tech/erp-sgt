# RAPPORT-PROJETS-001 — Verdict consolidé des doyens

**SGT** : tâche #390 · **Date** : 30/11/2026 · **Mode** : A complet · **GO du manager** : donné le 30/11 pour toute l'exécution jusqu'à la production.

## Avis rendus

| Étape | Doyen | Score | Verdict |
|---|---|---|---|
| Cadrage | Expert-KT | — | Corrections demandées |
| Cadrage | Le-Doyen-BD-KT | 66/100 | Corrections demandées |
| Cadrage | Le-Doyen-KT | — | Validé sous réserve |
| Code (L1) | Le-Doyen-BD-KT | 86/100 | Validé |
| Code (G2) | Expert-Cybersécurité-KT | 80/100 | Favorable avec réserves |
| Code (pages) | Le-Doyen-Design | 6,5/10 | Fragile (avant corrections) |
| Recette | Le-Doyen-Audit-Contrôle-KT | 84/100 | GO sous réserve |
| Re-contrôle (pages) | Le-Doyen-Design | 8,4/10 | Solide |

Règle `/controle-doyens` : verdict consolidé = score le plus bas. Avant corrections : Fragile (design 6,5/10). **Après corrections : Solide / GO sous réserve** — scores retenus 80/100 (cyber), 84/100 (audit), 86/100 (BDD), 8,4/10 (design). Réserve de l'audit (synchronisation des projets) intégrée au script et à l'observateur. Ajustements design restants (repère de l'histogramme, fusion min-height) appliqués.

## Réserves et corrections

| Réf. | Origine | Constat | Correction |
|---|---|---|---|
| R1 | Expert-KT P0 | Variantes du champ projet en production | Référentiel `projets` + alias, clé normalisée + fusions (`config/projets.php`) |
| R2 | Expert-KT P0 / Doyen-KT A5 | GET /rapports-agents (index + show) lisible par tout jeton | Hors manager : ses propres rapports seulement, show 404 |
| R3 | Expert-KT P1 | 403 OAuth sur publier_rapport | `mcp:write` accepté |
| R4 | Expert-KT P1 | Revues falsifiables | Écriture revues/points : manager + agent_ia, auteur forcé |
| R5 | Doyen-BD | Enum, CHECK, instantanés, casse | varchar + Rule::in, CHECK MySQL, unique + upsert, majuscules |
| R6 | Doyen-KT A1/A2/A4/A6 | alias absent, SANSPROJET, fuseau, casse | Colonne alias, ligne SANSPROJET, Africa/Libreville, mutateur |
| R7 | Doyen-KT | Code inconnu créé implicitement | 422 + codes valides (rédacteurs), 404 sinon |
| R8 | Cyber P1-1 | Synthèse du soir visible des membres | Synthèses et rapports d'agents réservés au manager |
| R9 | Cyber P1-2 | Type synthese publiable par un membre | 403 hors manager / agent_ia |
| R10 | Cyber P2 | Tâche d'un autre projet, détail des points issus de revues, regex MCP, throttle | Contrôle tâche/projet, détail masqué, regex + « .. » refusé, 30/min |
| R11 | Doyen-BD P2 | down 000002, clé de synthèse, comptages | whereNotIn, titre sans libellé, wasRecentlyCreated |
| R12 | Design | Impression, tri, chevron, lisibilité, police, boutons, ancres | Corrigés (`_styles`, `index`, `show`, service) |
| R13 | Audit AUD-001 | Référentiel vide jusqu'à 21 h | Synchronisation dans le script de mise en production + observateur à la saisie d'une tâche |
| R14 | Audit AUD-002/003 | Message trompeur pour un membre, impression du layout | Section réservée au manager, barre latérale masquée à l'impression |

Accepté : le retour arrière de la migration 000002 requalifie les synthèses en « quotidien » (AUD-005).
Observation AUD-004 : les comptes agents ne lisent plus que leurs propres rapports par l'API ; le manager (jeton du connecteur) lit tout.

## Tests
- `tests/Feature/Rapports/RapportProjetsTest.php` : 27 tests dédiés.
- Suite complète : voir le compte rendu de mise en production.
- `sgt-mcp-server` : 24/24 (`node --test`), 30 outils.
- Migrations montée / retour / remontée contrôlées sur MySQL local.

## Mise en production
Script : `controle/doyens/RAPPORT-PROJETS-001/rapport001.sh` (sauvegarde vérifiée, contrôle MySQL ≥ 8.0.16, migrations, contrôles de schéma, fumée, premier relevé, passerelle MCP, retour arrière automatique code + base).

Ces avis sont consultatifs. Le manager a donné son GO.

## Mise en production — 30/11/2026 (GO du manager)
1. **02:18 UTC — `rapport001.sh 8b079ea`** (code 0) : sauvegarde de la base (908 Ko, 27 tables, SHA-256 `427b3321…adf2fe22`), étiquette `avant-rapport001`, MySQL 8.0.46, 2 migrations, schéma contrôlé (5 tables, SANSPROJET, 2 contraintes CHECK, `rapports_agents.type` varchar(20)) ; `/up`, `/login`, `/app/` 200 ; `/rapports/projets` sans session 302 ; `/api/v1/me` et `/api/v1/projets` sans jeton 401 ; planification 21:00 Africa/Libreville ; premier relevé ; passerelle `sgt-mcp-v2` redémarrée avec les 6 outils (`275b6c3`) ; services actifs.
2. **02:39 UTC — `rapport001b.sh 6353a62`** (code 0) : projet déduit du titre quand le champ est vide (204 → 45 tâches sans projet), fusions et libellés ; 31 projets ; pages rendues 200 pour le manager, aucune erreur au journal.
- Suite complète sur l'arbre déployé : 235/235. MCP : 24/24. Fichiers temporaires supprimés de `/tmp`.
