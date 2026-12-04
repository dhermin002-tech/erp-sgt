# le-doyen-audit-controle-kt — CP-A4 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 88/100
Tests relancés : ERP 436/436 (1 987 assertions, JUnit identique cas par cas) · PWA 73/73 (3 suites) · tsc vert · lint vert

Objets contrôlés : ERP `erp.sgt_sec_r10`, `git diff b6f5f05 4843c8d` (19 fichiers) ; PWA `sgt_mobile`, `git diff d341dfd 1942335` (2 fichiers). Aucun push : `git ls-remote --heads origin | grep -c sec-r10` = 0 dans les deux dépôts.
Preuves brutes (hors dépôt) : `C:/Users/dherm/AppData/Local/Temp/claude/s/330977142460/scratchpad/CP-A4/audit/` (`erp-test.log`, `erp-junit.xml`, `cas-doyen.txt`, `cas-exec.txt`, `jest.txt`, `tsc.txt`, `lint.txt`, `mutants.sh`, `mutants-resume.txt`, `mutant-*.txt`, `outils/runner.php`, `sonde/SondeCpA4DoyenAuditTest.php`, `sonde.txt`, `sonde-base-runner.txt`).

## Tests relancés par moi
| Suite | Commande | Résultat | Code de sortie |
|---|---|---|---|
| ERP complète | `php-8.3.30 artisan test --log-junit` dans le dépôt, arbre propre à 4843c8d (03/12 22:23 → 22:31) | **436 tests, 1 987 assertions**, errors=0 failures=0 skipped=0 | 0 (lu sur la commande, sans tube) |
| Comparaison JUnit | liste classe::nom des cas, la mienne contre `controle/captures/CP-A4/phpunit-cp-a4.junit.xml` | **436 = 436, diff vide** | — |
| PWA (1942335, avant toute retouche) | `npx jest --runInBand` / `npx tsc --noEmit` / `npm run lint` (04/12 01:46-01:47) | **3 suites, 73/73** ; tsc sans sortie ; `expo lint` vert | 0 / 0 / 0 |
| Sondes de mutation (copie `git archive 4843c8d`, hors dépôt) | 5 mutants, un par réserve, test ciblé | **5/5 tués** (tableau ci-dessous) | 1 attendu |
| Sonde indépendante | `SondeCpA4DoyenAuditTest.php`, 7 cas, sur la copie restaurée | 7/7 (comportements constatés ci-dessous) | 0 |
| Témoin de la copie restaurée | 3 classes nouvelles (Usages, Confirmation, SgtAgentToken) | 102/102, 434 assertions | 0 |

### Les nouveaux tests échouent-ils sans le correctif ?
| Mutant (ancienne règle remise sur la copie) | Test ciblé | Résultat |
|---|---|---|
| M1-R1 `agentRestreint` = `estCompteServiceAgent()` | `test_agent_ordinaire_ne_modifie_pas_une_tache_humaine_quil_a_creee` | **échoue** (1 échec) |
| M2-R2 comptes de service comptés comme agents | `test_compte_de_service_ne_se_compte_pas_comme_agent_responsable` | **échoue** |
| M3-R3 garde retirée de `CommentaireApiController` et `RapportController` | R3 + R1 | **2 échecs** |
| M4-R5 `$marquageLeve = false` | `test_marquage_leve_ne_redemande_pas_la_confirmation` | **échoue** |
| M5-R4 `--revoke` sans contrôle du propriétaire | `test_revoke_refuse_un_jeton_mobile_dun_humain` | **échoue** |

Incident de méthode, corrigé avant conclusion : la première passe donnait 5 mutants « vivants ». Cause : `vendor` en jonction vers le dépôt, donc `vendor/composer` résolvait `App\` vers le code original (prouvé par `ReflectionClass::getFileName()`). Correction : `vendor/composer` copié réellement, paquets en jonction, et lanceur `runner.php` qui charge l'autoload de la copie et s'arrête (code 9) si `GardeCloture` vient du dépôt. Les résultats ci-dessus sont ceux de la seconde passe.

🔴 Bloquants : aucun.

🟡 Importants :
- **I1 — Contournement de R3 par les ordres auto-adressés (à 4843c8d).** Un compte de service passe `peutOrchestrer()` (`User.php:97-100`). Il peut donc émettre un ordre sur une tâche entièrement humaine (`OrdreIaController::store`, sans `verifierModification`), le prendre, puis écrire par `rendre-compte`. Sonde P7 : `POST /ordres-ia` → **201**, `prendre` → 200, `rendre-compte` → 200, **1 commentaire** du compte de service sur la tâche humaine. La règle § 11 point 9 du CADRAGE (« n'écrit rien ») n'est donc pas tenue à 4843c8d. Le compte rendu ne parle que des ordres « émis par le manager ».
- **I2 — Objet en mouvement pendant le contrôle.** Le 04/12 vers 01:54-01:58, quelqu'un a modifié sans commit `app/Http/Controllers/Api/OrdreIaController.php` (+5, garde sur `store`, qui correspond à I1), `tests/Feature/Securite/UsagesMcpAgentTest.php` (+19, `test_ordre_auto_adresse_refuse_sur_tache_humaine`) et `sgt_mobile/app/src/ui/BandeauHorsLigne.tsx` (ordre des deux boutons inversé). Mes relances portent sur 4843c8d et 1942335 exacts : la suite ERP était terminée à 22:31 et Jest à 01:46. Ces retouches ne sont **ni contrôlées ni couvertes par mon avis**. Il faut les committer, puis relancer la suite complète ; le correctif I1 se vérifie par le mutant inverse.

🟢 Améliorations :
- **A1 — 408 toujours traité comme refus définitif** (`horsLigne.ts:220` à 1942335). Constat A1 du CP-A3 non traité.
- **A2 — Suppression de son propre commentaire** sur une tâche redevenue humaine : `DELETE /commentaires/{id}` par `dev-agent` → **204** (sonde P2, `CommentaireApiController.php:41-43`). Il s'agit de son propre contenu, enjeu faible. Le manager doit l'accepter ou l'aligner sur le point 9.
- **A3 — Formulation du compte rendu.** « clôture : `User::peutCloturer` utilise la même règle » n'est vrai qu'en partie. `peutCloturer` reste réservé aux comptes de service (`User.php:102-106`). Un agent ordinaire responsable reçoit 403 sur `termine` (sonde P4), ce qui est conforme au § 11 point 8 et antérieur.
- **A4 — Création de tâches humaines par un agent** : `dev-agent` crée une tâche aux seuls responsables humains → **201** (sonde P6), puis ne peut plus y écrire. C'est cohérent (création ≠ modification), mais cela produit des tâches orphelines de l'agent. À trancher.
- **A5 — Restes du CP-A2/A3 non traités** : JUnit sans en-tête SHA ni horodatage, file vidée à l'expiration de session, bandeau absent de l'APK, jetons OAuth humains (`OAuth SGT : …`, 1 h) absents de `--list` (simple remarque).

## Contrôle des affirmations du compte rendu CP-A4
| Affirmation | Statut | Preuve |
|---|---|---|
| `agentRestreint()` = tout `agent_ia` non manager | **Confirmé** | `GardeCloture.php` (diff) ; mutant M1 tué |
| Comptes de service exclus de « agent responsable » (R2) | **Confirmé** | `agentsExecutants()` (`orWhereNotIn ... COMPTES_SERVICE_AGENTS`) ; M2 tué ; sondes P3 (deux comptes de service seuls = humaine → 403) et P5 (agent remplacé par `codex` seul → 403) |
| Garde sur champs, statut, progression, sous-tâches, commentaires, rapports, archivage, suppression, synchronisation | **Confirmé**, sauf ordres (I1) | appels relevés par `grep verifierModification` ; sonde P1 : sous-tâche, archivage, suppression, rapport → 403, rien écrit ; restauration déjà refusée à tout agent (`ArchivesApiController.php:56`) |
| Statut, progression et sous-tâches sous `lockForUpdate` | **Confirmé** | `TacheApiController::changerStatut`/`majProgression`, `SousTacheApiController::sousVerrou` ; garde évaluée sur la ligne verrouillée |
| « Les ordres émis par le manager restent exécutables » | **Confirmé**, mais incomplet | vrai, mais les ordres émis par un compte de service ne sont pas fermés (I1) |
| R4 `--list` : dernière utilisation + section mcp-sgt ; `--revoke` protège le jeton mobile | **Confirmé** | `SgtAgentToken.php` ; `SgtAgentTokenTest` (3 cas) ; M5 tué ; noms de jetons concordants avec `ApiTokenController.php:32-35` |
| CADRAGE § 11 étapes 0, 4 et point 9 | **Confirmé** | diff `docs/projets/SEC-R10-001/CADRAGE.md` |
| R5 : marquage levé → pas de nouvelle confirmation, échoue sur l'ancien code | **Confirmé** | `ConfirmationProvisoire.php` ; règle identique à `TacheObserver.php:50,57` ; M4 tué |
| R7 : gabarit invité, carte, délai avec espace insécable, bouton 48 px | **Confirmé** | `errors/invite.blade.php`, `429.blade.php` (`min-height:48px`, `&nbsp;`) ; capture `429-invite-360.png` relue |
| R6 : 423 sur l'archivage dans `DetailTache` | **Confirmé** | `mobile.test.tsx` +28 lignes (file[0] `archivage` + `confirmation.url`, « Tâche archivée » absent) ; c'est un ajout de test, sans correctif à muter |
| Bandeau : une action principale, styles, seule l'erreur en alerte | **Confirmé** à 1942335 | `BandeauHorsLigne.tsx` : `secondaire={confirmation.ouverte}`, `accessibilityLiveRegion="polite"`, `role=alert` sur l'erreur seule ; retouche non commitée (I2) |
| 436/1 987 ; 73 Jest ; tsc + lint | **Confirmé** | relancés ci-dessus |
| Aucun push, déploiement ni révocation | **Confirmé** (push) | `ls-remote` = 0 ; rien dans le diff n'exécute de révocation |

## État des réserves du CP-A3
| Réserve | État |
|---|---|
| R1 agents IA hors comptes de service | ✅ Levée (M1, P1), sauf la voie des ordres (I1) |
| R2 compte de service compté comme agent | ✅ Levée (M2, P3, P5) |
| R3 commentaires et rapports | ⚠️ Levée sur l'API directe (M3), **contournable par les ordres** (I1) |
| R4 outillage des jetons | ✅ Levée (M5, 3 tests) |
| R5 confirmation après levée | ✅ Levée (M4) |
| R6 test 423 archivage | ✅ Levée |
| R7 page 429 | ✅ Levée (capture 360 px conforme) |
| Mineure : verrou statut, progression, sous-tâches | ✅ Levée |
| Mineure : bandeau | ✅ Levée à 1942335 ; bandeau APK toujours absent (antérieur) |
| Mineure : éditorial CADRAGE § 9 | non contrôlée par moi (domaine éditorial) |

## Points validés
- Les réserves R1 à R7 sont traitées et prouvées. Pour R1, R2, R3, R4 et R5, chaque nouveau test **échoue sur l'ancienne règle** (5 mutants tués sur une copie hors dépôt dont le chargement du code a été vérifié).
- Suite ERP identique cas par cas au JUnit de l'exécutant ; PWA verte.
- Aucune régression détectée : témoin de la copie restaurée à 102/102, suite complète verte.

Coût du risque : non mesuré (aucune donnée d'exploitation fournie).

Mon verdict d'Expert-AUDIT-TECH-35 : 4843c8d / 1942335 tient les réserves du CP-A3, avec des preuves que je considère fiables (tests relancés, mutants tués). Un seul point reste ouvert sur le fond : la voie « ordre auto-adressé puis rendre-compte » (I1), qui permet encore à un compte de service d'écrire sur une tâche humaine. Une correction est en cours dans l'arbre de travail, sans commit et hors de mon contrôle (I2). Avant le déploiement couplé : committer cette correction, relancer la suite complète, vérifier que le nouveau test échoue sans la garde. Avis consultatif ; GO / NO-GO au manager.

## 🧠 Bilan d'apprentissage — le-doyen-audit-controle-kt
- **Améliorations** : vérifier `git status` des deux dépôts à la fin du contrôle, pas seulement au début. Des retouches non commitées sont apparues pendant l'audit (I2). Les dater (`date -r`) par rapport aux relances permet de dire exactement quelle version mes résultats couvrent.
- **Erreurs retenues** : une copie de test dont `vendor` est une jonction vers le dépôt charge le code `App\` du dépôt, pas celui de la copie. Mes 5 mutants ont d'abord paru « vivants » à tort. Règle : avant toute sonde de mutation sur une copie, prouver par `ReflectionClass::getFileName()` que la classe mutée vient de la copie, et faire échouer le lanceur sinon.
- **Techniques apprises** : copie mutable d'un projet Laravel sans recopier `vendor` : `vendor/composer` et `vendor/autoload.php` copiés réellement, chaque paquet en jonction, puis lanceur PHPUnit qui charge l'autoload de la copie avant `PHPUnit\TextUI\Application`.
- **Compétences acquises** : aucune.
(Inscription via `apprendre.mjs` non faite : écriture dans `~/.claude` interdite par la consigne ; à inscrire par la session principale.)
