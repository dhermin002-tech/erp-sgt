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

## Revue du 01/12/2026 — NOTIF-ORDRES-001 (SGT #389) — Étape 2
**Demandé par** : Project-Agent
**Réviseur** : Expert-KT
**Contexte** : schéma directeur V0 `NOTIF_ORDRES_001_CADRAGE.md` (3 lots), relu contre le code existant
**Verdict** : Corrections demandées ⚠️ (plan validé sur le fond, 6 corrections à intégrer en V1)

**Points validés (7 axes)**
1. Technique : bon point d'ancrage. Le SGT a déjà la chaîne file d'attente → job → transport (`NotificationPush`, `EnvoyerNotificationPush` 3 essais/30 s, `afterCommit`) et un événement `ordreRendu`. Le lot 1 se branche dessus sans nouvelle infrastructure.
2. Métier : couvre les deux besoins (être prévenu / donner un ordre) en réutilisant les Ordres IA déjà en production.
3. Budget : 0 FCFA confirmé (Bot API Telegram, CallMeBot, Planificateur Windows). Le seul coût est le quota Claude consommé par les ordres.
4. Contexte local : file + 3 essais adaptés à la connexion instable ; l'ordre reste en attente pendant une coupure SEEG.
5. Sécurité : les fondations existent (seul le manager émet, `OrdresIa::emettre`, prise atomique avec 409, liste blanche `config/ordres_ia.php`). À compléter, voir corrections.
6. Maintenabilité : Laravel côté SGT, un seul petit programme côté PC.
7. Faisabilité : lot 1 ≈ 1 session, lot 2 ≈ 2 sessions, lot 3 reporté — réaliste.

**Risques identifiés et corrections demandées**
- **P0 — Arbre de travail partagé.** Le 30/11, `erp.sgt` contenait des modifications non enregistrées d'une autre session. L'exécuteur ne doit **jamais** travailler dans le dossier principal : un `git worktree` dédié par ordre (`../<projet>_ordre<n°>`), base de test dédiée, suppression du worktree après fusion.
- **P0 — Liste blanche trop large pour l'exécution automatique.** `config/ordres_ia.php` contient `erp_supmanagement` (ERP en production Sup'ISTEM, données d'étudiants). Ajouter une seconde liste `execution_auto` (au départ : `erp.sgt`, `sgt-mcp-server`, `sgt_mobile`) ; les autres projets restent « ordre affiché à l'ouverture de session » uniquement.
- **P1 — Permissions de `claude -p`.** Pas de `--dangerously-skip-permissions`. Liste d'outils autorisés explicite (lecture, édition, `php artisan test`, `git` sans `push`), pas de `ssh`, pas d'accès réseau sortant hors SGT ; durée max et budget de tours fixés.
- **P1 — Jeton de l'exécuteur.** Compte agent dédié avec un jeton Sanctum aux seules permissions nécessaires (`mcp:read` + prendre/rendre compte), stocké dans le Gestionnaire d'identifiants Windows, pas dans un `.env` en clair. Vérifier que les routes `prendre`/`rendre-compte` acceptent bien cette permission (leçon ERR-API-003 du 30/11).
- **P1 — Canal externe séparé du push.** Ne pas réutiliser `TransportPush` (lié à un appareil, qu'il supprime si l'envoi échoue). Créer une interface `CanalExterne` (Telegram, CallMeBot) et un job `EnvoyerMessageExterne` sur la même file, appelés depuis `NotificationPush` (tâche terminée, `ordreRendu`).
- **P2 — Clé CallMeBot dans l'URL.** Ne jamais journaliser l'URL complète (logs Laravel et exceptions Guzzle) ; masquer la clé.

**Options étudiées pour l'exécuteur (lot 2)**
- A — PC du manager + Planificateur Windows : 0 FCFA, accès aux dépôts locaux, dépend du PC allumé. **Recommandée.**
- B — VPS : toujours disponible, mais il faudrait y copier les dépôts et une session Claude ; surface d'attaque en production. Rejetée pour l'instant.
- C — Sessions Claude dans le cloud (planifiées) : pas d'accès aux dépôts locaux non poussés. Option future.

**Schéma V1** : V0 + les 6 corrections ci-dessus.

## Revue du 01/12/2026 — NOTIF-ORDRES-001 (SGT #389) — Étape 3
**Demandé par** : Project-Agent
**Réviseur** : Le-Doyen-KT
**Contexte** : contre-vérification du cadrage V0 et de la revue Expert-KT (V1)
**Verdict** : Validé sous réserve ⚠️ — les 6 corrections Expert-KT sont confirmées, plus 6 réserves

**Les 3 temps**
- Court terme : le lot 1 apporte une valeur immédiate et sans risque. Le lot 2 est le vrai sujet de risque.
- Moyen terme : un exécuteur maison reste maintenable s'il est petit et remplaçable.
- Long terme : Claude Code évolue vite (pilotage à distance, tâches planifiées dans le cloud). Le risque est de construire un orchestrateur qui deviendra inutile ; il doit donc rester mince.

**Angles morts relevés**
1. **Titres de tâches = données personnelles.** Les titres SGT contiennent des noms (enseignants, étudiants, clients). Telegram (pour un bot, pas de chiffrement de bout en bout) et CallMeBot (service tiers) voient le texte. Message par défaut : n° SGT + projet + statut + lien. Titre affiché seulement si le manager l'active, et jamais le rapport complet sur WhatsApp.
2. **Doublon avec le push existant.** Le SGT notifie déjà par push web et PWA (`ordreRendu`, assignation). Telegram complète le push sans le remplacer : mêmes événements, même point d'entrée `NotificationPush`, une préférence par canal.
3. **L'exécuteur invisible.** Si le PC est éteint (arrêts brutaux connus sur le poste), l'ordre attend sans que le manager le sache. Exiger un signal de vie : l'exécuteur se déclare toutes les 2 minutes au SGT, et `/ordre` répond « PC hors ligne, ordre en attente » quand le dernier signal date de plus de 5 minutes.
4. **Quota partagé.** `claude -p` consomme le même abonnement que les sessions de travail. Plafond d'ordres par jour (5 au départ) et refus clair au-delà.
5. **Déploiement progressif du lot 2.** Lot 2a : ordres d'analyse seulement (lecture, rapport, aucun fichier modifié). Lot 2b : modifications dans un worktree, après 2 semaines sans incident en 2a.
6. **Dépendance CallMeBot.** Service gratuit sans garantie : canal facultatif, qui échoue sans bloquer (pas de nouvel essai au-delà de 3, aucune alerte en boucle).

**Dette technique à éviter**
- L'exécuteur doit rester sous environ 300 lignes, sans base locale : l'état vit dans le SGT (source unique).
- Aucun secret dans les dépôts ni dans les arguments de ligne de commande (visibles dans la liste des processus).

**Réalisme des délais** : lot 1 en 1 session, lot 2a en 1 session, lot 2b en 1 session après la période d'observation. Pas de date ferme tant que le bot et la clé ne sont pas fournis (#2073).

**Décision : VALIDÉ SOUS RÉSERVE**, passage au plan V2 = V0 + 6 corrections Expert-KT + 6 réserves du Doyen + exigences G1 de sécurité.

## Revue du 01/12/2026 — NOTIF-ORDRES-001 (SGT #389) — Security Gate G1
**Demandé par** : Project-Agent
**Réviseur** : Expert-Cybersécurité-KT (consultatif)
**Contexte** : cadrage + code existant des Ordres IA, du hook et des rapports d'agents (lecture seule)
**Verdict** : Favorable avec réserves ⚠️ — lot 1 favorable sous P0-2 ; lot 2 favorable seulement après P0-1, P0-3, P0-4, P0-5 (+ G2 sur l'exécuteur) ; lot 3 à revoir à son cadrage
**Faille constatée sur l'existant (vérifiée)** : `routes/api.php:116` accepte `ability:mcp:write` pour `POST /ordres-ia` et `OrdreIaController.php:39` ne contrôle que `isManager()` : un assistant IA détenant le jeton MCP du manager peut émettre un ordre. Sans danger aujourd'hui, mais avec le lot 2 cela devient une exécution de code sur le PC.
**Exigences P0** : P0-1 émission réservée à un humain (ou, à défaut, confirmation humaine Telegram obligatoire avant toute exécution — arbitrage du manager) + canal et jeton tracés ; P0-2 aucune fuite de la clé CallMeBot / du jeton Telegram dans laravel.log et failed_jobs (test) ; P0-3 exécuteur sous un compte Windows standard dédié, sans accès à ~/.ssh, /etc/sgt, .env de production ni identifiants de push, `--allowedTools` fermé, jamais de contournement des permissions ; P0-4 confirmation Telegram avec consigne complète + empreinte, nonce à usage unique, from.id = chat.id = manager, chat privé, non transféré ; P0-5 protection de `main` sur GitHub.
**Exigences P1/P2** : ordre périmé après 24 h ; table de correspondance projet → chemin absolu ; /annuler relu entre étapes et arrêt de tout l'arbre de processus ; jetons en DPAPI ; jeton d'un compte agent ; TOTP plutôt que PIN ; messages en texte brut ; webhook Meta signé (lot 3) ; journal 90 jours ; relire `sauvegarderFichierMd` (champ projet dans un chemin, `RapportAgentApiController.php:92`).
**Points solides** : prise atomique liée à la session, liste blanche, consigne non modifiable après émission, échappement Blade, hook qui n'injecte jamais la consigne.
**À croiser** : volet données personnelles (envois vers Telegram/Meta) → expert-juridique-kt.
**Corrections appliquées** : intégrées au plan V2 (`NOTIF_ORDRES_001_CADRAGE.md`, § 7). Décision GO / NO-GO : manager.

## Revue du 03/12/2026 — CP-A1 SEC-R10-001 (SGT #400), contrôle des doyens
**Demandé par** : Project-Agent (/controle-doyens)
**Réviseurs** : le-doyen-kt 84 · expert-cybersecurite-kt 86 (G2 favorable avec réserves) · le-doyen-audit-controle-kt 82 · le-doyen-design 72 (Solide) · expert-controle-editorial-conformite 88 — rendus fiables 5/5
**Contexte** : R7 confirmation du mot de passe, R4 motif 403 passerelle (c4b6f6b), D2 comptes de service ; commit contrôlé 30e4b64, non poussé
**Verdict** : Validé sous réserve ⚠️ — 72/100 (aucun bloquant)
**Points validés** : suite complète relancée 416/416 et passerelle 34/34 ; aucun compte de service ne clôture, archive, supprime ou lève une tâche provisoire, ne crée de membre ni ne change de rôle ; fichiers interdits intacts ; 35 outils MCP couverts
**Risques identifiés** : R1 contournement de R7 (marqueur + clôture en une requête) ; R2 panne silencieuse de la fiche web (423) ; R3 archivage par compte de service ; R4 jetons Codex à révoquer dans la fenêtre de déploiement ; R5 PWA à adapter (décision manager) ; R6 écran de confirmation (48 px, couleur, 429, erreur) ; R7 libellé ; R8 preuve JUnit
**Corrections appliquées** : aucune à ce stade — à traiter par l'exécutant (CP-A2), voir `controle/CP-A1_VERDICT.md`
**Décision du manager (03/12/2026)** : R3 — suppression interdite aux comptes de service comme l'archivage ; R5 — ERP et PWA déployés ensemble ; GO conditionnel après R1, R3, R4 et R5, vérifiés au contrôle CP-A2.

## Revue du 03/12/2026 — CP-A2 (SGT #400 SEC-R10-001)
**Demandé par** : Project-Agent (/controle-doyens)
**Réviseurs** : le-doyen-kt 78, expert-cybersecurite-kt 78, le-doyen-audit-controle-kt 86, le-doyen-design 80, expert-controle-editorial-conformite 93
**Contexte** : ERP 8ec829c + PWA b215b29 — conditions du GO du manager (R1, R3, R4, R5)
**Verdict** : Corrections demandées ⚠️ — 78/100
**Points validés** : R2, R3 (archivage, suppression, restauration), R6, R7, R8
**Risques identifiés** : B1 R1 contournable en deux PATCH partiels ; B2 file PWA bloquée par une action refusée ; R4 ordre du CADRAGE § 11 inexécutable ; compte de service peut réécrire une tâche humaine (décision manager)
**Corrections appliquées** : à faire en CP-A3 — détail dans controle/CP-A2_VERDICT.md
**Décision du manager (03/12/2026)** : modification d'une tâche 100 % humaine par un compte de service interdite (même règle que l'archivage) — B3 du CP-A3.

## Revue du 03/12/2026 — CP-A3 (SGT #400 SEC-R10-001)
**Demandé par** : Project-Agent (/controle-doyens)
**Réviseurs** : le-doyen-kt 89, expert-cybersecurite-kt 88 (G2 favorable avec réserves), le-doyen-audit-controle-kt 89, le-doyen-design 82, expert-controle-editorial-conformite 97 — rendus fiables 5/5
**Contexte** : ERP 00adc45 + PWA d341dfd — B1, B2, B3 (décision manager), R4, finitions
**Verdict** : Validé sous réserve ⚠️ — 82/100 (aucun bloquant)
**Points validés** : B1 (état fusionné, 4 cas), B2 (file PWA débloquée, 423 sur geste), B3 (update sous verrou, statut, progression, sous-tâches, synchronisation, dernier agent), R3 maintenu, R4 procédure et commande présentes, message 429 commun ; ERP 428/428 et PWA 72/72 relancés par l'audit
**Risques identifiés** : R1 garde limitée aux comptes de service (dev-agent modifie une tâche humaine) ; R2 compte de service compté comme agent responsable ; R3 commentaires/rapports API sur tâche humaine ; R4 outillage jetons (last_used_at, propriétaire, jeton mcp-sgt) ; R5 confirmation redemandée après levée ; R6 test 423 archivage ; R7 page 429 hors charte
**Corrections appliquées** : à décider (R1-R3 manager) et à faire (R4-R7) — détail dans controle/CP-A3_VERDICT.md

## Revue du 04/12/2026 — CP-A4 (SGT #400 SEC-R10-001), contrôle final
**Demandé par** : Project-Agent (/controle-doyens), correctif codé en session principale (laravel-php, expert-kt), sans Codex
**Réviseurs** : le-doyen-kt 92, expert-cybersecurite-kt 90 (G2 favorable avec réserves), le-doyen-audit-controle-kt 88, le-doyen-design 88, expert-controle-editorial-conformite 97 — rendus fiables 5/5
**Contexte** : ERP 4843c8d + PWA 1942335 — décisions du manager R1-R3 (03/12), R4-R7 et mineures du CP-A3
**Verdict** : Validé sous réserve ⚠️ — 88/100 (aucun bloquant)
**Points validés** : règle unique « un agent IA n'écrit rien sur une tâche entièrement humaine », compte de service jamais compté comme agent responsable, commentaires et rapports alignés, verrous, commande des jetons, confirmation après levée, page 429 invité
**Risques identifiés** : ordre auto-adressé (contournement de R3), ordre des boutons, capture PWA, changements non commités pendant l'audit
**Corrections appliquées** : ea27da8 (garde à l'émission d'ordre + test) et 212d367 (bandeau, 408) ; ERP 437/437, PWA 75/75 ; détail dans controle/CP-A4_VERDICT.md

## Mise en production SEC-R10-001 — 04/12/2026
**Demandé par** : manager (« tu as mon Go pour tout »)
**Exécution** : session principale (Claude compte 2), contrôle SGT par expert-project-agent (cas A)
**Verdict de référence** : CP-A4 validé sous réserve 88/100, réserves levées (controle/CP-A4_VERDICT.md)
**Déployé** :
- ERP main 14d8400 sur le VPS, migration du marquage provisoire appliquée ; sauvegarde préalable sgt_20261204_012656.sql.gz
- PWA main 212d367 dans /app/ (ancienne version : app-old-20261204)
- Passerelle MCP feature/mcp-v2 1cc485b (motif des refus 403 transmis à l'agent)
**Bascule des jetons (CADRAGE § 11)** : jetons de service #133, #134, #135 (90 jours, échéance 04/03/2027) ; jeton manager mcp-sgt #4 révoqué ; variables Windows de l'ancien jeton supprimées ; lanceur local hors Git (C:/Users/dherm/.sgt-jetons/lancer.mjs) qui choisit le jeton selon le compte.
**Recette en ligne** : /up 200 ; connexion web et PWA sans erreur ; lecture MCP pour les 3 comptes ; connecteur claude.ai (OAuth) OK ; ancien jeton refusé (401) ; refus 403 motivé sur une tâche entièrement humaine (#357).
**SGT** : #400 terminée, 100 %, commentaire de contrôle « Conforme ».
