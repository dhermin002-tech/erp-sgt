# Le-Doyen-Audit-Contrôle-KT — T400 — 01/12/2026
Commit contrôlé : 1265e1f
Verdict : Validé sous réserve ⚠️
Score : 86/100

Contrôle en lecture seule. Seul fichier écrit : ce rendu. Aucun outil SGT en écriture, aucun commit, aucun push, aucun secret lu.
Les outils `mcp__sgt-kaytech__*` n'étaient pas disponibles dans cette session. Le commentaire SGT n°163 n'a donc pas été relu
ici : les affirmations contrôlées sont celles transmises par la saisine (27/27, 317/317 et 1447 assertions, sous-tâches 2164 à 2169, 85 %).
Je n'ai pas pu vérifier l'état des sous-tâches ni la progression dans le SGT (« non mesuré »).

## 1. Suite complète relancée (PHP 8.4.28, `vendor/bin/phpunit`, worktree erp.sgt_sec_r10)

Run du 01/12/2026, de 23:25:11 à 23:29:35. Code de sortie de phpunit lui-même : 0 (le contrôle ne porte pas sur un tube).
```
{"tool":"phpunit","result":"passed","tests":317,"passed":317,"assertions":1447,"duration_ms":186111}
EXIT=0
```
Le résultat correspond exactement à l'annonce de l'exécutant : 317/317 et 1447 assertions. Une première exécution, interrompue par la fermeture de la session, n'a pas été retenue.

## 2. Sonde indépendante (hors dépôt, lancée par chemin avec le phpunit.xml du projet)

Fichier : `%TEMP%/…/scratchpad/sonde/SondeT400AuditTest.php`, 5 tests, sortie de code 0. Comportements constatés :

| Sonde | Scénario | Résultat constaté |
|---|---|---|
| S1 | Jeton manager des agents (`mcp:read`,`mcp:write`) : création en `termine` **sans** marqueur, puis PATCH qui **ajoute** `[PROVISOIRE-CAS-B]` | 201 puis 200 → `est_provisoire=true` **et** `statut=termine` |
| S2 | Même jeton : PATCH d'une tâche normale avec marqueur + `termine` dans la même requête | 403, tâche inchangée (l'observateur bloque) ✅ |
| S3 | Jeton `['mobile']` sur `PATCH /api/v1/taches/{id}/statut` (tâche provisoire) | 200, clôturée (comportement voulu : canal APK) |
| S4 | Variantes du marqueur | `[provisoire-cas-b]` et `Statut: provisoire` → marquées ; `[PROVISOIRE CAS B]` et `PROVISOIRE-CAS-B` → non marquées (identique au crochet) |
| S5 | Jeton MCP sur `PATCH /api/v1/taches/{id}/provisoire/lever` | 403, marquage conservé ✅ |

L'expression régulière du serveur est identique à celle du crochet :
`app/Services/GardeCloture.php:23` et `~/.claude/hooks/controle-cloture.mjs:31` (`/\[PROVISOIRE-CAS-B\]|STATUT\s*:\s*PROVISOIRE/i`).

## 3. Conformité à la consigne (a) à (f)

| Point | Verdict | Preuve |
|---|---|---|
| (a) cadrage, branche dédiée, dossier séparé, feature/projets-001 intacte | Conforme | `docs/projets/SEC-R10-001/CADRAGE.md` (128 lignes) ; branche `fix/sec-r10-cloture-agents`, worktree `C:/laragon/www/erp.sgt_sec_r10` (`git worktree list`) ; `feature/projets-001` reste à 60f362a (local = origin), et son worktree est propre |
| (b) marquage côté serveur | Conforme | migration `database/migrations/2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php:14-20` ; cast `app/Models/Tache.php:31-33` ; colonne hors `$fillable` ; marquage dans `app/Observers/TacheObserver.php:45-49` et `TacheApiController.php:118,144` |
| (c) « termine » interdit aux jetons d'agents, par tous les chemins | Conforme avec réserve | création `TacheApiController.php:117-121` ; modification `:190` ; statut `:259` ; synchronisation mobile `SynchronisationMobileController.php:36` (avant l'anti-rejeu) ; web `TacheController.php:98-102,148-150,297-299` ; filet `TacheObserver.php:56-58`. Réserve : S1 (l'ordre inverse produit une tâche provisoire terminée) |
| (d) levée réservée au manager humain, ou par rapport de contrôle validé | Partiel, choix justifié | levée humaine : `GardeCloture.php:69-86`, routes `routes/web.php:59`, `routes/api.php:126` (`ability:mobile`). Levée par rapport validé : **non implémentée**, écartée au cadrage `CADRAGE.md:61-64` (les preuves sont locales, et une revue publiée passerait par le même jeton d'agent, qui se certifierait lui-même) ; évolution D3 `:122` |
| (e) tests PHPUnit | Conforme | `tests/Feature/Taches/ClotureProvisoireTest.php` : 18 méthodes, dont 3 avec 4 jeux de données, soit 27 cas ; suite relancée (§ 1) |
| (f) ni déploiement ni push | Conforme | `git ls-remote --heads origin` : aucune `fix/sec-r10-cloture-agents` ; `origin/main` = `main` = e3852f2 |

Jugement sur (d) : la consigne écrit « ou », ce qui ouvre une **option**. Elle n'impose pas une levée automatique. L'argument du cadrage
est techniquement exact : `publier_revue_doyen` passe par le jeton `mcp:*` du manager. Une levée sur la seule base d'une revue publiée
rouvrirait donc la faille que la tâche doit fermer. Le choix est justifié et plus sûr que la lettre de la consigne. Il doit cependant
être **validé explicitement par le manager** (décision D3), car il s'écarte du texte de la consigne.

## 4. Affirmations du compte rendu

| Affirmation | Contrôle | Résultat |
|---|---|---|
| main intact | `git log -1 main` et `origin/main` = e3852f2 ; merge-base de 1265e1f = e3852f2 | Conforme. Observation : le worktree `C:/laragon/www/erp.sgt` (main) contient `M REVIEW.md` et `?? docs/`, non commités. Je n'ai pas pu les attribuer à T400 (hors du diff de 1265e1f) ; à vérifier |
| branche non poussée | `git ls-remote --heads origin` | Conforme |
| aucun conflit avec feature/projets-001 | `git merge-base --is-ancestor 60f362a main` → vrai ; `git log main..60f362a` → 0 commit | Conforme aujourd'hui : la branche est entièrement contenue dans main. Les conflits futurs sont listés au cadrage `CADRAGE.md:95-101` |
| ClotureProvisoireTest 27/27 | décompte : 15 méthodes simples + 3 × 4 jeux de données = 27 | Conforme (et voir § 1) |
| suite 317/317, 1447 assertions | relance § 1 | voir § 1 |
| arbre propre | `git status --short` du worktree : aucun fichier suivi modifié | Conforme |

## 5. Constats

🔴 Bloquants : aucun.

🟡 Importants :
- **AUD-T400-01 — Ordre inversé (S1).** Un jeton d'agent peut créer ou clôturer une tâche **sans** marqueur, puis ajouter
  `[PROVISOIRE-CAS-B]` : on obtient `est_provisoire=true` et `statut=termine` sans décision humaine (`TacheObserver.php:45-49`
  marque la tâche, mais le contrôle `:56` ne joue que si `statut` change). Le fond relève du risque D1, déjà déclaré au cadrage (`CADRAGE.md:107`).
  L'état produit reste incohérent : badge « Provisoire » sur une tâche terminée, et inscription au registre du crochet (R3).
  Recommandation : refuser hors canal humain l'**ajout** du marqueur sur une tâche déjà `termine`, ou dans ce cas la rouvrir
  (`en_cours`), puis ajouter un test. Effort : environ 1 h.
- **AUD-T400-02 — Point (d) partiellement couvert.** La levée « par un rapport de contrôle validé » est écartée. Le motif est solide,
  mais il s'agit d'un écart à la lettre de la consigne : décision D3 à obtenir du manager avant la clôture de #400.
- **AUD-T400-03 — Risque résiduel déclaré, D2.** `POST /api/v1/auth/token` avec `client=mobile` (`ApiTokenController.php:31-35`)
  délivre un jeton `['mobile']`, qui passe la barrière, à quiconque possède le mot de passe du manager (S3 : 200). Le cadrage le reconnaît
  (`CADRAGE.md:36-37,108`). La barrière n'est complète que si aucun agent ne détient ce mot de passe. Recommandation : décision D2,
  c'est-à-dire un jeton d'agent dédié non manager.

🟢 Améliorations :
- Trous de couverture des tests : création web avec marqueur et `termine` (`TacheController.php:98-102`), archivage et suppression **web**
  d'une tâche provisoire par un non-manager, session PWA (`TransientToken`), et cas S1. Aucun de ces chemins n'est testé directement.
- `GardeCloture::lever` ne refuse pas une levée sur une tâche non provisoire : la route renvoie 200 sans effet. C'est sans danger, mais muet.
- Marquage déclaratif : une tâche de cas B créée sans marqueur n'est pas protégée (D1, déclaré).

Points validés : contrôle placé avant tout effet sur `update` (S2 et test `:118-126`) ; anti-rejeu mobile non consommé en cas de refus
(test `:128-138`) ; `est_provisoire` hors `$fillable`, et effacer le marqueur ne lève pas le marquage (test `:85-91`) ; quatre types de jetons
d'agents refusés, y compris `['*']` et `['mobile','mcp:write']` ; compte `agent_ia` refusé même avec le rôle manager ; levée tracée (date, auteur,
commentaire) ; migration réversible testée ; même expression régulière que le crochet ; cadrage clair, avec ses limites déclarées honnêtement.

Mon verdict d'Expert-AUDIT-TECH-35 : la barrière est réelle et ferme les chemins demandés pour les tâches marquées. Je ne relève aucun bloquant.
Avant la clôture de #400, il faut corriger AUD-T400-01 (ordre inversé) ou l'accepter par écrit, et faire trancher D2 et D3 par le manager.
Validé sous réserve. Le GO / NO-GO appartient au manager.
