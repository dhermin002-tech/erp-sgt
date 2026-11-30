# REVUE ARCHITECTURE — PROJETS-001 (SGT #394) — Étape 3, contre-vérification Le-Doyen-KT

**Date** : 30/11/2026 · **Réviseur** : le-doyen-kt (CTO) · **Mode** : A COMPLET · **Lecture seule** (aucun fichier modifié hors ce rapport)
**Pièces lues** : PROJETS_001_SCHEMA_DIRECTEUR.md, Projet.php, RapportProjetService.php, config/projets.php, config/ordres_ia.php, Api/TacheApiController.php ; mobile : cache.ts, push.ts, AutresOnglets.tsx, sgt.ts, horsLigne.ts, scripts/service-worker.js ; MCP : src/tools.js.

## DÉCISION : SOUS RÉSERVE — 71/100

Le diagnostic (C1-C6) est juste et le modèle de données est sain (FK, numérotation par projet, pas de table d'évaluation en double). Mais le plan **casse des clients déjà installés**, mise sur un **push silencieux qui ne fonctionne pas** sur nos deux plateformes, oublie **la fusion des doublons** (le cœur du désordre) et vise V0→V2 en 2 jours. Corrections ci-dessous avant toute ligne de code.

| Axe | Note |
|---|---|
| Modèle de données | 17/20 |
| Règles d'exécution | 13/20 |
| Compatibilité clients (MCP, APK, PWA) | 9/20 |
| Synchronisation mobile | 11/15 |
| Découpage / réalisme | 12/15 |
| Sécurité / traçabilité / reprise des données | 9/10 |
| **Total** | **71/100** |

## 1. Les 6 points

**Angles morts**
1. **APK installés** : `creerTache(titre, responsables)` (sgt.ts l.118) n'envoie **aucun projet**. R1 strict = 422 sur tous les téléphones jusqu'à une nouvelle APK, que seul le manager signe. Rupture de service garantie.
2. **Fusion de projets absente** : SUPISTEM / ERPSUPISTEM / PORTAILSUPISTEM existent déjà comme projets distincts. Sans opération « Fusionner A dans B » (tâches, alias, revues, points, notes, instantanés), le reclassement ne fait que déplacer le désordre.
3. **Curseur `max(updated_at)`** : ne voit ni les suppressions physiques (commentaire, sous-tâche), ni un retrait d'assignation (la tâche sort du périmètre visible, le max ne bouge pas ou baisse). Faux « rien n'a changé ».
4. **Push silencieux** : Web Push impose `userVisibleOnly` (Chrome affiche sinon « site mis à jour en arrière-plan ») et notre service-worker (l.49-63) affiche **chaque** push ; FCM data-only ne réveille pas le JS Expo en arrière-plan sans tâche TaskManager, et `setNotificationHandler` (push.ts) afficherait une bannière « maj » au premier plan. → spam ou rien.
5. **Quatre référentiels « projet »** : `taches.projet`, `rapports_agents.projet`, `sessions_agents.projet` (texte 100 car.) et `ordres_ia.projets` (dossiers). Le schéma n'en traite qu'un.
6. **Modification d'une tâche** : `TacheApiController@update` (l.145) accepte encore `projet` texte → désynchronisation miroir / `projet_id`. Déplacer une tâche de projet doit aussi vider `sprint_id`.
7. **SANSPROJET** : si R1 l'accepte comme cible, agents et APK y déverseront tout → le désordre renaît sous un autre nom.
8. **Soft delete de projet** : `RESTRICT` ne joue pas sur un `deleted_at` ; il faut un garde applicatif (projet avec tâches = pas d'archivage).
9. **Mutateur `code`** : les fusions s'appliquent à l'écriture ; créer « SUPMANAGEMENT » donne silencieusement SUPISTEM. À afficher dans le formulaire.

**Choix challengés**
- `sprints.score_qa` + `revues_doyens.sprint_id` = deux sources du même score. Le score vient de la revue (domaine `qa`) ; le sprint ne porte que la **décision** (verdict, valide_par, valide_le).
- Push `maj` : retiré de la V1 (voir § 2). Le gain réel est nul : au premier plan le sondage suffit, en arrière-plan le JS ne tourne pas, au retour AppState rafraîchit.
- `numero` de réajustement : calcul `max+1` sous verrou (`lockForUpdate`) + UNIQUE, sinon collision quand deux agents proposent en même temps.

**Dette technique**
- `Projet::libelleDe()` (devinette par préfixe/mot-clé) doit sortir du chemin d'écriture : il ne sert plus qu'à la **reprise** et au repli APK transitoire.
- `RapportProjetService` regroupe en mémoire via `cleTache()` ; passer à `projet_id` en SQL (`groupBy`, `withCount`) avec **test d'équivalence** des chiffres avant/après (même avancement, même portefeuille).
- Miroir `taches.projet` : écrit uniquement par un événement `saving` du modèle depuis `projet->libelle`, jamais depuis l'entrée. Suppression programmée quand plus aucune APK < version N n'appelle l'API (journal des versions).

**Réalisme (02/12/2026, un développeur IA)** : V0→V2 complet = 10 à 12 jours-homme réels (5 tables touchées, 4 surfaces, 5 revues de doyens, G2, QA). Tenable au 02/12 : **Lot A** uniquement. Sprints/réajustements/évaluations web ≈ 08-09/12. Rubrique Projets mobile = prochaine APK (signature manager).

**Contre-proposition** : livrer d'abord « le référentiel imposé + rafraîchissement mobile », sans sprints ; les sprints et réajustements viennent ensuite sur une base propre (voir § 2 lots).

## 2. Avis tranchés

**Question 3 — curseur vs SSE/WebSocket** : **curseur, sans push silencieux, sans temps réel.** SSE/WebSocket = connexion longue tenue par PHP-FPM ou un démon Reverb de plus à superviser, coupée à chaque bascule 3G, pour un SGT dont les données changent à l'échelle de la minute. Refusé. Retenu :
- curseur = **compteur de version par utilisateur** (`synchro_versions(user_id, version)`), incrémenté par un observer unique sur tâches, sous-tâches, commentaires, responsables, projets, sprints, réajustements, notifications (y compris suppressions et retraits d'assignation) ; lecture O(1), réponse < 100 octets, `throttle:60,1`, jeton `mobile` ;
- sondage **20 s au premier plan seulement**, arrêté hors ligne (`onlineManager`), immédiat au retour AppState / `visibilitychange` (`focusManager`) et à la réception d'une notification **visible** existante ; changement → `invalidateQueries({ refetchType: 'active' })`, **après** vidage de la file hors ligne (horsLigne.ts) ;
- coût : ≈ 180 requêtes/h/utilisateur actif, < 0,2 Mo/h. Acceptable en 3G, 0 FCFA.

**Règles R1-R7**
- R1 : bonne, mais **SANSPROJET interdit comme cible** de création ; repli transitoire pour l'APK (cf. compatibilité). Ajouter : `projet` absent côté MCP → essai `libelleDe(titre)` (les agents mettent `[PROJET]` en préfixe) → s'il résout un projet existant, accepté ; sinon 422 + liste des codes.
- R2, R3, R5, R7 : justes, garder.
- R4 : trop rigide pour un agent qui découvre un besoin en cours d'exécution. Garder la règle, mais permettre au manager « accepter et générer les tâches » en un clic, et compter les tâches créées après `date_debut` sans sprint ni réajustement comme **« ajouts non formalisés »** affichés dans l'onglet Réajustements (régularisation, pas blocage).
- R6 : préciser `en_arret` (bloquant) et donner au manager un forçage motivé et journalisé.
- **Manquantes** : R8 changement de projet d'une tâche = manager seul, vide `sprint_id`, journalisé ; R9 le miroir texte n'est jamais une entrée ; R10 un projet avec tâches ne s'archive pas ; R11 fusion de projets = manager, journalisée, irréversible seulement après sauvegarde.

**Compatibilité clients**
- **MCP `creer_tache`** : accepte `projet` texte, résolu par `Projet::trouver()` (code + alias + fusions). La passerelle est redéployable le jour même : mettre à jour sa description (« code obligatoire ») et ajouter `lister_projets`. `modifier_tache` : `projet` résolu ou 422, jamais écrit en texte.
- **APK installée** : création sans projet → `libelleDe(titre)` sinon SANSPROJET marqué « à reclasser » + notification au manager, **uniquement** pour les jetons `mobile` de version < N (en-tête `X-App-Version`). Les filtres texte `projet` (sgt.ts `Filtres`) restent acceptés et résolus vers `projet_id`. Réponses API : garder `projet` (libellé) et ajouter `projet_id`, `projet_code` (Zod mobile tolère les champs en plus).
- **PWA** : à jour seule ; reçoit le sélecteur de projet dès le Lot A.

**Découpage (ce qui supprime le désordre tout de suite)**
| Lot | Contenu | Cible |
|---|---|---|
| **A (02/12)** | Migrations `projets` enrichi + `taches.projet_id/sprint_id/reajustement_id` (NULL) ; reprise par `cleTache()` après `synchroniserProjets()` ; écran **Reclasser + Fusionner** ; R1/R8/R9 sur web, API, MCP ; sélecteur de projet obligatoire (web, PWA) ; curseur + rafraîchissement mobile ; RapportProjetService sur `projet_id` avec test d'équivalence | supprime le désordre |
| B | NOT NULL sur `projet_id` (après 0 tâche orpheline hors SANSPROJET), menu Projets + fiche à onglets, redirection 301 | ~04/12 |
| C | Sprints + R3/R5/R6, `revues_doyens.sprint_id`, onglet Évaluations | ~06/12 |
| D | Réajustements RAJ-*, R4, outils MCP projets/sprints/réajustements | ~09/12 |
| E | Rubrique Projets mobile (APK signée manager), `rapports_agents/sessions_agents.projet_id`, suppression du miroir | après adoption APK |

## 3. Corrections obligatoires avant développement

1. Ajouter au schéma l'opération **Fusionner deux projets** (R11) et la placer dans le Lot A.
2. **Retirer le push silencieux `maj`** de la V1 ; remplacer le curseur `max(updated_at)` par un **compteur de version par utilisateur** couvrant suppressions et retraits d'assignation.
3. Écrire la **stratégie de compatibilité APK** (repli `libelleDe` → SANSPROJET « à reclasser » limité aux versions < N) et la **compatibilité MCP** (texte résolu, préfixe de titre, 422 + codes) ; SANSPROJET interdit à toute autre création.
4. Ajouter **R8 à R11** ; préciser R4 (ajouts non formalisés) et R6 (`en_arret`, forçage manager).
5. Supprimer `sprints.score_qa` : le score vit dans `revues_doyens` (domaine `qa`, `sprint_id`).
6. Migration en **deux temps** : colonnes NULL + reprise (Lot A), NOT NULL après contrôle (Lot B) ; mysqldump restauré une fois sur la base de test avant la prod ; script de retour arrière (`set +e; trap - ERR`).
7. **Test d'équivalence** du portefeuille et des fiches (avancement, retards, regroupement) avant/après passage à `projet_id`.
8. Garde applicatif contre l'archivage d'un projet portant des tâches ; `lockForUpdate` sur la numérotation RAJ et sprint.
9. Recaler le planning : **02/12 = Lot A seulement**, lots B-E datés et inscrits au SGT.
10. Inventorier les autres champs projet (`rapports_agents`, `sessions_agents`, `ordres_ia.projets`) et les rattacher au Lot E (pas oubliés, pas mélangés au Lot A).

**Priorité unique** : Lot A — référentiel imposé, reclassement + fusion, compatibilité APK/MCP. C'est lui qui arrête le désordre ; tout le reste se construit dessus.
