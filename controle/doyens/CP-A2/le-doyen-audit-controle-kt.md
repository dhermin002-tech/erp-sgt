# le-doyen-audit-controle-kt — CP-A2 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 86/100

Objets contrôlés : ERP `erp.sgt_sec_r10`, branche `fix/sec-r10-cloture-agents`, HEAD `8ec829cc2662527460d47ffd7b07f1d6b822fff5` (périmètre `246aac6..8ec829c`, 1 commit) ; PWA `sgt_mobile`, branche `fix/sec-r10-pwa-423`, HEAD `b215b2905f01cf851ae2bd79f3511c8a22e7a765` (périmètre `76939e1..b215b29`, 1 commit). Arbres suivis propres aux deux HEAD : la version testée est bien la version commitée.
Preuves brutes (hors dépôt) : `C:/Users/dherm/AppData/Local/Temp/claude/bab84219a56d45a8/de07a7ad-88f6-4887-b954-27623e405f7c/scratchpad/CP-A2/le-doyen-audit-controle-kt/`.

## Tests relancés par moi
| Suite | Commande | Résultat | Code de sortie |
|---|---|---|---|
| ERP complète | `php8.3 vendor/bin/phpunit --do-not-cache-result --log-junit …/phpunit-doyen.junit.xml` (SQLite mémoire, APP_KEY éphémère en variable, `.env` non lu), 20:10:47 → 20:14:51 | **422 tests, 1 881 assertions**, JUnit errors=0 failures=0 skipped=0 | 0 (lu sur phpunit lui-même, pas de tube) |
| Sonde indépendante R1/R3 | `phpunit …/sonde/SondeCpA2DoyenAuditTest.php` (hors dépôt, phpunit.xml du projet) | 8/8, 15 assertions | 0 |
| Sonde Node `sgtFetch` (R2) | fonction extraite de `git show 8ec829c:resources/views/taches/show.blade.php`, `fetch`/`window` simulés | 5 cas conformes | 0 |
| PWA | `npm test` / `npm run typecheck` / `npm run lint` dans `sgt_mobile/app` | **3 suites, 49/49** ; tsc vert ; lint vert | 0 / 0 / 0 |

Ensemble des 422 cas de mon JUnit = ensemble des 422 cas du JUnit de l'exécutant (comparaison nom + classe par script : différence vide).

🔴 Bloquants : aucun.

🟡 Importants :
- **I1 — PWA : une action confirmée et refusée définitivement bloque toute la file, sans sortie.** Preuve : `app/src/api/horsLigne.ts` (`traiterFile`, branche `if (prochaine.confirmation) { … break; }`) ne retire jamais une entrée confirmée quel que soit le code (403, 404, 409, 422) ; le test de l'exécutant le revendique (`app/tests/mobile.test.tsx` « un archivage repris reste en file tant que le serveur refuse ») ; `BandeauHorsLigne.tsx` n'offre que « Confirmer » et « Rejouer », aucun « Abandonner ». Une tâche supprimée ou un droit retiré entre-temps bloque donc toutes les opérations hors ligne suivantes du manager. *Correction* : après un rejeu confirmé, retirer l'entrée sur 403/404/409/410/422 avec un message explicite (comme les entrées ordinaires), ou ajouter un bouton « Abandonner l'action » (cible 48 px) ; test Jest pour chaque cas.
- **I2 — PWA : le chemin de navigation vers la confirmation n'est couvert par aucun test.** Preuve : aucun test ne cite `ouvrirConfirmation`, `BandeauHorsLigne`, « Rejouer l'action » ni le traitement 423 de `DetailTache.tsx` (mutation `modification` et `archivage`) — recherche `grep -n "Rejouer\|Confirmer le mot de passe\|423\|BandeauHorsLigne\|ouvrirConfirmation" app/tests/*` : une seule occurrence, l'erreur simulée ligne 560. Sous Jest `Platform.OS` n'est pas `web`, donc `ouvrirConfirmation` sort sans rien faire. L'affirmation R5 « la PWA ouvre le formulaire de confirmation » n'est prouvée que par lecture de code. *Correction* : test avec `Platform.OS = 'web'` simulé et `window.location.assign` espionné (entrée en tête persistée AVANT la navigation), test de composant `DetailTache` sur 423 (statut et archivage), test du bandeau (affichage des deux boutons selon `ouverte`).

🟢 Améliorations :
- **A1 — Faux positif de confirmation (sonde S7).** Tâche dont le marquage a été levé (`provisoire_leve_le` renseigné) et dont la description garde le marqueur : renvoyer le formulaire web avec `statut=termine` redemande le mot de passe (redirection vers `/confirmer-mot-de-passe` constatée). Même effet sur toute tâche déjà terminée portant le marqueur. Cause : `ConfirmationProvisoire.php:91-94` lit le texte entrant sans vérifier qu'il y a changement d'état. *Correction* : n'appliquer cette branche que si `$tache === null` ou (`$tache->statut !== 'termine'` et `$tache->provisoire_leve_le === null`) ; un test. Sans effet de sécurité (le sens est plus sévère).
- **A2 — R8 : une référence décalée.** `TacheApiController.php:122` désigne `$user = $request->user();` ; la condition adaptée est à la ligne **123** (`abort_unless($user->isManager() || ($user->estCompteServiceAgent() …`). Les 24 autres références sont exactes au commit `8ec829c` (25/25 contrôlées, voir `r8-lignes.txt`) et leur nombre égale les 25 lignes `isManager()` retirées par CP-A1 (`git diff 9738ba0..30e4b64`). Nota : les références sont données au commit 8ec829c, pas au commit 30e4b64 où `:364` tombe sur une ligne vide.
- **A3 — JUnit sans attache de version.** Le JUnit ne porte ni SHA ni horodatage (format PHPUnit) ; sa seule attache est le commit qui l'ajoute. Joindre un en-tête texte (SHA, date de début et de fin, commande) à côté du XML.
- **A4 — Preuve Node R2 absente du dépôt.** Le rapport annonce « une exécution Node des deux fonctions du gabarit » sans artefact (`node-test.txt` date de 30e4b64 et concerne la passerelle). Je l'ai rejouée (`sonde-sgtfetch.txt`) : 423 même origine ou relatif → `window.location.assign(…/confirmer-mot-de-passe)` ; autre origine, `javascript:`, corps absent → alerte, aucune navigation. Joindre ce type de sortie à l'avenir.
- **A5 — Bouton « Confirmer »** : `.btn-save` (`public/sgt-systeme.css:225`) ne fixe ni police ni rayon ; sur la capture, son libellé est visiblement plus petit que celui d'« Annuler ». À trancher par le-doyen-design.
- **A6 — R3, volet trace d'auteur** : l'archivage API (`ArchivesApiController.php:46`, `update` direct) ne trace toujours pas l'auteur. Hors décision du manager ; à planifier.

## Points validés (statut R1 à R8)
| Réserve | Statut | Preuve |
|---|---|---|
| **R1** contournement marqueur + clôture | **Levée** | `ConfirmationProvisoire.php:91-94` (branche placée avant le test `est_provisoire`) ; 2 tests de l'exécutant (web 302, PWA 423, état inchangé). Ma sonde : S1 titre « statut : provisoire » (casse) web → confirmation, état inchangé ; S2 description `[provisoire-cas-b]` minuscules PWA → 423 ; S4 création web terminée → confirmation, 0 tâche créée ; S6 confirmation de 601 s → 423 ; S5 confirmation récente → 200 (décision humaine confirmée, tâche termine + provisoire, conforme au test historique). **Ordre inversé S3** : clôture d'une tâche ordinaire (200) puis ajout du marqueur sans statut (200) → état final `termine`, `est_provisoire=false` : l'état interdit « terminée + provisoire » n'apparaît pas (observateur, `! $dejaTerminee`). |
| **R2** fiche web silencieuse | **Levée** | `show.blade.php` : `Accept: application/json` dans `changerStatut`, branche 423 dans `sgtFetch` avec filtre d'origine ; `url.intended` = fiche (`ConfirmationProvisoire.php:51-56`) ; test `test_ajax_demande_confirmation_et_revient_a_la_fiche` (423 → confirmation → retour fiche → 200) ; ma sonde Node (5 cas). Seul appel AJAX de statut dans les vues : la fiche. |
| **R3** archivage et suppression par compte de service | **Levée** | `ArchivesApiController.php:42-44`, `TacheApiController.php:348-350` (`peutCloturer`) conformes à la décision du manager ; 2 tests (403 + aucune écriture, puis succès avec un agent IA) ; ma sonde S8 : compte `codex`, tâche sans aucun responsable → 403, non archivée. |
| **R4** jetons Codex préexistants | **Levée (documentaire)** | `CADRAGE.md` § 11 point 4 : inventaire de tous les jetons `agent.codex` (dont `sgt_codex_*`) dans la fenêtre de déploiement, avant activation de D2, colonne token exclue, révocation par ID après accord. Exécution réelle à vérifier le jour J (aucun inventaire fait, conforme à la consigne). |
| **R5** PWA bloquée sur 423 | **Partiellement levée** | Code présent et cohérent (file conservée, pas de rejeu automatique, même identifiant d'opération, archivage différé, URL filtrée sur même origine et chemin `/confirmer-mot-de-passe` = route ERP `routes/web.php:54`) ; 49/49 relancés. Réserves I1 (blocage de file) et I2 (navigation non testée). Déploiement couplé ERP + PWA rappelé dans le CADRAGE. |
| **R6** écran de confirmation | **Levée** (forme à confirmer par le-doyen-design, A5) | Blade : champ et actions `min-height:48px`, colonne sous 640 px, `btn-save`, message 14 px `role="alert"`, `aria-invalid` + `aria-describedby` ; `errors/429.blade.php` en français ; tests `test_erreur_de_confirmation_est_associee_au_champ` et 429 `assertSee('Trop de tentatives')`. Capture : PNG 360 × 740, état d'erreur « Mot de passe incorrect. » réellement affiché sous le champ (rendu Blade local, déclaré). |
| **R7** libellé | **Levée** | `TacheApiController.php:195` « Seul le manager peut clôturer une tâche. » ; plus aucune occurrence de « Seul un manager » dans `app/` et `resources/`. |
| **R8** preuve brute | **Levée** (A2, A3) | JUnit : 422 `<testcase>`, 0 failure/error/skipped, attributs racine 422/1 881 = résumé `phpunit-cp-a2.txt` ; contient les 6 nouveaux tests ; même ensemble que mon JUnit. 25/25 références `fichier:ligne` contrôlées (24 exactes, 1 décalée d'une ligne). |

Affirmations du compte rendu : 422 tests / 1 881 assertions — **confirmé** ; 49 tests PWA, tsc et lint verts — **confirmé** ; « aucune condition isManager n'a été remplacée dans CP-A2 » — **confirmé** (diff sans `isManager`) ; « aucun push » — **confirmé** (`git ls-remote --heads origin` sans branche `sec-r10` dans les deux dépôts).

Périmètre : ERP 15 fichiers modifiés, **aucun fichier interdit** (`GardeCloture.php`, `JetonMobileStrict.php`, `MembresController.php`, `ApiTokenController.php`, `TacheObserver.php`, migrations, `config/auth.php` absents du diff) ; PWA 5 fichiers sous `app/src` et `app/tests`. Fichiers non suivis `controle/CP-A1_CONSIGNE.md` (02/12 21:30) et `controle/CP-A1_REPRISE_CODEX.md` (03/12 10:38) : antérieurs au commit, hors objet.

Coût du risque : non mesuré (aucune donnée d'exploitation du client fournie pour I1).

Mon verdict d'Expert-AUDIT-TECH-35 : les conditions de GO du manager sont tenues côté ERP (R1, R3 levées et prouvées par sondes indépendantes, R4 levée sur le papier, à exécuter dans la fenêtre). Côté PWA, R5 fonctionne mais reste insuffisamment prouvée et peut bloquer la file hors ligne : corriger I1 et ajouter les tests I2 avant le déploiement couplé. Avis consultatif ; GO / NO-GO au manager.

## 🧠 Bilan d'apprentissage — le-doyen-audit-controle-kt
- **Améliorations** : comparaison par script de l'ensemble des cas du JUnit de l'exécutant avec celui de ma propre exécution (nom + classe), au lieu de seuls totaux.
- **Erreurs retenues** : aucune.
- **Techniques apprises** : extraire une fonction JavaScript d'un gabarit Blade au commit visé (`git show <sha>:fichier | sed '/^async function x/,/^}/p'`) et l'exécuter sous Node avec `fetch`/`window` simulés via `new Function`, pour prouver un comportement de navigateur sans navigateur ; vérifier une liste `fichier:ligne` aux deux commits (origine et HEAD) pour détecter le commit de référence et les décalages.
- **Compétences acquises** : revue d'une file hors ligne PWA (React Native web) sous l'angle « blocage en tête de file » d'une entrée non abandonnable.
(Inscription via `apprendre.mjs` non faite : écriture dans `~/.claude` interdite par la consigne ; à inscrire par la session principale.)
