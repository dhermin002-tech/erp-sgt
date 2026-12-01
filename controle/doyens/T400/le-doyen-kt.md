# Le-Doyen-KT — T400 — 01/12/2026
Commit contrôlé : 1265e1f
Verdict : Corrections demandées ❌
Score : 78/100

Périmètre : code et architecture de SEC-R10-001 (barrière serveur de clôture des tâches provisoires), worktree
`C:/laragon/www/erp.sgt_sec_r10`, base e3852f2. Lecture seule. Contrôle fait avant tout déploiement.

## Tests relancés (PHP 8.4, `vendor/bin/phpunit`)
- `--filter ClotureProvisoireTest` : **27/27 verts, 89 assertions** (106 s).
- `tests/Feature/Taches` + `tests/Feature/Projets` : lancée en arrière-plan, **non terminée au moment du rendu** (aucun résultat lu) : à confirmer par
  la session principale avant toute décision. Non-régression étayée ici par le test
  `test_tache_non_provisoire_comportement_inchange` et la lecture du code.
- Sondes indépendantes du doyen (scratchpad `doyens-T400/DoyenKtT400Test.php`, hors dépôt) : **3/3 verts**.
  Chaque sonde **confirme un écart** décrit ci-dessous (B1, I1, I2).

## 🔴 Bloquants

**B1 — Les tâches provisoires déjà en production ne seront jamais protégées.**
- Constat : la migration ajoute `est_provisoire` à `false` pour toutes les lignes, sans reprise
  (`database/migrations/2026_12_02_000001_…php:15` ; CADRAGE § 3 « Aucune reprise de données »). L'observateur ne
  marque une tâche que si le marqueur **n'était pas déjà** dans l'original (`app/Observers/TacheObserver.php:45-46`,
  `$marqueurAvant`). Une tâche cas B créée avant le déploiement (marqueur `[PROVISOIRE-CAS-B]` déjà dans la
  description, règle en vigueur depuis le 01/12) reste donc non protégée **pour toujours**, même si on la modifie.
- Preuve : sonde `test_tache_existante_avec_marqueur_reste_non_protegee` — tâche marquée, `est_provisoire` remis
  à `false` (état après migration), modification puis `PATCH /statut termine` avec le jeton `mcp:read,mcp:write`
  → **200, tâche « termine »**.
- Correction exacte :
  1. Dans `up()`, après l'ajout des colonnes, reprise ciblée :
     `DB::table('taches')->whereNull('deleted_at')->where('statut','!=','termine')->whereNull('archived_at')
       ->where(fn($q) => $q->where('description','like','%[PROVISOIRE-CAS-B]%')->orWhere('titre','like','%[PROVISOIRE-CAS-B]%')
       ->orWhere('description','like','%STATUT%PROVISOIRE%'))->update(['est_provisoire' => true]);`
     (affiner le motif `STATUT : PROVISOIRE` en PHP sur les lignes candidates avec `GardeCloture::porteMarqueur`
     si l'on veut le même comportement que l'expression régulière). Lister les identifiants touchés dans le
     journal de déploiement et les faire relire par le manager.
  2. Remplacer le critère `$marqueurAvant` par `provisoire_leve_le === null` : « ne jamais remarquer une tâche
     **levée** » est l'intention réelle ; le critère « marqueur déjà présent » produit l'angle mort ci-dessus.
  3. Ajouter un test de régression : tâche marquée avant migration → marquée après `migrate`.

## 🟡 Importants

**I1 — La barrière ne protège que ce que l'agent déclare lui-même (décision D1 à trancher avant le GO).**
- Constat : le marquage dépend du marqueur ou de `provisoire=true` envoyés par l'appelant
  (`TacheApiController.php` store, `$provisoire = $request->boolean('provisoire') || porteMarqueur(...)`). Le
  scénario cité dans le cadrage (§ 1 : « un agent pouvait clôturer par curl, par Codex ») reste ouvert : un agent
  qui crée une tâche cas B **sans** marqueur peut la créer directement « termine ».
- Preuve : sonde `test_agent_cree_directement_terminee_sans_marqueur` → **201, `est_provisoire=false`, statut termine**.
- Correction : ce lot est une étape utile mais **ne supprime pas** le risque tant que D1 (provisoire par défaut pour
  tout jeton non humain : `! GardeCloture::canalHumainManager($user)` ⇒ `est_provisoire = true` à la création) ou
  D2 (jeton d'agents non manager) n'est pas décidé. À présenter explicitement au manager ainsi : « barrière contre
  la clôture d'une tâche marquée, pas contre une clôture non déclarée ». Recommandation du doyen : D2 (le jeton
  manager dans l'environnement des agents est la cause racine) puis D1.

**I2 — Message de refus invisible côté MCP ; le cadrage affirme le contraire.**
- Constat : `sgt-mcp-server/src/tools.js:3-22` ne recopie `corps.message` que pour 422/409 ; un 403 affiche
  « Erreur SGT : Accès refusé. ». CADRAGE § 6 dit « Les refus arrivent en 403 avec un message explicite que
  `erreurApi` affiche » : inexact.
- Preuve : sonde `test_refus_403_porte_le_message` — l'API renvoie bien `message` « Tâche provisoire… » ; c'est le
  client MCP qui le perd.
- Correction : dans `erreurApi`, étendre la condition à `statut === 403` (ou renvoyer 409 « conflit de règle »
  côté serveur, moins propre) ; corriger la phrase du CADRAGE § 6. Sans cela, un agent refusé ne sait pas pourquoi
  et risque de « contourner » (recréer une tâche sans marqueur : voir I1).

**I3 — Observateur qui lève une HttpException dans `saving`.**
- Constat : `TacheObserver::gardeProvisoire` appelle `abort_if(...403)` (via `GardeCloture::verifier`) au milieu
  d'un `save()`. Correct comme filet, mais sur le web l'utilisateur reçoit une page 403 brute au lieu d'un message
  flash si un chemin n'a pas sa garde explicite, et une écriture faite dans une transaction plus large l'annule
  entièrement. Acceptable aujourd'hui (tous les chemins web ont une garde explicite avant l'observateur) ; à
  documenter comme règle : « garde explicite dans le contrôleur, l'observateur n'est qu'un filet ».

## 🟢 Améliorations
- G1 : `GardeCloture::lever()` et le commentaire de levée ne sont pas dans une transaction : un échec de
  `commentaires()->create` laisse une levée sans trace. Envelopper dans `DB::transaction`.
- G2 : `GardeCloture` est une classe statique appelée à la fois en contrôleur et en observateur, qui lit
  `auth()->user()` dans l'observateur. À terme, une Policy Laravel (`TachePolicy::cloturer/archiver/lever`)
  serait plus conforme aux conventions KayTech et testable sans HTTP. Pas bloquant.
- G3 : MCP — ajouter `est_provisoire` à `detail_tache`/`lister_taches` et `provisoire: z.boolean().optional()` à
  `creer_tache` (zod retire aujourd'hui la clé). APK — badge « Provisoire » (le champ est déjà exposé par
  `TacheApiResource`).
- G4 : KPI « tâches provisoires en attente de décision » sur le tableau de bord (index `(est_provisoire, statut)` déjà prévu).
- G5 : console et file d'attente sans barrière (`TacheObserver` : `if (! auth()->check()) return;`). Choix assumé et
  documenté ; acceptable tant qu'aucun job ne modifie le statut (vérifié : `app/Jobs/EnvoyerNotificationPush.php`,
  `app/Console/Commands/{RapportProjetsSoir,SgtAgentToken}.php` n'écrivent pas `statut`/`archived_at`).

## Points validés
1. **Distinction humain / agent** (`app/Services/GardeCloture.php:36-52`) : robuste dans le code actuel.
   Jeton nul (web) ou `TransientToken` (PWA en session via `/mobile/session`, mot de passe exigé,
   `Auth\SessionMobileController::store`) ; jeton personnel accepté seulement si ses capacités valent
   **exactement** `['mobile']` (ligne 48). Seul émetteur de `['mobile']` : `ApiTokenController::issue` (mot de passe,
   comptes `agent_ia` exclus) ; OAuth (`OAuthSgt.php:34`) n'émet que `mcp:*` ; `sgt:agent-token` émet sur comptes
   `agent_ia`, exclus par `isAgentIa()`. Aucun chemin trouvé pour convertir un jeton d'agent en jeton `mobile` ou
   en session. Les tests utilisent de **vrais** jetons (pas `Sanctum::actingAs`), ce qui rend la preuve opposable.
2. **Pas de faux refus pour le manager** sur ses canaux humains : web (statut AJAX, formulaire), APK (`/statut`,
   `/synchroniser`, `/archiver`, levée) ; l'APK installée se connecte bien avec `client: 'mobile'`
   (`sgt_mobile/app/src/auth/session.ts:69`). Refus voulu du manager passant par un jeton MCP/`*` (documenté).
3. **Couverture des chemins** : création, modification, statut, synchronisation (garde **avant** l'anti-rejeu,
   test sans consommation de `actions_mobiles_synchronisees`), archivage API (seule mise à jour directe en base,
   `ArchivesApiController.php:41`, garde explicite), suppression (observateur `deleting`), restauration
   (repasse en « nouveau », sans risque), levée. Recherche des écritures de masse : aucune autre écriture de
   `statut`/`archived_at` par `query()->update()` ou `DB::table('taches')` ; `GestionProjets` ne déplace que
   `projet_id`/`sprint_id` (ligne 88) ; la validation de sprint (`evaluerEtValider`) ne clôture aucune tâche ;
   pas de cascade de suppression projet → tâches ; sous-tâches et progression ne touchent pas le statut.
4. **`est_provisoire` hors `$fillable`** (`app/Models/Tache.php:16-21`) : un agent ne peut pas le remettre à
   `false` (test `test_un_agent_ne_peut_pas_retirer_le_marquage_par_modification`).
5. **Non-régression** des tâches non provisoires : la garde ne s'active que si `est_provisoire` ; règles
   `isManager()` existantes conservées ; champ `est_provisoire` ajouté à `TacheApiResource` (rétro-compatible
   pour l'APK : zod non strict côté client) ; MCP inchangé et compatible.
6. **Migration réversible** et testée (`test_migration_est_reversible`), colonnes additives avec défaut :
   compatible avec un retour arrière qui garde les colonnes.
7. **Traçabilité** de la levée (date, auteur, commentaire) et cadrage honnête sur ses limites (§ 8, D1-D4).

## Décision demandée
Corriger B1 (reprise + critère `provisoire_leve_le`) et I2 (message 403 côté MCP + phrase du cadrage), ajouter le
test de régression, puis nouvelle revue rapide du doyen. I1 relève d'une décision du manager (D1/D2) qui doit
être prise en connaissance de cause avant le GO. GO / NO-GO : manager.
