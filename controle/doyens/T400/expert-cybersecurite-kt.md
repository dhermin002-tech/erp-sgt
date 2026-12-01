# Expert-Cybersécurité-KT — T400 — 01/12/2026
Commit contrôlé : 1265e1f
Verdict : Corrections demandées ❌
Score : 68/100

Revue G2 consultative. Décision GO / NO-GO : manager du projet.
Modèle de menace : un agent IA qui détient le jeton manager de son environnement veut clôturer une tâche provisoire sans contrôle.
Méthode : lecture du diff 1265e1f, de routes/api.php, d'ApiTokenController, d'OAuthSgt, de SessionMobileController, de MembresController et de CompteApiController ; suite officielle relancée ; 5 sondes jetables (scratchpad doyens-T400/SondeT400Test.php, lancées par chemin, base SQLite de test). Aucun appel à la production, aucun secret lu.

## Preuves d'exécution
- `phpunit --filter ClotureProvisoireTest` (PHP 8.4.28) : 27 tests réussis, 89 assertions.
- Sondes : 5 tests réussis. Sortie :
  - `[*] membres=201 token=201 cloture=200 statut_final=termine`
  - `[mcp:read,mcp:write] membres=403 token=422 cloture=- statut_final=en_cours`
  - `[P3] creation termine sans marqueur = 201 provisoire=false`
  - `[P4] patch=200 statut=termine est_provisoire=true`
  - `[P5] archivage agent = 403`

## 🔴 Bloquants

**B1 — Un jeton `['*']` se convertit en canal « humain » (question 1). Preuve : sonde P1.**
Chaîne d'attaque :
1. Sanctum `CheckForAnyAbility` accepte `*` sur toutes les routes `ability:mobile` (bootstrap/app.php:19, `PersonalAccessToken::can`).
2. Le jeton passe donc `POST /api/v1/gestion/membres` (routes/api.php, groupe `ability:mobile` + `role:manager`). `MembresController::store` (l. 46-66) crée un compte `role=manager` avec un mot de passe choisi par l'appelant : réponse 201.
3. `POST /api/v1/auth/token` avec `client=mobile` et ce compte : on obtient un jeton `['mobile']`, que `GardeCloture::canalHumainManager` reconnaît comme humain.
4. `PATCH /taches/{id}/statut` `termine` sur la tâche provisoire : réponse 200.

Qui détient un jeton `*` :
- Avant le commit 99bf00b (19/11/2026), `ApiTokenController::issue` appelait `createToken('mcp-sgt')` sans capacités. Tout jeton manager émis à cette date est donc `['*']`.
- Le jeton des agents date de l'intégration MCP (28a40a8, 06/06/2026). S'il n'a pas été renouvelé, il est très probablement `*`.
- Aucune migration ne convertit les anciens jetons (recherche dans database/migrations et app/Console).
- Le cadrage (§2) affirme `mcp:read, mcp:write` sans preuve tirée de la base de production. NON VÉRIFIÉ par moi (pas d'accès production).

Le test officiel « jeton générique `*` » ne contrôle que l'appel direct de clôture, pas cette escalade.

Le même chemin donne aussi à un jeton `*` : `/taches/{id}/synchroniser`, `/provisoire/lever` (refusés par la garde, à juste titre) et `/profil/password` (protégé par `password_actuel`).

Corrections demandées :
- (a) Faire refuser `*` par les routes réservées au mobile : un intergiciel `jeton-mobile-strict` qui exige des capacités exactement égales à `['mobile']` ou un `TransientToken`, et qui l'applique au groupe `ability:mobile`, au minimum à `gestion/*`.
- (b) Exiger `GardeCloture::canalHumainManager` sur la création d'un membre et sur tout changement de `role` (store et update, web et API).
- (c) Révoquer ou convertir les jetons `*`. Contrôle à faire par le manager : `SELECT id,tokenable_id,name,last_used_at FROM personal_access_tokens WHERE abilities LIKE '%"*"%';` (sans afficher le champ `token`).
- (d) Ajouter le scénario de la sonde P1 en test de régression.

## 🟡 Importants

**I1 — La protection dépend du marquage volontaire par l'agent (question 2, D1). Preuve : sonde P3.**
`POST /api/v1/taches` avec le jeton `mcp`, sans marqueur et avec `statut=termine` : réponse 201, `est_provisoire=false`.
Un agent qui veut éviter le contrôle n'écrit simplement pas `[PROVISOIRE-CAS-B]`. Contre ce modèle de menace, la barrière ne tient que si l'une des décisions D1 ou D2 est prise.

**I2 — Marqueur ajouté après la clôture. Preuve : sonde P4.**
La tâche devient provisoire tout en restant « termine ». C'est sans danger direct, mais l'état est incohérent dans les rapports. Proposition : refuser l'ajout du marqueur sur une tâche déjà terminée, ou la rouvrir en `en_attente`.

**I3 — Risque résiduel non traitable côté serveur : agent pilotant le navigateur du manager.**
Un agent du type Claude in Chrome ou computer-use, sur le poste du manager, agit avec sa session web ouverte, donc avec un `TransientToken` ou une session « humaine ». À documenter.
Mesure possible : redemander le mot de passe (ou un code TOTP) pour la clôture ou la levée d'une tâche provisoire sur le web.

## 🟢 Améliorations
- Journaliser le canal sur chaque refus 403 et sur chaque clôture d'une tâche provisoire (session, `TransientToken` ou identifiant du jeton). Cela permet de repérer une tentative.
- Notifier le manager (push ou Telegram) à chaque création d'un compte manager et à chaque émission d'un jeton `mobile`. Cela détecterait B1 même après correction.
- Ajouter un test pour un ancien jeton `['*']` sur `POST /api/v1/gestion/membres`, et un test « jeton `mobile` d'un compte manager créé par l'API » (réponse 403 attendue après la correction b).

## Points validés
- Les jetons `mcp:read`/`mcp:write`, OAuth (`OAuthSgt` émet uniquement `mcp:*`, l. 34), `mobile+mcp:write`, `*` et les comptes `agent_ia` sont refusés sur la clôture par statut, par modification, par création « termine », par archivage et par suppression (27 tests ; sonde P5).
- La garde de la synchronisation mobile s'exécute avant la consommation de l'anti-rejeu : une opération refusée n'est pas brûlée.
- `est_provisoire` est hors `$fillable`. Effacer le marqueur ne lève pas le marquage (test et lecture de TacheObserver).
- Le filet de l'observateur `saving`/`deleting` est en place. L'archivage par écriture directe en base a une garde explicite. Aucune autre mise à jour en masse de `statut` ou `archived_at` n'a été trouvée : la fusion de projets ne touche que `projet_id`, et `STATUTS_TERMINAUX` ne contient que `termine`.
- Session web et PWA : `/mobile/session` et `/auth/token` exigent le mot de passe et refusent les comptes `agent_ia`. Aucun `Auth::login`/`loginUsingId` n'est exposé. Un jeton `mcp` ne peut ni créer de membre (sonde P2 : 403) ni changer de mot de passe (`ability:mobile`, plus `password_actuel`).
- Question 3 (blocage à tort du manager humain) : aucun cas trouvé pour le web, la PWA ou l'APK (jeton `['mobile']` depuis 19/11). Tests du manager humain réussis. Seul un manager qui utiliserait un vieux jeton `*` serait refusé, ce qui est voulu.
- Migration réversible, testée.

## Avis sur les décisions proposées (question 4)
- **D1 — favorable, nécessaire.** Sans D1 ni D2, I1 rend la barrière contournable par simple omission du marqueur. Pour limiter la charge, préférer « provisoire par défaut pour tout jeton non humain » plutôt que « toute tâche ».
- **D2 — fortement favorable, prioritaire.** Un jeton d'agent sans rôle manager, de capacités `mcp:*` exactes, supprime en même temps B1, I1 (le « termine » reste réservé au manager) et une grande part de R10. Rotation immédiate du jeton manager actuel, qui est très probablement `*`.
- **D3 — favorable.** Une notification sans levée automatique est la bonne règle : une revue publiée avec le jeton de l'agent ne peut pas certifier l'agent lui-même.
- **D4 — favorable sous condition.** Déployer après les corrections B1 (a, b, c) et le GO du manager. Déployer en l'état reste une amélioration nette par rapport à `main`, mais donnerait une fausse assurance tant qu'un jeton `*` existe.

Non vérifié : capacités réelles des jetons en production ; client PWA et APK sur un appareil réel ; crochet local controle-cloture.mjs (hors périmètre).

— Expert Cybersécurité KT
