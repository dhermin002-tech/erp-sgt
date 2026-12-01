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

## 3. Marquage de la tâche provisoire

- **Colonne dédiée** `taches.est_provisoire` (booléen, défaut `false`, index `(est_provisoire, statut)`) +
  `provisoire_leve_le` (date) + `provisoire_leve_par` (FK `users`, `nullOnDelete`). Migration réversible
  `2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php` (`down()` testé). Aucune reprise de données :
  toutes les tâches existantes restent non provisoires.
- **Alignement sur le crochet durci (commit 4025d3f)** : la convention est le texte exact `[PROVISOIRE-CAS-B]`
  (ou `STATUT : PROVISOIRE`) dans la description. Le serveur applique **la même expression régulière**
  (`GardeCloture::MARQUEUR = /\[PROVISOIRE-CAS-B\]|STATUT\s*:\s*PROVISOIRE/i`, testée sur description + titre comme le crochet) :
  à la création, ou si le marqueur apparaît plus tard dans une modification, `est_provisoire` passe à `true`
  (observateur `TacheObserver::saving`, donc tous les chemins). Le paramètre explicite `provisoire: true` est aussi accepté par `POST /api/v1/taches`.
- `est_provisoire` est **hors `$fillable`** : aucun appel d'API ne peut le remettre à `false` ; effacer le marqueur de la
  description ne lève pas le marquage. Après une levée, le marqueur resté dans la description ne remarque pas la tâche.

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

- **Serveur MCP** (`sgt-mcp-server/src/tools.js`, non modifié) : **aucun changement indispensable**. Le marqueur
  passe déjà par `description` dans `creer_tache`. Les refus arrivent en 403 avec un message explicite que `erreurApi` affiche.
  Optionnel plus tard : paramètre `provisoire: z.boolean().optional()` sur `creer_tache` (le schéma zod retire
  aujourd'hui les clés inconnues) et affichage de `est_provisoire` dans `detail_tache` / `lister_taches`.
- **Mobile / PWA** : `TacheApiResource` expose `est_provisoire` (champ ajouté, rétro-compatible). La clôture par le
  manager depuis l'APK et la PWA fonctionne. Un non-manager reçoit 403 comme avant. Badge et bouton de levée côté APK : évolution à prévoir.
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

**Retour arrière** : `git revert <commit>` puis `php artisan migrate:rollback --path=database/migrations/2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php`
(colonnes supprimées, aucune autre donnée touchée). Les tâches redeviennent régies par la seule règle `isManager()`.

## 9. Décisions à soumettre au manager

- **D1** — Toute tâche créée par un canal d'agent est-elle provisoire par défaut (barrière complète, mais toutes les tâches
  d'agents demanderont une décision humaine) ? Implémenté : marqueur ou `provisoire: true` seulement.
- **D2** — Remplacer le jeton **manager** des agents par un jeton dédié (compte `agent_ia` ou humain non manager) : la clôture
  de toute tâche (pas seulement provisoire) redeviendrait humaine. Hors périmètre de ce lot.
- **D3** — Levée assistée : après une revue `le-doyen-project-kt` « Validable » publiée, notifier le manager (sans levée automatique).
- **D4** — Déploiement : après `/controle-doyens` et GO ; migration sans reprise, réversible.

## 10. Preuves

Tests : `tests/Feature/Taches/ClotureProvisoireTest.php` (agents refusés par tous les chemins et quatre types de jetons,
manager humain web/formulaire/APK/synchronisation, levée web et mobile, non-régression, migration réversible) ; suite complète `php artisan test` verte.
