# le-doyen-kt — CP-A2 — 03/12/2026
Verdict : Corrections demandées ❌
Score : 78/100

Périmètre relu : ERP `git diff 246aac6..8ec829c` (branche `fix/sec-r10-cloture-agents`), PWA `git diff 76939e1..b215b29` (branche `fix/sec-r10-pwa-423`), verdict `controle/CP-A1_VERDICT.md` lu en entier, section « Décisions du manager » comprise. Lecture seule. Aucun secret ni fichier `.env*` lu. Aucun commit. Aucun changement de branche.

Tests relancés par moi :
- ERP : `APP_KEY=<clé éphémère> php-8.4.28 vendor/bin/phpunit tests/Feature/Securite tests/Feature/Taches/ConfirmationProvisoireTest.php tests/Feature/Taches/ClotureProvisoireTest.php tests/Feature/Taches/ModifierTacheApiTest.php` → `{"result":"passed","tests":143,"passed":143,"assertions":549}`.
- PWA : `npx jest --runInBand tests/mobile.test.tsx` → 41/41 réussis. Le rapport annonce 49 tests sur l'ensemble des fichiers ; je n'ai relancé que ce fichier.
- Cas limites PWA hors dépôt : `scratchpad/CP-A2/le-doyen-kt/doyen.scratch.test.ts`, lancé avec `npx jest --roots <scratch> --modulePaths app/node_modules`, 3 tests réussis. Les sorties sont citées plus bas.

## 🔴 Bloquants

1. **R5 — un refus définitif après confirmation bloque toute la file hors ligne, sans issue.**
   - Constat : quand la tête de file porte `confirmation`, toute erreur autre que 423 (403, 404, 409, 422) la conserve et arrête la boucle (`app/src/api/horsLigne.ts:215-219`). Le message « L'action est toujours en attente. Réessayez. » s'affiche alors. Aucune action ne permet d'abandonner cette entrée (`app/src/ui/BandeauHorsLigne.tsx:39-60` ne propose que « Confirmer » et « Rejouer »). Toutes les opérations placées derrière restent donc bloquées pour toujours. La seule sortie est la déconnexion, et `expirer()` efface toute la file (`app/src/auth/session.ts:111-113`).
   - Scénarios réalistes : la tâche a été supprimée entre-temps (404 par liaison de route), son statut a changé sur le serveur (409, `SynchronisationMobileController.php:67`) ou les droits ont changé (403).
   - Preuve : test A du scratch. Une entrée confirmée suivie d'une progression, puis le serveur répond 409 à chaque envoi. Après 3 rejeux manuels et 3 automatiques, la sortie est `A envois 3 file 2 L'action est toujours en attente. Réessayez.` La progression placée derrière n'est jamais envoyée. Le test du dépôt `un archivage repris reste en file tant que le serveur refuse` (`tests/mobile.test.tsx` vers la ligne 600) fige ce comportement pour 403.
   - Correction exacte : dans `traiterFile`, ne conserver l'entrée confirmée que pour les erreurs transitoires : pas de réponse, 401, 419, 429 ou ≥ 500. Pour les autres codes, appliquer la branche ordinaire (retrait de l'entrée, message 409 ou « refusée par le serveur »). Remplacer le bloc des lignes 215-219 par `if (prochaine.confirmation && (code === undefined || code === 401 || code === 419 || code === 429 || code >= 500)) { message …; break; }` et laisser la suite traiter les codes 4xx. Adapter le test d'archivage : 403 retire l'entrée et affiche un message. Ajouter deux tests : 409 et 404 sur une entrée confirmée, qui doivent retirer la tête et laisser partir l'entrée suivante.

## 🟡 Importants

1. **R5 — une session expirée efface la file, y compris l'action qui attend sa confirmation.**
   - Constat : un 401 reçu pendant que la PWA est en mode connecté déclenche `expirer()` par l'intercepteur (`session.ts:120-124`), puis `effacerHorsLigne` (`session.ts:113`).
   - Preuve : test B du scratch. Un 401 sur « Rejouer » donne la sortie `B file 0 id null`.
   - Ce comportement existait avant le lot (`git show 76939e1:app/src/auth/session.ts` ligne 113) : ce n'est pas une régression. Il contredit pourtant la consigne « file hors ligne conservée ». Au démarrage, le 401 de `restaurer` n'efface rien, car `utilisateur` est encore nul. La perte touche donc le cas où la session expire alors que /app/ est ouverte.
   - Correction : soit ne vider la file que sur une déconnexion volontaire ou un changement d'utilisateur, en gardant la clé par `id` ; soit consigner cette limite par écrit dans le CADRAGE § R7 pour décision du manager.

2. **R5 — navigation automatique depuis une synchronisation en arrière-plan.**
   - Constat : quand un 423 arrive pendant un rejeu automatique (reconnexion, minuteur de 15 s), `traiterFile` appelle `ouvrirConfirmation(id, true)` (`horsLigne.ts:211`). Cet appel fait `window.location.assign` alors que l'utilisateur peut être en train de saisir un commentaire ou un rapport non encore placé en file. La saisie est perdue.
   - Rien n'est rejoué automatiquement, ce qui est conforme, mais l'interface quitte l'écran sans geste de l'utilisateur.
   - Correction : dans le cas automatique, enregistrer `confirmation` et afficher le bandeau, sans naviguer. Garder la navigation immédiate pour une action directe de l'utilisateur (`mettreEnFile` depuis `DetailTache`, `horsLigne.ts:110-111`).

## 🟢 Améliorations

- `rejouer` renvoie la promesse déjà en cours (`horsLigne.ts:144-146`). Si l'utilisateur appuie sur « Rejouer » pendant un passage automatique, l'option `confirmer=true` est ignorée et il doit appuyer une seconde fois. On peut enchaîner un second passage avec `confirmer` quand le premier se termine.
- Si un 423 arrive sans `confirmer` (`url: null`), le bandeau n'affiche aucun bouton (`BandeauHorsLigne.tsx:41,52`) et la tête reste bloquée. L'ERP envoie toujours `confirmer`, mais un repli vers `/confirmer-mot-de-passe` rendrait le client plus robuste.
- Le web (`show.blade.php:650-653`) filtre l'URL sur l'origine seulement, la PWA (`http.ts:47-52`) sur l'origine et le chemin `/confirmer-mot-de-passe`. Aligner le web sur la PWA.
- `route('password.confirm')` produit une URL absolue. Derrière Nginx avec terminaison TLS, si les mandataires de confiance sont mal réglés, le schéma peut sortir en `http` : le filtre d'origine refuse alors l'URL, des deux côtés. C'est sans danger mais l'action devient impossible. À vérifier lors de la recette en production (une seule requête 423 suffit).
- Après un 423 sur l'archivage, `mettreEnFile` navigue puis `onSuccess` s'exécute (`DetailTache.tsx:104-117`). Sans conséquence, puisque la page est quittée, mais le retour `'en-file'` mériterait d'être distingué.

## Réponses aux questions

**(1) Corrections dans le code, sans régression.**
- R1 : `actionSensible` traite d'abord la clôture accompagnée de `provisoire` ou du marqueur, avec ou sans tâche existante (`ConfirmationProvisoire.php:91-94`). Les deux tests web 302 et PWA 423 vérifient que l'état ne change pas (`ConfirmationProvisoireTest.php`, `test_web_confirme_…`, `test_pwa_confirme_…`). Le contournement en deux requêtes (marquer, puis clôturer) est couvert par `est_provisoire` (`:96-102`).
- R3 : `peutCloturer` s'applique après la garde dans `ArchivesApiController.php:42-44` et `TacheApiController.php:348-350`, conformément à la décision du manager. Les tests 403 vérifient l'absence d'écriture, puis le succès avec un responsable agent IA (`UsagesMcpAgentTest.php:327-347`).
- R7 : le libellé « Seul le manager peut clôturer une tâche. » est identique aux trois endroits (`TacheApiController.php:125,195,272`).
- Absence de régression :
  - L'APK avec jeton `['mobile']` sort par `canalSessionManager`, `TransientToken` uniquement (`ConfirmationProvisoire.php:65-74`, inchangé).
  - Les agents sont exclus par `isAgentIa()` (`:68`).
  - Pour le manager web, les tâches non provisoires restent inchangées. Les suites ciblées sont vertes (143/143).

**(2) R2 — parcours AJAX de la fiche : levée.**
- `changerStatut` envoie `Accept: application/json` (`show.blade.php:702`) et l'intergiciel répond 423 en JSON (`ConfirmationProvisoire.php:58-59`).
- `url.intended` pointe vers la fiche hors `api/*` (`:51-55`).
- `sgtFetch` lit `confirmer`, vérifie la même origine et navigue (`show.blade.php:648-659`). Sinon il affiche une alerte au lieu de rester silencieux.
- Le test `test_ajax_demande_confirmation_et_revient_a_la_fiche` vérifie le 423, le retour à la fiche après confirmation et le second envoi accepté.
- Les autres actions sensibles de la fiche (archiver et lever, lignes 230 et 238) sont des formulaires classiques en 302.

**(3) R5 — file hors ligne : partiellement levée.**
- Aucune perte sur 423 : toute la file est conservée avec ses identifiants (test du dépôt `conserve toute la file sur 423…`). L'état est enregistré avant la navigation : `sauver`, puis `await stockage`, puis `assign` (`horsLigne.ts:166-179`).
- Pas de rejeu automatique tant que la tête est bloquée (`:188`). Seul « Rejouer » passe `confirmer=true` (`BandeauHorsLigne.tsx:53`).
- La reprise réutilise le même identifiant `operation`, car `{...prochaine, confirmation}` est recopié (`:208`).
- Le scratch C montre qu'une coupure réseau pendant le rejeu confirmé conserve l'entrée et la renvoie avec le même identifiant : `[op, op]`.
- Retour sur /app/ sans confirmer : `ouverte=true`, aucun envoi automatique. « Rejouer » renvoie un 423 et rouvre le formulaire.
- Plusieurs opérations : celles qui suivent attendent. Une seconde clôture placée en file passe dans les 10 minutes de la confirmation.
- Défauts restants : 🔴1 (refus définitif = blocage permanent) et 🟡1 (401 = effacement).

**(4) La PWA n'expose ni suppression ni levée : vérifié.**
- Les seuls appels d'écriture sur les tâches sont `/statut` (`sgt.ts:78`), `/archiver` (`DetailTache.tsx:103`, `horsLigne.ts:193`), `/synchroniser` (`horsLigne.ts:195`), la création (`sgt.ts:126`, sans statut), `PATCH responsables` (`sgt.ts:131`) et `/restaurer` (`ContenuRubrique.tsx:274`).
- Les seuls `api.delete` visent des appareils push ou des applications (`sgt.ts:169`, `inscriptionPush.ts:21`) et le jeton (`session.ts:101`).
- Aucune occurrence de `provisoire` ni de `lever` dans `app/src`.

**(5) Cohérence du format 423 entre l'ERP et la PWA : conforme.**
- L'ERP renvoie `{message, confirmer: route('password.confirm')}` (`ConfirmationProvisoire.php:59`), et cette route vaut `/confirmer-mot-de-passe` (`routes/web.php:54`).
- La PWA lit `response.data.confirmer` (`http.ts:41-45`) et accepte exactement ce chemin sur la même origine (`http.ts:47-52`). Le message 423 est traduit (`http.ts:72-73`).
- Le rejeu de file passe par `api.taches.synchroniser` avec `type=statut` et `statut` dans le corps, donc détecté par l'intergiciel (`ConfirmationProvisoire.php:85-87`, `routes/api.php:125`).

## Points validés — statut des réserves

| Réserve | Statut | Preuve |
|---|---|---|
| R1 | levée | `ConfirmationProvisoire.php:91-94`, 2 tests |
| R2 | levée | `show.blade.php:648-659,702`, `ConfirmationProvisoire.php:51-59`, test AJAX |
| R3 | levée (archivage et suppression) | `ArchivesApiController.php:42-44`, `TacheApiController.php:348-350`, 2 tests |
| R4 | levée sur le papier | `CADRAGE.md` § 11 point 4. L'exécution réelle reste à prouver dans la fenêtre de déploiement |
| R5 | **partiellement levée** | 🔴1 et 🟡1 ci-dessus |
| R6 | hors de mon domaine, code présent | `confirmer-mot-de-passe.blade.php` (48 px, `btn-save`, `aria-*`), `errors/429.blade.php`. Jugement : le-doyen-design |
| R7 | levée | `TacheApiController.php:125,195,272` |
| R8 | levée | `phpunit-cp-a2.junit.xml` (`tests="422" errors="0" failures="0"`). Références `fichier:ligne` dans le rapport, contrôlées par sondage (`User.php:147`, `TacheApiController.php:122`) |

Avis consultatif : le GO / NO-GO appartient au manager. Le couplage ERP + PWA voulu par le manager suppose de corriger 🔴1 avant le déploiement. La correction tient en une dizaine de lignes et deux tests, avec un nouveau contrôle ciblé du seul fichier `horsLigne.ts`.

---

## 🧠 Bilan d'apprentissage — le-doyen-kt
- **Améliorations** : pour juger une file hors ligne, j'ai testé les codes de refus définitifs (404, 409) sur l'entrée de tête, en plus des cas demandés (423, réseau, session). C'est ce qui a révélé le blocage permanent.
- **Erreurs retenues** : aucune.
- **Techniques apprises** : on peut lancer un test Jest hors dépôt, sans toucher au projet, avec `npx jest --rootDir . --roots <dossier temporaire> --modulePaths <app>/node_modules --testMatch '**/*.scratch.test.ts'`. Sans `--modulePaths`, les `jest.mock` de paquets échouent avec « Cannot find module ».
- **Compétences acquises** : aucune.
