# SEC-R10-001 — Barrière serveur de clôture des tâches provisoires (SGT #400)

**Date** : 01/12/2026 · **Branche** : `fix/sec-r10-cloture-agents` (worktree `C:/laragon/www/erp.sgt_sec_r10`, base `main` e3852f2)
**Décision du manager (01/12/2026)** : préparer la barrière, **aucun déploiement**. Pas de push avant le contrôle des doyens et le GO du manager.

## 1. Problème

Une tâche « provisoire » (cas B : enregistrée après coup) ne doit passer à « termine » qu'après un rapport
`/controle-doyens` « Validable », une dispense écrite, ou une décision du manager humain.
Aujourd'hui seul le crochet local `~/.claude/hooks/controle-cloture.mjs` le vérifie (garde-fou, pas barrière) :

- le jeton de l'API SGT présent dans l'environnement des agents (`SGT_API_TOKEN` / `KAYTECH_SGT_TOKEN`,
  lu par `sgt-mcp-server/index.js`) est un jeton **manager** (`mcp:read`, `mcp:write`) ;
- l'API ne vérifiait que `isManager()` (lu dans le code réel de `main`) :
  `TacheApiController.php:114` (création), `:178` (modification), `:248` (changement de statut),
  `SynchronisationMobileController.php:34` (synchronisation mobile) ;
- un agent pouvait donc clôturer par `curl`, par Codex (sans crochet) ou par le connecteur claude.ai.

## 2. Distinguer un agent d'un manager humain (lu dans le code)

| Canal | Authentification | Jeton courant (`currentAccessToken()`) | Verdict |
|---|---|---|---|
| Interface web | session (`auth`, `not-agent-account`), mot de passe saisi | `null` | **humain** |
| PWA `/app/` sur l'API | session Sanctum stateful (`statefulApi()`, `/mobile/session`) | `TransientToken` | **humain** |
| APK mobile | `POST /api/v1/auth/token` `client=mobile`, mot de passe | `PersonalAccessToken` capacités **exactement** `['mobile']` | **humain** |
| MCP local / curl / Codex avec le jeton manager | jeton `mcp-sgt` (`mcp:read`, `mcp:write`) | `PersonalAccessToken` | **agent** |
| Connecteur claude.ai (OAuth `OAuthSgt`) | jeton `mcp:read`/`mcp:write` | `PersonalAccessToken` | **agent** |
| Comptes agents (`sgt:agent-token`) | `type_compte = agent_ia`, `taches:*`, `mcp:*` | `PersonalAccessToken` | **agent** (et pas manager) |
| Jeton générique `['*']` | — | `PersonalAccessToken` | **agent** (refus par prudence) |

Règle (`App\Services\GardeCloture::canalHumainManager`) : compte non `agent_ia` (`type_compte`) **et** `role = manager`
**et** (pas de jeton, ou jeton transitoire de session, ou jeton personnel dont les capacités sont exactement `['mobile']`).
Le rôle « agent » des utilisateurs humains (`role = agent`) n'est pas un critère : ce sont des humains non managers,
déjà refusés par la règle « termine réservé au manager ».

Limite connue : un agent qui connaîtrait le **mot de passe** du manager pourrait obtenir un jeton `mobile` ou une session.
Aucun mot de passe n'est dans l'environnement des agents (seul le jeton l'est) ; voir § 8.

### 2 bis. Escalade par un jeton « * » (contrôle T400, R2 — corrigé)

Sanctum `CheckForAnyAbility` accepte un jeton `['*']` sur toutes les routes `ability:mobile`. Chaîne prouvée par le
contrôle : jeton `*` → `POST /api/v1/gestion/membres` (compte `manager`, mot de passe choisi) → `POST /api/v1/auth/token`
`client=mobile` → jeton `['mobile']` → clôture. Avant 99bf00b (19/11/2026), `ApiTokenController::issue` émettait des
jetons sans capacité, donc `*` : le jeton manager des agents est très probablement de ce type.

Corrections :
- `GardeCloture::canalHumain()` : session web, session PWA (`TransientToken`) ou capacités **exactement** `['mobile']` ;
  `canalHumainManager()` = ce canal + rôle manager + compte non `agent_ia`.
- Intergiciel `jeton-mobile-strict` (`App\Http\Middleware\JetonMobileStrict`) sur tout le groupe `gestion/*` et
  supervision (`/gestion/agents/*`), après `role:manager`.
- `MembresController::store` (création de compte) et `update` (changement de `role`), web et API : même garde.
- Test de régression `test_regression_escalade_jeton_generique_vers_canal_humain` (les 4 étapes).

**Révocation des jetons `*` — requêtes PRÉPARÉES, NON EXÉCUTÉES** (dépend de D2 : sans jeton dédié, elle coupe les agents) :
```sql
-- 1. Inventaire (sans afficher la colonne token)
SELECT id, tokenable_type, tokenable_id, name, last_used_at, created_at
FROM personal_access_tokens WHERE abilities LIKE '%"*"%';
-- 2. Révocation, après D2 et sauvegarde, sur décision du manager
DELETE FROM personal_access_tokens WHERE abilities LIKE '%"*"%';
```

## 3. Marquage de la tâche provisoire

- **Colonne dédiée** `taches.est_provisoire` (booléen, défaut `false`, index `(est_provisoire, statut)`) +
  `provisoire_leve_le` (date) + `provisoire_leve_par` (FK `users`, `nullOnDelete`). Migration réversible
  `2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php` (`down()` testé). La migration ne reprend aucune donnée ;
  la reprise est faite par une commande distincte, relue avant exécution (ci-dessous).
- **Reprise des tâches antérieures (contrôle T400, R1 — corrigé)** : `php artisan sgt:marquer-provisoires [--dry-run]`
  (`app/Console/Commands/MarquerProvisoires.php`). Même détection que l'observateur et le crochet (`GardeCloture::porteMarqueur`,
  en PHP) ; cible les tâches ouvertes (`statut ≠ termine`, non archivées, non supprimées, jamais levées) ; écrit
  `est_provisoire = 1` par Query Builder **sans toucher `updated_at`**, puis `SynchroMobile::toucherTache()` pour l'APK et la PWA ;
  les tâches terminées ou archivées qui portent le marqueur sont **listées pour arbitrage, jamais modifiées**. Journal
  `storage/logs/sgt-marquer-provisoires-<date>.log` : id marqués, id à arbitrer, requête de retour
  `UPDATE taches SET est_provisoire = 0 WHERE id IN (…)`. Cibles attendues en production : #399, #401 s'ils sont ouverts.
- **Critère de l'observateur (R1)** : une tâche ouverte qui porte le marqueur est marquée à sa prochaine écriture, **sauf si
  `provisoire_leve_le` est renseigné** (levée par le manager). L'ancien critère « marqueur déjà présent » laissait #399/#401 hors barrière.
- **Ordre inversé (contrôle T400, R3 — corrigé)** : ajouter le marqueur sur une tâche **déjà terminée** est refusé (403) hors
  canal humain du manager ; le manager humain peut l'ajouter (trace), sans rendre la tâche provisoire (décision passée).
- **Alignement sur le crochet durci (commit 4025d3f)** : la convention est le texte exact `[PROVISOIRE-CAS-B]`
  (ou `STATUT : PROVISOIRE`) dans la description. Le serveur applique **la même expression régulière**
  (`GardeCloture::MARQUEUR = /\[PROVISOIRE-CAS-B\]|STATUT\s*:\s*PROVISOIRE/i`, testée sur description + titre comme le crochet) :
  à la création, ou si le marqueur apparaît plus tard dans une modification, `est_provisoire` passe à `true`
  (observateur `TacheObserver::saving`, donc tous les chemins). Le paramètre explicite `provisoire: true` est aussi accepté par `POST /api/v1/taches`.
- `est_provisoire` est **hors `$fillable`** : aucun appel d'API ne peut le remettre à `false` ; effacer le marqueur de la
  description ne lève pas le marquage. Après une levée, le marqueur resté dans la description ne remarque pas la tâche.
- La levée (`GardeCloture::lever`) est **atomique** (R5) : drapeau, date, auteur et commentaire de trace dans une même transaction.

## 4. Levée du marquage — mécanisme retenu

**Retenu : décision du manager humain uniquement**, par :
- web : `PATCH /taches/{id}/provisoire/lever` (bouton « Lever « provisoire » » sur la fiche, motif facultatif) ;
- APK : `PATCH /api/v1/taches/{id}/provisoire/lever` (capacité `mobile`).
La levée enregistre date + auteur et ajoute un commentaire « Marquage provisoire (cas B) levé par le manager. Motif : … ».
Le manager humain peut aussi **clôturer directement** une tâche provisoire (la clôture vaut décision) ; le marquage reste alors visible pour l'historique.

**Écarté : levée automatique sur « dépôt d'une preuve ».** Les preuves (`controle/T<id>_CONTROLE_DOYENS.md`,
`T<id>_DISPENSE.md`) sont sur le poste local, invisibles du serveur ; et une revue publiée par `publier_revue_doyen`
passe par le même jeton d'agent : l'agent se certifierait lui-même. Le plus simple et le seul non contournable est que
l'humain lise la preuve puis décide. (Évolution possible : D3.)

## 5. Chemins de clôture couverts (recherche dans `routes/` et les contrôleurs)

| Chemin | Route | Garde |
|---|---|---|
| Création directe en « termine » (API) | `POST /api/v1/taches` | `TacheApiController::store` (avant création) + observateur |
| Modification (API) | `PATCH /api/v1/taches/{id}` | `update` (avant tout effet) + observateur |
| Changement de statut (API) | `PATCH /api/v1/taches/{id}/statut` | `changerStatut` + observateur |
| Synchronisation mobile | `POST /api/v1/taches/{id}/synchroniser` | contrôle **avant** l'anti-rejeu (`actions_mobiles_synchronisees` non consommé) + `changerStatut` |
| Archivage (API) — fait sortir la tâche des actives et compte « faite » dans les rapports | `PATCH /api/v1/taches/{id}/archiver` | garde explicite (mise à jour directe en base, sans observateur) |
| Suppression (API) | `DELETE /api/v1/taches/{id}` | observateur `deleting` |
| Web : création, formulaire, statut AJAX, archivage, suppression | `POST /taches`, `PUT /taches/{id}`, `PATCH /taches/{id}/statut`, `/archiver`, `DELETE` | contrôles avec message + observateur (non-manager humain refusé pour une tâche provisoire) |
| Tout chemin futur passant par Eloquent | — | observateur `TacheObserver::saving/deleting` (filet) |

Non concernés (vérifiés) : sous-tâches et progression (ne changent pas le statut), sprints et projets (ne clôturent pas
de tâche), ordres IA, restauration (`statut = nouveau`). Console et file d'attente (sans utilisateur authentifié) :
pas de barrière — accès serveur hors menace.

## 6. Impacts

- **Serveur MCP** (`sgt-mcp-server/src/tools.js`) : le marqueur passe déjà par `description` dans `creer_tache`.
  **Correction (contrôle T400, R4)** : l'API renvoie bien un 403 avec un message explicite, mais `erreurApi`
  (`tools.js:3-22`) ne recopie `corps.message` que pour 422 et 409 : l'agent ne lit que « Erreur SGT : Accès refusé. »
  Correctif à appliquer (une ligne, + test `node --test`) :
  ```js
  export function erreurApi(erreur) {            // export pour le test
  ...
    if (statut === 422 || statut === 409 || statut === 403) {
  ```
  **Appliqué** au commit c4b6f6b de la passerelle, branche fix/sec-r10-erreur-403. Déploiement avec la mise en production de #400.
  Optionnel plus tard : paramètre `provisoire: z.boolean().optional()` sur `creer_tache` (le schéma zod retire
  aujourd'hui les clés inconnues) et affichage de `est_provisoire` dans `detail_tache` / `lister_taches`.
- **Mobile / PWA** : `TacheApiResource` expose `est_provisoire` (champ ajouté, rétro-compatible). La clôture par le
  manager depuis l’APK conserve son parcours. La PWA reçoit 423 avec l’URL de confirmation si la session n’a pas confirmé le mot de passe dans les dix dernières minutes. Un non-manager reçoit 403. Badge et bouton de levée côté APK : évolution à prévoir.
- **Crochet local** : reste utile (refus anticipé, rappel des saisines) ; il devient un confort, la barrière est le serveur.
- **Indicateurs** : aucun calcul modifié. Possible KPI « tâches provisoires en attente de décision » (index prévu).
- **Web** : badge orange « Provisoire » sur la fiche + bouton de levée (manager).

## 7. Conflits probables avec `feature/projets-001` (#394, worktree `erp.sgt_projets001`)

La branche est aujourd'hui **contenue dans `main`** (aucun commit propre, arbre propre) : pas de conflit à l'instant.
Toute reprise de #394 touchera les mêmes fichiers : `TacheApiController` (store/update), `TacheController`
(store/update/archiver), `TacheObserver::saving` (logique `projet_id`), `Tache` (casts), `TacheApiResource`,
`routes/api.php`, `routes/web.php`, `taches/show.blade.php`. Conflits textuels simples ; rebaser la branche la plus tardive
et relancer `ClotureProvisoireTest`. Ordre des migrations : la nôtre est datée `2026_12_02_000001`.

## 8. Risques et retour arrière

| Risque | Niveau | Mesure |
|---|---|---|
| Tâche cas B créée **sans** marqueur par un agent : non marquée, donc non protégée | Moyen | Décision D1 (provisoire par défaut pour les jetons d'agents) ; le crochet reste en place |
| Mot de passe manager exposé à un agent (jeton `mobile` ou session obtenables) | Élevé si survient | Jamais de mot de passe dans l'environnement ; décision D2 (rotation du jeton manager des agents, jeton dédié non-manager) |
| Jeton `['*']` d'un manager humain refusé sur une tâche provisoire | Faible | Voulu ; passer par le web ou l'APK |
| Écriture SQL directe future qui contournerait l'observateur | Faible | Garde explicite sur l'archivage ; règle : toute écriture de `statut`/`archived_at` passe par Eloquent |
| Faux positif du marqueur (texte cité dans une description) | Faible | Levée par le manager en un clic |

**Retour arrière** : exporter d'abord les traces (§ 8 bis, étape 7), puis `git revert <commit>` et
`php artisan migrate:rollback --path=database/migrations/2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php`
(colonnes supprimées, aucune autre donnée touchée). Les tâches redeviennent régies par la seule règle `isManager()`.
Règle permanente : toute future écriture directe (`query()->update()`, `DB::table('taches')`) de `statut` ou `archived_at`
appelle `GardeCloture::verifier()` explicitement ; l'observateur n'est qu'un filet. Console et file d'attente n'ont pas de
barrière : aucun job déclenché par un agent ne doit clôturer de tâche.

## 8 bis. Procédure de déploiement (après nouveau contrôle favorable et GO du manager)

1. **Sauvegarde vérifiée** de la base de production : dump frais, taille non nulle, restauration testée sur une base jetable.
2. **Fenêtre** : hors sauvegarde nocturne, hors rapport du soir (`sgt:rapport-projets-soir`, 21:00 Libreville), hors pic
   d'usage ; avant `migrate`, `SELECT VERSION();` et `SHOW PROCESSLIST;` (aucune transaction longue sur `taches`, verrou de métadonnées).
3. `php artisan migrate --force` (ajout de 3 colonnes, clé étrangère, index).
4. `php artisan sgt:marquer-provisoires --dry-run` : **liste relue par le manager** (id à marquer, id à arbitrer).
5. Exécution réelle `php artisan sgt:marquer-provisoires` ; conserver le journal `storage/logs/sgt-marquer-provisoires-*.log`.
6. Contrôle : `SELECT id, statut FROM taches WHERE est_provisoire = 1;` (au minimum #399 et #401 s'ils sont ouverts) ;
   essai de clôture refusé avec le jeton des agents sur une tâche de test, accepté depuis le web.
7. **Avant tout `down`** : exporter
   `SELECT id, est_provisoire, provisoire_leve_le, provisoire_leve_par FROM taches WHERE est_provisoire = 1 OR provisoire_leve_le IS NOT NULL;`
   (les dates et auteurs de levée disparaissent avec les colonnes ; les commentaires de levée restent).
8. `APP_DEBUG=false` vérifié, caches reconstruits (`config:cache`, `route:cache`).

## 9. Décisions à soumettre au manager (en attente)

- **D1 / R6** — Décision du manager du 02/12/2026 : D1 non retenue, conformément à l’option 1. D2 retire le rôle manager aux agents. Une tâche ordinaire confiée à un agent IA reste clôturable par un compte de service. La barrière des tâches provisoires reste applicable.
- **D2 — Implémenté (CP-A1).** Trois comptes de service de rôle agent et de type agent_ia, avec les seules capacités mcp:read et mcp:write. La bascule des variables et la révocation des anciens jetons suivent le § 11, sur décision du manager.
- **R7 — Implémenté (CP-A1).** Confirmation de moins de dix minutes pour les actions sensibles du manager depuis le web et la PWA. Sur 423 avec la propriété confirmer, le client PWA doit ouvrir cette URL puis proposer de relancer l’action au retour. Une opération hors ligne en 423 reste en attente de confirmation, sans rejeu en boucle ni suppression. La PWA adaptée dans CP-A2 conserve les opérations sur 423 et propose leur rejeu après le retour de la confirmation. Déployer conjointement la PWA et l’ERP, après le contrôle prévu par le manager. Un mot de passe enregistré dans le navigateur peut être rempli automatiquement. Préférer une saisie manuelle et étudier un code TOTP.
- **D3** — Levée assistée : après une revue `le-doyen-project-kt` « Validable » publiée, notifier le manager (sans levée automatique).
- **A1 / A2** (le-doyen-bd-kt) — garder ou retirer l'index `(est_provisoire, statut)` ; renommer `provisoire_leve_par` en
  `provisoire_leve_par_id` avant le premier déploiement. Gardés en l'état dans ce lot.
- **D4** — Déploiement : après un nouveau `/controle-doyens` favorable et le GO, selon § 8 bis.

## 10. Preuves

Tests : `tests/Feature/Taches/ClotureProvisoireTest.php` (agents refusés par tous les chemins et quatre types de jetons,
manager humain web/formulaire/APK/synchronisation, levée web et mobile, non-régression, migration réversible) ; suite complète `php artisan test` verte.
Corrections du contrôle T400 : reprise et critère d'état (R1), escalade `*` (R2), ordre inversé (R3), levée atomique (R5),
création/archivage/suppression web et session PWA (R8) — mêmes fichier de tests ; `MotDePasseMembreTest` et `PariteApiTest`
passent désormais par de vrais jetons (`TestCase::actingAsJeton`), le simulacre `Sanctum::actingAs` ne portant pas de liste de capacités.


## 11. Bascule des jetons

Procédure à exécuter après recette favorable, sauvegarde vérifiée et décision du manager.

0. Avant le déploiement, dans la fenêtre de bascule, exécuter `php artisan sgt:agent-token --list`. La sortie donne, pour chaque jeton actif, son ID, son nom, sa dernière utilisation et son échéance, y compris les jetons `mcp-sgt` des comptes humains. Identifier les anciens jetons Codex et faire valider leurs identifiants par le manager. Après son accord, exécuter `php artisan sgt:agent-token --revoke=ID` pour chaque ID validé, puis vérifier à nouveau l’inventaire avec `--list`. La révocation refuse tout jeton qui n’appartient ni à un agent IA ni à la famille `mcp-sgt` : une erreur d’ID ne peut pas couper le jeton mobile du manager.

1. Le manager relit la sortie de `sgt:jetons-agents --dry-run`. Il lance ensuite `sgt:jetons-agents --creer` et copie les jetons à leur seul affichage.
2. Le manager confirme la correspondance des variables puis saisit lui-même les valeurs. Les jetons ne sont ni transmis dans un rapport ni ajoutés à Git.

| Variable | Emplacement à confirmer par le manager | Compte |
|---|---|---|
| SGT_API_TOKEN / KAYTECH_SGT_TOKEN | Poste Claude compte 1 et passerelle prévue | claude-compte1 |
| SGT_API_TOKEN / KAYTECH_SGT_TOKEN | Poste Claude compte 2 et passerelle prévue | claude-compte2 |
| TOKEN_CODEX_SGT | Configuration Codex | codex |

3. Contrôler chaque identité via GET /api/v1/me, rôle agent et type agent_ia. Vérifier une lecture, un commentaire et une progression, ainsi qu’un refus explicite sur une tâche provisoire de recette.
4. Dans la même fenêtre, inventorier (`sgt:agent-token --list`, section « Jetons mcp-sgt des comptes humains ») et révoquer par ID (`--revoke=ID`) les anciens jetons génériques et le jeton manager mcp-sgt après validation de la bascule. Exclure la colonne token de l’inventaire.
5. En cas de retour arrière, seul le manager décide du rétablissement provisoire d’un jeton MCP lié à son compte, puis révoque les jetons sgt-agent-* émis par la procédure. La réouverture du risque R10 doit être datée et limitée.
6. Le OAuth du connecteur claude.ai conserve les droits de son compte d’autorisation sur les usages ordinaires. Un jeton OAuth du manager reste refusé pour les actions sur les tâches provisoires. L’émission d’ordres reste ouverte aux comptes de service. Avant tout exécutant automatique, réserver l’émission au canal humain du manager ou vérifier ce canal à l’exécution.
7. Inscrire la date d’échéance. Au renouvellement, émettre les nouveaux jetons de 90 jours, les tester, puis révoquer les anciens.
8. Les tâches ordinaires confiées à un agent IA restent clôturables par un compte de service, y compris si un autre agent IA en est responsable.
9. Décisions du manager du 03/12/2026 (CP-A3 B3, CP-A4 R1 à R3) : un agent IA, compte de service ou non, n’écrit rien sur une tâche dont aucun responsable n’est un agent IA exécutant (champs, statut, progression, sous-tâches, commentaires, rapports, archivage, suppression) et ne peut pas retirer le dernier agent IA responsable. Un compte de service (`claude-compte1`, `claude-compte2`, `codex`) ne compte jamais lui-même comme agent responsable. Les ordres émis par le manager restent exécutables (`prendre`, `rendre-compte`).
