# le-doyen-audit-controle-kt — CP-A3 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 89/100
Tests relancés : ERP 428/428 (1 926 assertions) · PWA 72/72 (3 suites) · tsc vert · lint vert

Objets contrôlés : ERP `erp.sgt_sec_r10`, branche `fix/sec-r10-cloture-agents`, `git diff 928b60a 00adc45` (17 fichiers) ; PWA `sgt_mobile`, branche `fix/sec-r10-pwa-423`, `git diff b215b29 d341dfd` (6 fichiers). Arbres suivis propres aux deux HEAD (seuls non suivis : `controle/CP-A1_CONSIGNE.md`, `controle/CP-A1_REPRISE_CODEX.md`, `controle/doyens/CP-A3/`, hors objet). Aucun push : `git ls-remote --heads origin | grep -c sec-r10` = 0 dans les deux dépôts.
Preuves brutes (hors dépôt) : `C:/Users/dherm/AppData/Local/Temp/claude/s/330977142460/scratchpad/CP-A3/audit/` (`phpunit-doyen.txt`, `phpunit-doyen.junit.xml`, `cas-exec.txt`, `cas-doyen.txt`, `jest.txt`, `tsc.txt`, `lint.txt`, `sonde/SondeCpA3DoyenAuditTest.php`, `sonde.txt`).

## Tests relancés par moi
| Suite | Commande | Résultat | Code de sortie |
|---|---|---|---|
| ERP complète | `php-8.3.30 vendor/bin/phpunit --do-not-cache-result --log-junit …` (SQLite mémoire, APP_KEY éphémère en variable), 20:46:25 → 20:49:39 | **428 tests, 1 926 assertions**, JUnit errors=0 failures=0 skipped=0 | 0 (lu sur phpunit, sans tube) |
| Comparaison JUnit | liste nom + classe des 428 cas, la mienne contre `controle/captures/CP-A3/phpunit-cp-a3.junit.xml` | **identiques** (diff vide) ; attributs racine identiques 428/1 926/0/0/0 | — |
| Sonde indépendante | `phpunit …/sonde/SondeCpA3DoyenAuditTest.php` (hors dépôt, phpunit.xml du projet) | **6/6, 21 assertions** | 0 |
| PWA | `npx jest --runInBand` / `npx tsc --noEmit` / `npm run lint` dans `sgt_mobile/app` | **3 suites, 72/72** ; tsc vert ; lint vert | 0 / 0 / 0 |

Non relancé : « export web local réussi » (affirmation non vérifiée).

🔴 Bloquants : aucun.

🟡 Importants :
- **I1 — B1 étend le faux positif A1 aux clôtures sans texte (fiche web AJAX, PWA statut, synchronisation).** `ConfirmationProvisoire.php:91-95` relit désormais `description`/`titre` enregistrés quand la requête ne les porte pas ; or `GardeCloture::lever` (`GardeCloture.php:92-112`) ne retire pas le marqueur du texte. Résultat prouvé par sonde P1 : tâche marquée puis **levée** par le manager (`est_provisoire=false`, `provisoire_leve_le` renseigné), clôture PWA `PATCH /statut` → **423**, `POST /synchroniser` type statut → **423** (avant 00adc45, ces requêtes sans texte passaient : la branche lisait `input('description')` seul). Sens plus sévère, aucune faille ; mais la levée du marquage, faite précisément pour rendre la tâche au circuit normal, redemande le mot de passe à chaque clôture. *Correction* : n'appliquer la branche marqueur que si `$tache === null || $tache->provisoire_leve_le === null` (et statut non déjà `termine`), + un test « levée puis clôture PWA = 200 ». Constat A1 du CP-A2 non traité.
- **I2 — Test 423 de `DetailTache` limité au statut.** `mobile.test.tsx:717` couvre la mutation de statut ; la branche archivage (`DetailTache.tsx:100-108`, `mettreEnFile(... { type: 'archivage' }, ..., confirmation)`) reste sans test, alors que le CP-A2 demandait les deux. *Correction* : un test identique avec le bouton d'archivage et 423 → entrée `archivage` en tête avec `confirmation.url`.

🟢 Améliorations :
- **A1 — Codes non listés traités comme définitifs.** `horsLigne.ts:220` ne garde que réseau, 401, 419, 429, ≥ 500 ; un **408** (délai dépassé, fréquent en 3G) ou 425 retirerait l'action de la file. Ajouter 408 à la liste des erreurs passagères.
- **A2 — R4 : inventaire partiel.** `sgt:agent-token --list` (`SgtAgentToken.php:92-117`) ne liste que les comptes `type_compte=agent_ia` et n'affiche pas la dernière utilisation (exigée par l'ancien point 4 du CADRAGE, retirée ligne 214). Les jetons du compte manager (`mcp-sgt`, génériques, point 4) n'ont toujours pas de commande. `--revoke=ID` supprime n'importe quel jeton sans contrôle de propriétaire : relire l'ID deux fois. La colonne token n'est pas affichée (conforme).
- **A3 — Périmètre B3 : commentaire autorisé par l'API, refusé par la synchronisation.** Sonde P5 : compte de service `codex`, `POST /taches/{id}/commentaires` sur tâche 100 % humaine → **201** (choix déclaré au rapport) ; le même commentaire via `/synchroniser` est refusé (`SynchronisationMobileController.php:35` avant le `match` de type). Incohérence sans enjeu pratique (jeton `mobile` exclusif) ; faire confirmer par le manager que commentaires et rapports sont hors décision B3.
- **A4 — Page 429** (`429-360.png`) : délai et lien présents, mais lien bleu navigateur par défaut et texte nu ; à passer au design.
- **A5 — Refactor non déclaré** : `Bouton` déplacé de `commun.tsx` vers `src/ui/Bouton.tsx` (+64/-62, ré-export conservé, rendu identique), utile pour éviter l'import circulaire bandeau ↔ commun ; le rapport ne le mentionne pas.
- **A6 — Restes CP-A2 non traités** (hors liste B/R4, à planifier) : JUnit sans en-tête SHA/horodatage ; trace d'auteur de l'archivage API ; file vidée à l'expiration de session ; bandeau absent de l'APK.

## Contrôle des affirmations du compte rendu CP-A3
| Affirmation | Statut | Preuve |
|---|---|---|
| B1 état fusionné, 4 cas (2 ordres × web/PWA) | **Confirmé** | `ConfirmationProvisoire.php:91-95` ; `ConfirmationProvisoireTest.php` dataProvider `misesAJourPartielles` (4 cas, présents dans les deux JUnit) ; effet de bord I1 |
| B3 garde commune : champs, statut, progression, sous-tâches, synchronisation avant anti-rejeu | **Confirmé** | `GardeCloture.php:38-43` ; appels `TacheApiController.php:207,285,335`, `SousTacheApiController.php:18,37,60`, `SynchronisationMobileController.php:35` (avant `insertOrIgnore`) ; sonde P4 : échéance, priorité, toggle et suppression de sous-tâche → 403, données inchangées |
| Routes web réservées aux humains | **Confirmé, antérieur** | `routes/web.php:40,47` middleware `not-agent-account` (`EnsureNotAgentAccount.php:18`), non modifié par 00adc45 |
| Refus du retrait du dernier agent, liste vide/null | **Confirmé** | `TacheApiController.php:234-237` (`array_key_exists` + `?? []`) ; test `foreach ([null, [], [$manager]])` ; sonde P2 `responsables_codes: []` → 403, agent conservé ; sonde P3 remplacement agent → autre agent accepté (conforme à « au moins un agent ») |
| update sous verrou en transaction | **Confirmé** | `TacheApiController.php:170-176` |
| Capacités des jetons inchangées | **Confirmé** | aucun fichier de jetons/capacités dans le diff ; `Sanctum::actingAs(..., ['mobile'])` limité au test |
| R4 commande `sgt:agent-token --list/--revoke` | **Confirmé : elle existe** (aussi sur `main`) | `SgtAgentToken.php:11-15` ; CADRAGE § 11 étape 0 ligne 202 ; réserves A2 |
| Bouton police + arrondi 7 px | **Confirmé** | `confirmer-mot-de-passe.blade.php:8` ; captures 360 et 1 280 : « Confirmer » même graisse et taille qu'« Annuler » |
| Page 429 : délai `Retry-After` + lien retour | **Confirmé** | `errors/429.blade.php:6-19` ; test `assertSee('Délai avant…')` + `route('password.confirm')` ; capture `429-360.png` (42 s, « Retour ») |
| Message 429 commun ERP/PWA | **Confirmé** | `429.blade.php:14` et `http.ts:75` : « Trop de tentatives. Patientez avant de réessayer. » |
| B2 403/404/409/422 retirés avec message, file avance ; passagères conservées | **Confirmé** | `horsLigne.ts:208-234` ; tests `mobile.test.tsx:592-640` (2 × 4 + 2 × 6 cas, avec et sans confirmation) ; réserve A1 (408) |
| 423 en synchronisation automatique attend le geste | **Confirmé** | appel `ouvrirConfirmation(id, true)` supprimé ; test `mobile.test.tsx:667` (`assign` non appelé avant l'appui, appelé après) |
| Bandeau avec `Bouton`, destination vérifiée, rejeu explicite | **Confirmé** | `BandeauHorsLigne.tsx:42-54` ; tests 643 (lien externe refusé, file intacte), 697 (rejeu au bouton) ; captures PWA 390 px conformes (deux boutons 48 px) |
| 428 / 1 926 ; 72 Jest ; TS + lint | **Confirmé** | relancés ci-dessus |
| Aucun push ni jeton révoqué | **Confirmé** (push) | `ls-remote` = 0 ; révocation : rien dans le diff qui l'exécute |

## Points validés
- **B1** levé (contournement en deux PATCH partiels fermé, 4 cas) — réserve I1 (sévérité accrue après levée).
- **B2** levé (file jamais figée par un refus définitif, confirmé ou non).
- **B3** conforme à la décision du manager : 403 motivé sur tâche humaine, accepté avec un agent responsable, retrait du dernier agent refusé (null, [], liste humaine, codes vides), synchronisation mobile couverte avant l'anti-rejeu ; manager humain non concerné (sonde P6 → 200).
- **R4** exécutable : commande présente, étape 0 avant déploiement, révocation sur accord du manager — réserve A2.
- Tests manquants du CP-A2 : `ouvrirConfirmation` ✅, bandeau ✅, 423 DetailTache ✅ statut / ❌ archivage (I2).
- Réserves mineures : bouton `.btn-save` ✅, page 429 ✅ (forme A4), bandeau `Bouton` ✅, message 429 aligné ✅. Points A1-A6 du CP-A2 : A5 traité ; A1, A3, A6 non traités ; A2 et A4 sans objet pour ce lot.

Coût du risque : non mesuré (aucune donnée d'exploitation fournie).

Mon verdict d'Expert-AUDIT-TECH-35 : les deux bloquants du CP-A2 (R1, R5) et la décision B3 du manager sont tenus et prouvés, par les tests de l'exécutant (relancés à l'identique, cas par cas) et par mes sondes indépendantes. Aucun bloquant. Avant le déploiement couplé, je recommande de corriger I1 (la levée du marquage doit rendre la clôture ordinaire) et d'ajouter le test I2. Avis consultatif ; GO / NO-GO au manager.

## 🧠 Bilan d'apprentissage — le-doyen-audit-controle-kt
- **Améliorations** : contrôler l'effet d'un correctif sur les constats « Améliorations » restés ouverts (B1 a étendu le faux positif A1 non traité aux requêtes sans texte).
- **Erreurs retenues** : récidive ERR-TEST-007 — première version de la sonde P4 comparait `date_echeance` à `null` alors que la factory la remplit ; corrigée en comparant à l'état initial lu.
- **Techniques apprises** : aucune nouvelle.
- **Compétences acquises** : aucune.
(Inscription via `apprendre.mjs` non faite : écriture dans `~/.claude` interdite par la consigne ; à inscrire par la session principale.)
