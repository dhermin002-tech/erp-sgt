# RECETTE_AUDIT — DESIGN-3011 (SGT #391)

**Auditeur** : le-doyen-audit-controle-kt (Expert-AUDIT-TECH-35) · **Date** : 01/12/2026
**Méthode** : AUDIT-6V, lecture seule (aucun fichier du projet modifié hormis ce rapport) · **Avis consultatif** : le manager décide du GO.

## 1. VISER — périmètre contrôlé

| Élément | Référence |
|---|---|
| ERP SGT | `erp.sgt` commit local `9e4fd3c` (seul commit au-dessus de `origin/main` 60f362a), 69 fichiers, +1963/-842 |
| Arbre de travail ERP | **2 fichiers modifiés non commités** : `controle/doyens/DESIGN-3011/design3011.sh`, `resources/views/projets/reclasser.blade.php` |
| Mobile | `sgt_mobile` commit `9e3e26f` (arbre propre) |
| Script de MEP | `design3011.sh` (version de l'arbre de travail, ANCIEN=be2c68e) |
| Hors périmètre | évaluation visuelle (Le-Doyen-Design), VPS (aucun accès utilisé) |

## 2. VÉRIFIER / 3. VIOLENTER — preuves produites

| Contrôle | Résultat | Preuve |
|---|---|---|
| PHPUnit ciblé `MarkdownTest` + `DesignSystemeTest` + `PreferenceTest` | 23/23, 60 assertions (2e passage) | scratchpad `phpunit_cible.txt` |
| 1er passage du même lot | 9/10 : 1 échec `rename(...storage/framework/views/...): Accès refusé (code 5)` = verrou de fichier Windows sur une vue compilée, **environnement, pas code** | sortie du 1er passage (tool-results) |
| Jest `tests/miseAJour.test.ts` | 5/5 | scratchpad `jest_maj.txt` |
| Sonde XSS `App\Support\Markdown` (14 charges : `<script>`, `<img onerror>`, balise en ligne, `javascript:` en casse mixte, entités `&#106;`, tabulation `&#x09;`, `data:`, `vbscript:`, autolien, titre avec guillemet, image `//hôte`, `/\hôte`, image par référence, attributs `{onerror}`) | **0 vecteur exécutable** : HTML supprimé, liens dangereux sans `href`, `java%09script:` devenu chemin relatif, `/\evil` encodé `/%5Cevil` (même origine), guillemets échappés `&quot;` | scratchpad `preuve_md_xss.txt` |
| Sonde fidélité Markdown (`<projet>`, `Collection<Tache>`) | **Texte perdu** (voir AUD-D02) | scratchpad `preuve_md_strip.txt` |
| Propagation du code de sortie de `tinker --execute` (exit(1)) | Lecture du code : tinker v3.2.0 appelle `execute($code, true)` et `return 1` sur toute exception ; psysh v0.12.24 `ExitPass` transforme `exit(1)` en `BreakException::exitShell(1)` → **code 1 propagé** : le contrôle des 18 pages déclenche bien le retour arrière | `vendor/laravel/tinker/src/Console/TinkerCommand.php:75-87`, `vendor/psy/psysh/src/CodeCleaner/ExitPass.php:32-35` |

Les résultats annoncés non rejoués (PHPUnit 285/285, tsc, eslint, jest 46/46, 20 pages en 200 sur copie prod) sont **repris, non mesurés par moi**.

## 4. VALIDER — réponses aux 5 points prioritaires

### 4.1 Résolution des conflits du rebase (PROJETS-001)
Comparaison `git diff be2c68e 9e4fd3c` :
- `TacheController::archives` : **logique inchangée** par rapport à la prod (seul ajout : `use App\Models\Projet;` à la ligne 6, inutilisé car le code appelle `\App\Models\Projet::` en nom complet). Filtre `projet_id` (l.213), `projetRattache:id,code,libelle,technique` (l.208), `Projet::reels()->visiblesPar($user)` (l.229) conservés.
- `taches/_hist_row` : `projetRattache` + exclusion du projet technique conservés ; seuls les émojis sont remplacés par des icônes.
- `taches/archives` : regroupement par `projetRattache->libelle` (hors technique) conservé ; ancienne `Tache::couleurProjet()` retirée (couleur fixe #003366). Écart mineur sur le compteur d'onglet (AUD-D06).
- `layouts/app` : entrées **Projets** (l.320 et l.387, compteur `$rajADecider`) conservées ; bascule FR/EN retirée (cohérent avec SetLocale forcé), route `preferences.locale` conservée pour le mobile.
- `rapports/projets/show` (rendu par `ProjetController::show`, l.141) : `libelleDoyen()/libelleDomaine()` ajoutés ; bloc `evolution` protégé par `@if(isEmpty())` (l.249) avant `->last()` (l.261).
**Conclusion : aucune régression PROJETS-001 détectée.**

### 4.2 Rendu non échappé `{!! !!}` et MessageNotification
- 8 sorties `{!! \App\Support\Markdown::html(...) !!}` dans `rapports/projets/show.blade.php` (l.84, 156-159, 223, 272, 282) et 1 `innerHTML` dans `agents/rapports.blade.php:329` alimenté par `@json` (drapeaux `JSON_HEX_TAG|APOS|AMP|QUOT`, pas d'évasion de `</script>`). Toutes passent par `Markdown::html` → **sûr** (sonde ci-dessus).
- Images : seules `src="/x"` (un seul `/` initial) sont gardées ; aucune route GET à effet de bord trouvée (`routes/web.php`), donc pas de CSRF par `<img>` interne.
- `MessageNotification::texte` est affiché en `{{ }}` (`layouts/app.blade.php:433`, `notifications/index.blade.php:23`) et en JSON API (`NotificationsApiController.php:15`) → **pas de risque XSS** ; simple `str_replace`.
- `agent_couleur` injecté dans `style=` est validé `^#[0-9a-fA-F]{6}$` (`MembresController.php:136`).

### 4.3 Robustesse de `design3011.sh`
Points solides : HEAD et arbre propre vérifiés, SHA présent sur `origin/main`, `composer.lock` inchangé, **une seule migration attendue** vérifiée par nom, archive PWA contrôlée, étiquette `avant-design3011`, trap ERR posé **avant** toute écriture, PWA conservée à côté, retour arrière code + caches + PWA, contrôle des 18 pages en `www-data` avec code de sortie effectif (4.1 Vérifier), contrôle couleur en base.
Migration sans `down()` : **acceptable** — données seules, idempotente (`whereIn` sur l'ancienne couleur), l'ancien code affiche #0E7490 sans erreur. Le retour arrière laisse la couleur sarcelle : risque nul.
Écarts : AUD-D01 (script non commité), AUD-D04 (file `sgt-queue` non redémarrée), AUD-D05 (tubes `| grep -q` sous `pipefail`), AUD-D09 (emplacement d'exécution).

### 4.4 Bandeau de mise à jour APK
- 404 → `if (!reponse.ok) return null` (`BandeauMiseAJour.tsx:35`) → rien affiché. Réseau coupé ou HTML 200 → `fetch`/`json()` lève, `retry: false` (l.46) → `data` indéfini → rien affiché. **Comportement silencieux confirmé, sans plantage.**
- Android seul (`Platform.OS === 'android'`), PWA et iOS non concernés. URL limitée à `^/telechargement/[\w.-]+\.apk$` sur l'origine de l'API ; la vraie protection reste la signature APK (Android refuse une mise à jour signée par une autre clé).
- Mais aucun dispositif serveur n'existe : AUD-D03.

### 4.5 Tests manquants significatifs
AUD-D07.

## 5. Constats

| ID | Gravité | Titre | Preuve | Recommandation |
|---|---|---|---|---|
| AUD-D01 | **P1** | Ce qui a été testé n'est pas ce qui est commité | `git status` : `design3011.sh` (ANCIEN `6353a62`→`be2c68e` l.9, fumée `/rapports/projets`→`/projets` et +3 pages projet l.65/70) et `projets/reclasser.blade.php:51` (`links('pagination::bootstrap-4')`→`links()`) **non commités**. La version commitée du script s'arrêterait au contrôle HEAD ; le SHA poussé n'aurait pas la pagination SGT sur « Reclasser » | Commiter ces 2 fichiers (nouveau commit ou `--amend` avant push), relancer au minimum `ProjetsTest`/tests de pagination + `DesignSystemeTest`, pousser, **déployer ce SHA** et utiliser la copie du script issue de ce SHA |
| AUD-D02 | P2 | Le Markdown supprime le texte entre chevrons | `app/Support/Markdown.php:18` `'html_input' => 'strip'` ; sonde : « Créer le dossier www/<projet>/ » → « www// », « Collection<Tache> et Vec<T> » → « Collection et Vec » | Passer à `'html_input' => 'escape'` (aussi sûr : le HTML est affiché en texte) ; adapter `MarkdownTest::test_le_html_saisi...` (vérifier l'absence de `<script` et `<img src=x`, plus la chaîne `onerror`) ; ajouter un test `<projet>` conservé |
| AUD-D03 | P2 | Bandeau APK sans publication côté serveur | Aucune occurrence de `telechargement` ni `version-android` dans `erp.sgt` (routes, `public/`, scripts, docs) ; seuls `version.ts` et son test les citent | Documenter et outiller la publication : `location /telechargement/` Nginx en `alias` hors dépôt (un dossier non suivi dans `public/` ferait échouer le contrôle « arbre propre » des prochains scripts), `version-android.json` + `version-android-recette.json`, en-tête `Cache-Control: no-cache`. Rappel : les APK 1.0.0 installées n'ont pas le bandeau, la 1.1.0 doit être diffusée à la main une fois |
| AUD-D04 | P3 | File d'attente non redémarrée | `design3011.sh` : seul `[ is-active sgt-queue ]` l.71 ; les scripts précédents arrêtent/relancent `sgt-queue` (`PROJETS-001/mep_projets001.sh:50,66`, `DEPS-001/deps001.sh:52,64`) | Ajouter `systemctl restart sgt-queue` après `systemctl reload php8.3-fpm` (et dans `retour()`), pour que le processus long ne garde pas l'ancien code en mémoire |
| AUD-D05 | P3 | Faux retour arrière possible par SIGPIPE | `design3011.sh:67-68` `curl -s ... \| grep -q` sous `set -o pipefail` : `grep -q` sort à la 1re correspondance, `curl` peut finir en code 23 ; le logo est à la ligne 365/511 d'une page de 21 Ko. Idem l.24 `tar tzf \| grep -q` (avant le trap : arrêt avec message trompeur) | Remplacer par `[[ "$(curl -s "$URL/login")" == *logo-kaytech-480* ]]` ou `grep -c ... >/dev/null` (lit tout le flux) |
| AUD-D06 | P3 | Compteur d'onglet « Par Projet » calculé autrement que les groupes | `taches/archives.blade.php:318` groupe par `Projet::cleTache()` ; l.331 groupe par `libelle` hors technique / « Sans projet » | Calculer `$parProjet` avant les onglets et afficher `$parProjet->count()` |
| AUD-D07 | P3 | Tests manquants | Aucun test pour : `MessageNotification::texte` (unitaire) et l'API `/api/v1/notifications` (message nettoyé) ; migration `2026_11_30_000003` ; rendu Markdown dans `projets.show` (fonctionnel) ; modal `agents/rapports` avec `</script>` dans un titre ; composant `BandeauMiseAJour` (404, réseau coupé, `code <= installé`) | Ajouter ces 6 tests courts avant la prochaine itération |
| AUD-D08 | P3 | Rechargement automatique de la PWA | `scripts/pwa.mjs:53-56` recharge la page au `controllerchange` ; prochain déploiement : saisie en cours perdue. Après un retour arrière, le nouveau SW (`skipWaiting`+`clients.claim`) reste actif jusqu'à fermeture des onglets | Acceptable ; à terme proposer « Nouvelle version — recharger » si un formulaire est modifié |
| AUD-D09 | P3 | Emplacement d'exécution du script | Le script est versionné dans `$APP/controle/...` ; une copie non suivie à cet endroit ferait échouer `git status --short` (l.17), et lancé depuis `$APP` il serait réécrit par `git switch` pendant sa lecture par bash | Exécuter la copie depuis `/root/` ou `/tmp/`, jamais depuis `$APP` |
| AUD-D10 | P3 | Propreté | `TacheController.php:6` `use App\Models\Projet;` inutilisé ; vérifier `APP_LOCALE` du `.env` de prod (le défaut `config/app.php` passe à `fr`, mais un `.env` à `en` reste prioritaire pour les tâches console, ex. rapport du soir) | `grep APP_LOCALE /var/www/erp-sgt/.env` sur le VPS ; retirer l'import |

Aucun P0.

## 6. Score et avis

| Domaine | Note |
|---|---|
| Sécurité (XSS, liens, images, notifications) | 19/20 |
| Non-régression PROJETS-001 | 19/20 |
| Script de MEP et retour arrière | 15/20 |
| Mobile / PWA / bandeau APK | 15/20 |
| Tests et traçabilité (dont arbre non commité) | 13/20 |
| **Total** | **81/100** |

**Avis : GO avec réserves.** Réserve bloquante avant push : AUD-D01. Réserves recommandées avant MEP (moins de 15 min) : AUD-D02, AUD-D04, AUD-D05. AUD-D03 n'empêche pas la MEP (bandeau silencieux tant que le fichier n'est pas publié) mais doit être traité avant d'annoncer la mise à jour automatique de l'APK.

## 7. VERROUILLER — contre-vérification attendue
1. `git status --short` vide et `git log origin/main -1` = SHA déployé.
2. Après AUD-D02 : `MarkdownTest` vert + sonde `<projet>` conservée en texte.
3. Après MEP : sortie du script contenant `DESIGN3011 OK`, les 18 pages en 200, `sgt-queue active`.

Mon verdict d'Expert-AUDIT-TECH-35 : livraison saine sur le fond (aucune faille XSS, PROJETS-001 intact, retour arrière fonctionnel) ; GO avec réserves, à condition de commiter et de tester exactement ce qui sera déployé.
