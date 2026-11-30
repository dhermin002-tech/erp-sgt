# REVIEW.md — SGT KayTech

## Revue du 30/11/2026 — PROJETS-001 (SGT #394), audit du suivi et des échanges
**Demandé par** : manager, via Project-Agent · **Réviseur** : Le-Doyen-Audit-Contrôle-KT (AUDIT-6V, 8 sondes hors dépôt)
**Verdict** : NO-GO technique en l'état, GO conditionnel — 66/100 (traçabilité 66, échanges 70, reprise 70, gouvernance 55) ; aucun P0, 5 P1.
**Risques identifiés** : AUD-001 archivage contournant R6 ; AUD-002 sprint changé sans contrôle ni journal ; AUD-003 changement de projet possible par jeton MCP du manager (infirme « S2 levée » de la G2) ; AUD-004 membres bloqués sur leurs tâches « Sans projet » ; AUD-005 plan de conception non alimentable par le project-agent (décision du manager).
**Corrections appliquées** : AUD-001 à 004 corrigés ; P2 AUD-006 (notification des propositions), AUD-007 (mobile réveillé à l'archivage), AUD-008 (réajustement retiré au reclassement), AUD-010 (synchro sans indicateur bloquant), AUD-011 (reprise relançable, retour arrière qui retire les projets créés) ; outil MCP `modifier_tache` sans changement de projet ; 6 tests ; suite 275/275.
**Restent** : AUD-005 (décision), AUD-009 (journal protégé seulement côté ORM), AUD-012 (NOT NULL après reclassement), AUD-013 (appartenance d'un nouvel arrivant), répétition de la reprise sur une copie du dump de production avant GO.

## Revue du 30/11/2026 — PROJETS-001 (SGT #394), Security Gate G2 (fin de sprint)
**Demandé par** : Project-Agent · **Réviseur** : Expert-Cybersécurité-KT
**Contexte** : code des lots L1-L4 (branche feature/projets-001), MCP et mobile
**Verdict** : Favorable avec réserves ⚠️ — 81/100 (avis consultatif, décision au manager)
**Points validés** : S2 levée (aucune décision par API/MCP) ; E1, E3, E4, E5, E7 conformes ; aucun `{!! !!}`, CSRF sur les 15 formulaires ; `composer audit` 0.
**Risques identifiés** : C1 fuite d'existence des projets par projet_id / préfixe du titre ; C2 limiteurs à clé partagée ; C3 évaluations de sprint visibles du membre ; C4 note écrite par un créateur seul ; `npm audit` MCP : 1 critique + 9 hautes (antérieures au lot, lot DEPS dédié à prévoir).
**Corrections appliquées** : C1-C4 corrigées + recommandations (proposition API alignée sur le web, motif_statut validé, noreferrer, verrou sur « intégré », synchro sans indicateur bloquant) ; 6 tests ajoutés ; suite complète 269/269.

## Revue du 30/11/2026 — PROJETS-001 (SGT #394), revues de conception (mode A)
**Demandé par** : Project-Agent (demande du manager : refonte du suivi par projet)
**Réviseurs** : Le-Doyen-BD-KT · Le-Doyen-KT · Le-Doyen-Design · Expert-Cybersécurité-KT (G1)
**Contexte** : schéma directeur V0 (`PROJETS_001_SCHEMA_DIRECTEUR.md`)
**Verdicts** : BDD favorable avec réserves 72/100 · Architecture sous réserve 71/100 · Design solide 7,5/10 · Sécurité G1 favorable avec réserves 74/100
**Points validés** : découpage projets/sprints/réajustements 3FN ; constat C1-C6 ; reprise du « Rapport par projet » comme vue d'ensemble.
**Risques identifiés** : projets fantômes par miroir texte (8 libellés sur 20 non réversibles) ; APK installées cassées par un projet obligatoire strict ; push silencieux inopérant ; auto-inscription à un projet (S1) ; décision par assistant IA (S2) ; limiteur partagé (S3).
**Corrections appliquées** : toutes intégrées dans la V2 (§8) — miroir = code, résolution sans création, VARCHAR + Rule::in, numérotation sous verrou, compteur de version par utilisateur, décisions web uniquement, visibilité par appartenance, limiteur `synchro` par utilisateur, fusion R11, R8-R10. Rapports : `controle/doyens/PROJETS-001/`.

## Revue du 18/06/2026 — Expert-KT + qa-agent (mode allégé)
**Demandé par** : Project-Agent (bug prod : impossible de valider sous-tâches/tâches)
**Contexte** : Le manager ne pouvait valider ni sous-tâches ni tâches ; clic sans effet, aucune alerte.

**Diagnostic Expert-KT** : backend vert (tests) + clic sans effet = problème runtime navigateur ou
chaîne de livraison, pas le code métier. Protocole imposé : isoler par couche (environnement →
réseau → console JS → version déployée), aucune supposition.

**Cause racine identifiée** : `const csrfToken` redéclaré dans `taches/show.blade.php`
(`@push('scripts')`) alors que `layouts/app.blade.php` le déclare déjà au niveau global →
`SyntaxError: Identifier 'csrfToken' has already been declared` → tout le bloc `<script>` de la
page rejeté → fonctions de validation jamais définies. Bug présent depuis toujours.

**Verdict** : Résolu ✅ — confirmé en production par l'utilisateur après déploiement + view:clear + Ctrl+F5.

**Points validés** :
- Suppression de la redéclaration `csrfToken` (commit 04c3cd0) — LE fix bloquant
- Fin de l'archivage automatique sur "terminé" + section "Terminées" dépliable + bouton Archiver (e103074)
- Durcissement AJAX sgtFetch : surface 419/403/500 au lieu de les avaler (ff123f2)
- Test garde-fou : `const csrfToken` doit apparaître 1 seule fois dans le HTML rendu

**Risques identifiés / dette** :
- Pas de CI/CD de déploiement (deploy 100% manuel, SSH par mot de passe) → risque de "code poussé mais non déployé"
- Pas de test JS exécuté (Dusk présent mais non lancé en CI) → les SyntaxError JS passent sous le radar des tests PHPUnit

**Corrections appliquées** : 3 commits déployés en prod ; 5 tests ajoutés (144 verts) ; leçon
mémorisée (err-js-const-redeclare).

**Recommandations qa-agent (backlog)** :
1. Ajouter un workflow GitHub Actions de déploiement (git pull + view:clear + smoke test) déclenché sur push main.
2. Ajouter au moins 1 test Dusk sur la page tâche (cocher sous-tâche, changer statut) pour couvrir le JS.

## Revue du 28/11/2026 — DEPS-001 (bibliothèques serveur)
**Demandé par** : session de contrôle (/controle-doyens)
**Réviseurs** : Le-Doyen-KT (74, corrections demandées), Expert-Cybersécurité-KT (92, favorable avec réserves), Le-Doyen-Audit (86, sous réserve)
**Contexte** : `b5b8613`, composer.lock seul. laravel/framework 13.14 → 13.44.1, composer audit 42 → 0, 207/207.
**Verdict** : Corrections demandées ❌ sur le script de mise en production, puis Validé sous réserve ⚠️ après corrections.
**Points validés** : audit à 0, l'avis critique TokenGuard ne concernait pas SGT (session web et Sanctum), suite complète relancée par l'audit, php8.3 du VPS compatible.
**Risques identifiés** : retour arrière interrompu par `set -e` (bloquant), migration non protégée, notifications non contrôlées. Le message de commit omet trois montées majeures indirectes : brick/math 1.0, uri-template 2, hamcrest 3 (développement).
**Corrections appliquées** : voir `controle/DEPS-001_VERDICT.md`, R1 à R8.

## Revue du 30/11/2026 — RAPPORT-PROJETS-001 (rubrique Rapport par projet, SGT #390)
**Demandé par** : Project-Agent (mode A complet, GO global du manager le 30/11)
**Réviseurs** : Expert-KT, Le-Doyen-BD-KT, Le-Doyen-KT (cadrage) ; Expert-Cybersécurité-KT (G2), Le-Doyen-BD-KT, Le-Doyen-Design, Le-Doyen-Audit-Contrôle-KT (contrôle du code)
**Contexte** : portefeuille par projet, fiche (avancement par grand titre, revues des doyens, points d'attention, notes, évolution), rapport du soir planifié, API v1 /projets, 6 outils MCP, correctifs /rapports-agents.

| Étape | Réviseur | Verdict |
|---|---|---|
| Cadrage | Expert-KT | Corrections demandées ⚠️ |
| Cadrage | Le-Doyen-BD-KT | 66/100 — Corrections demandées ⚠️ |
| Cadrage | Le-Doyen-KT | Validé sous réserve ⚠️ |
| Code | Le-Doyen-BD-KT | 86/100 — Validé ✅ |
| Code | Expert-Cybersécurité-KT (G2) | 80/100 — Favorable avec réserves ⚠️ |
| Code | Le-Doyen-Design | 6,5/10 — Fragile ⚠️ |
| Recette | Le-Doyen-Audit-Contrôle-KT | 84/100 — GO sous réserve ⚠️ (synchronisation des projets à la mise en production : intégrée) |

**Points validés** : tables dédiées (pas d'extension de rapports_agents) ; référentiel `projets` + alias, clé normalisée en majuscules et fusions (`config/projets.php`) sans réécrire `taches.projet` ; verdict/gravité en varchar + Rule::in ; CHECK MySQL ; instantanés unique(projet_id, jour) + upsert ; jour en Africa/Libreville ; vues sans `{!! !!}`.
**Risques identifiés** : variantes du champ projet en production ; fuite GET /rapports-agents (index + show) ; 403 OAuth sur publier_rapport ; revues falsifiables ; synthèse du soir exposant aux membres des tâches et revues invisibles ; type « synthese » publiable par un membre ; impression défaillante ; projets en rouge non mis en tête.
**Corrections appliquées** : toutes les réserves P0/P1 et les P2 listées (cloisonnement rapports-agents, mcp:write accepté, écriture revues/points réservée manager + agent_ia avec auteur forcé, code inconnu 422 pour rédacteurs / 404 sinon, tâche d'un autre projet refusée, synthèses et rapports d'agents réservés au manager, détail des points issus de revues masqué aux membres, regex MCP, throttle 30/min, down de 000002 sur toutes les valeurs, clé de synthèse sans libellé ; impression couleurs + ouverture des sections, tri rouge d'abord + libellé d'état, chevron, point levé lisible, police de la charte, boutons 40 px, ancres). 26 tests dédiés.
