# Le-Doyen-BD-KT — T400 — 01/12/2026
Commit contrôlé : 1265e1f
Verdict : Corrections demandées ❌
Score : 72/100

Périmètre : migration `database/migrations/2026_12_02_000001_ajouter_marquage_provisoire_aux_taches.php`, `app/Models/Tache.php`, `app/Observers/TacheObserver.php`, `app/Services/GardeCloture.php`, `docs/projets/SEC-R10-001/CADRAGE.md`. Lecture seule, aucune base de production consultée. SGBD visé : MySQL 8 (version mineure de production non vérifiée), tests en SQLite.

Test relancé : `php-8.4 vendor/bin/phpunit --filter ClotureProvisoireTest`, résultat `{"result":"passed","tests":27,"passed":27,"assertions":89}`.

## 🔴 Bloquants

**B1 — Les tâches provisoires existantes (#399, #401) ne seront jamais protégées.**
- La migration ne reprend aucune donnée, et c'est voulu : commentaire de la migration, lignes 9-10, « toutes les tâches existantes restent non provisoires » ; CADRAGE.md:123, D4 « migration sans reprise ».
- L'observateur ne marque une tâche que si le marqueur *apparaît*. Voir `TacheObserver.php:45-46` : `$marqueurAvant = $tache->exists && porteMarqueur(getOriginal(...))`, puis `if (! est_provisoire && ! $marqueurAvant && porteMarqueur(...))`. Une tâche existante dont la description porte déjà `[PROVISOIRE-CAS-B]` a `$marqueurAvant = true`, donc elle reste `est_provisoire = 0` pour toujours, même après une sauvegarde.
- Conséquence : #399 est justement en attente de validation et reste clôturable par un jeton d'agent après le déploiement. La barrière ne couvre que les futures tâches.
- Aucun des 27 tests ne couvre une tâche qui portait le marqueur *avant* la migration. La liste `grep "public function test"` le montre : seuls la création et l'ajout du marqueur sont testés.
- **Correctif demandé** : ajouter une commande de reprise versionnée, par exemple `php artisan taches:marquer-provisoires {--dry-run}`. Elle doit :
  1. repérer les tâches avec `GardeCloture::porteMarqueur(description, titre)` en PHP, et non avec REGEXP MySQL, pour garder exactement la même règle que le crochet et l'observateur ;
  2. cibler `statut <> 'termine'`, `archived_at IS NULL` et `deleted_at IS NULL`. Les tâches déjà terminées ou archivées ne sont pas touchées : ce sont des décisions passées. On les liste seulement pour arbitrage du manager ;
  3. écrire `est_provisoire = 1` par Query Builder, sans toucher `updated_at` (pas de reprise qui pollue la synchronisation), puis appeler `SynchroMobile::toucherTache()` sur chaque ligne pour que l'APK et la PWA reçoivent le champ ;
  4. journaliser la liste des identifiants modifiés : c'est le plan de retour, `UPDATE taches SET est_provisoire=0 WHERE id IN (...)` ;
  5. ajouter un test : tâche créée avec marqueur avant marquage, commande lancée, puis clôture par un jeton `mcp:*` refusée en 403.
- Ordre de déploiement : sauvegarde vérifiée, puis `migrate`, puis `--dry-run` relu par le manager, puis exécution, puis requête de contrôle `SELECT id, statut FROM taches WHERE est_provisoire = 1`, qui doit au minimum contenir 399 et 401 s'ils sont encore ouverts.

## 🟡 Importants

**I1 — Verrouillage MySQL.**
- Laravel génère trois ordres :
  - `ALTER TABLE ... ADD est_provisoire, provisoire_leve_le, provisoire_leve_par` : INSTANT sur 8.0.29+ malgré `AFTER`, INPLACE avant ;
  - `ADD CONSTRAINT ... FOREIGN KEY` : algorithme COPY quand `foreign_key_checks = 1` ;
  - `ADD INDEX`.
- Sur environ 400 lignes, la recopie dure moins d'une seconde. Le vrai risque est l'attente du verrou de métadonnées derrière une transaction longue : le worker, le rapport du soir ou la sauvegarde nocturne.
- Recommandation : déployer hors fenêtre de sauvegarde et de rapport, vérifier `SELECT VERSION()` et contrôler `SHOW PROCESSLIST` avant `migrate`.

**I2 — Le `down` perd la trace de levée.**
- `down` supprime `provisoire_leve_le` et `provisoire_leve_par` (migration:24-30). Le retour arrière est donc sûr pour le schéma, mais il efface les dates et auteurs de levée et la liste des tâches provisoires.
- La trace partielle subsiste dans `commentaires`, via `GardeCloture::lever()` (lignes ~80-84).
- Avant tout rollback en production, exporter `SELECT id, est_provisoire, provisoire_leve_le, provisoire_leve_par FROM taches WHERE est_provisoire = 1 OR provisoire_leve_le IS NOT NULL`.
- `test_migration_est_reversible` (test:261-270) ne vérifie que le schéma, sur une table vide.

**I3 — La levée n'est pas atomique.**
- `GardeCloture::lever()` fait d'abord `forceFill(...)->save()`, puis `commentaires()->create(...)`, sans `DB::transaction`. Si l'écriture du commentaire échoue, la levée est enregistrée sans motif.
- Correctif : envelopper les deux écritures dans `DB::transaction`.

## 🟢 Améliorations

- **A1 — Index inutile.** L'index `taches_provisoire_statut_index (est_provisoire, statut)` n'est utilisé par aucune requête : `grep -rn est_provisoire app routes resources` ne donne aucun `where('est_provisoire'...)`. Sa sélectivité est faible et il coûte à chaque écriture. Le supprimer, ou l'ajouter le jour où un écran filtre « provisoires en attente ».
- **A2 — Nommage.** `provisoire_leve_par` porte un identifiant d'utilisateur. La convention du schéma est le suffixe `_id` (`acteur_id`, `createur_id` ; voir `2026_11_20_000002_create_tache_statuts_table.php:14`). Proposer `provisoire_leve_par_id`, à changer avant le premier déploiement, tant que c'est encore gratuit.
- **A3 — Écritures sans utilisateur authentifié.** L'observateur n'applique aucune barrière hors authentification (`TacheObserver.php`, `if (! auth()->check()) return;`) : console, file d'attente, tinker. C'est assumé (accès serveur), mais à écrire dans CADRAGE.md, avec l'interdiction de clôturer des tâches depuis un job déclenché par un agent.
- **A4 — Les écritures en masse contournent l'observateur.** Recensement fait :
  - `GestionProjets.php:87-88` (fusion de projets) ne touche ni `statut` ni `archived_at` : sans risque ;
  - `ArchivesApiController.php:41-43` fait un `newQuery()->update(['archived_at'])` direct, mais la garde explicite est présente ligne 41 : conforme ;
  - `2026_11_19_000002_ajouter_indicateurs_taches.php:15` est une reprise historique.
  
  Règle à inscrire dans le cadrage : tout futur `Tache::...->update()` ou `DB::table('taches')` qui modifie `statut` ou `archived_at` doit appeler `GardeCloture::verifier()` explicitement.

## Points validés

- **Types et défauts** : `boolean` → `tinyint(1) NOT NULL DEFAULT 0`, donc aucune ligne existante en NULL et ajout immédiat. `timestamp NULL` est cohérent avec `archived_at` et `terminee_at` (`create_taches_table.php:22`).
- **Clé étrangère** : `constrained('users')->nullOnDelete()->cascadeOnUpdate()`. Elle ne bloque pas la suppression d'un utilisateur et ne casse pas l'historique. C'est la même convention que `tache_statuts.acteur_id`.
- **Champs protégés** : `est_provisoire` est hors `$fillable` (`Tache.php:16-20` et :31), donc aucune affectation de masse par requête. Il est casté en booléen et exposé à l'API (`TacheApiResource.php:25`).
- **Statuts** : la garde porte sur `'termine'`, seule valeur de `Tache::STATUTS_TERMINAUX` (Tache.php:38) et présente dans l'enum (`create_taches_table.php:19`). Les validations web gardent la même liste.
- **Suppression** : l'événement `deleting` couvre suppression douce et définitive (`TacheObserver::deleting`).
- **Marquage collant** : retirer le marqueur du texte ne lève pas le marquage. Seul `lever()` le fait, avec traçage. Test `test_un_agent_ne_peut_pas_retirer_le_marquage_par_modification`.
- **Conventions** : utf8mb4 / utf8mb4_unicode_ci et mode strict (`config/database.php:56-60`), snake_case respecté, migration avec `up` et `down`.
- **Tests** : 27/27 verts (89 assertions), y compris l'aller-retour de migration.

## Conditions de levée de la réserve

Les points suivants sont exigés avant le déploiement :
- B1 corrigé, avec commande de reprise et test ;
- I3 corrigé ;
- A1 et A2 décidés (supprimer ou garder, renommer ou non).

Sauvegarde de production vérifiée et restaurable avant `migrate`. Retour arrière : export de I2, puis `migrate:rollback --step=1`.

**Verdict Doyen-BD-KT : défavorable en l'état.** Le schéma est sain et réversible, mais sans reprise des marqueurs existants la barrière laisse #399 et #401 sans protection. Avis favorable dès que B1 et I3 sont corrigés et prouvés par test.
