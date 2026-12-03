# expert-cybersecurite-kt — CP-A1 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 86/100
Avis G2 : favorable avec réserves (consultatif : la décision GO / NO-GO appartient au manager du projet)

Périmètre lu : `git diff 9738ba0..30e4b64` (ERP, branche `fix/sec-r10-cloture-agents`) et `c4b6f6b` (passerelle, branche `fix/sec-r10-erreur-403`).
Méthode : j'ai lu le code. J'ai relancé les tests dans une copie `git archive 30e4b64` placée dans le scratchpad (SQLite en mémoire, APP_KEY éphémère, aucun `.env` chargé). J'ai écrit 8 sondes jetables (P1 à P7, plus P5b à P5e), supprimées après usage. Aucun secret lu, aucune action sur la production, aucun commit.

## Sorties de tests relancées
- `ConfirmationProvisoireTest`, `tests/Feature/Securite/*`, `ClotureProvisoireTest` → `{"result":"passed","tests":126,"passed":126,"assertions":486}`, code 0.
- Passerelle : `node --test src/tools.test.js` → 4 tests, 4 réussis, 0 échec.
- Fichiers interdits : `git diff 9738ba0..30e4b64 -- GardeCloture.php JetonMobileStrict.php MembresController.php TacheObserver.php` est vide. Ces fichiers ne sont pas modifiés dans CP-A1.

## 🔴 Bloquants
Aucun.

## 🟡 Importants (à corriger avant la mise en production de #400, ou décision écrite du manager)

1. **R7 : on peut marquer et clôturer une tâche dans la même requête sans confirmation.**
   - Constat : `ConfirmationProvisoire::actionSensible` (`app/Http/Middleware/ConfirmationProvisoire.php:95-97`) renvoie `false` quand la tâche existante n'est pas encore provisoire. Or l'observateur la marque pendant la sauvegarde (`TacheObserver.php:57-58`). `GardeCloture` laisse ensuite passer, puisque le canal est humain.
   - Preuve (sonde P7, session PWA du manager, aucune confirmation) : `PATCH /api/v1/taches/{id}` avec `{description:"[PROVISOIRE-CAS-B] ajout", statut:"termine"}` → `HTTP 200 statut=termine est_provisoire=true`.
   - Risque : un agent qui pilote le navigateur du manager fabrique une « tâche provisoire clôturée par le manager » sans mot de passe. La consigne couvre ce cas à la création (§ 4.1.6), pas à la modification.
   - Correction exacte : dans `actionSensible`, après `if (! $tache->est_provisoire) {`, renvoyer `$cloture && $tache->statut !== 'termine' && GardeCloture::porteMarqueur($this->texte($request->input('description', $tache->description)), $this->texte($request->input('titre', $tache->titre)));` à la place de `return false;`.
   - Test à ajouter : la même requête en session PWA, puis en web PUT, doit répondre 423 ou 302 et ne rien changer en base.

2. **D2 : un compte de service peut archiver une tâche confiée uniquement à des humains, et ne peut pas la restaurer.**
   - Constat : `ArchivesApiController::archiver` ne contrôle que `canAccessTache` (`app/Http/Controllers/Api/ArchivesApiController.php:36`). Ce contrôle est maintenant vrai pour tout compte de service (`User.php`, `voitToutesLesTaches`). Le filtre du sprint ne s'applique pas hors sprint. L'écriture se fait par `newQuery()->update` (l. 42-43) : aucun auteur n'est tracé.
   - Preuve (sonde P1) : jeton de service, tâche `en_cours` dont tous les responsables sont humains → `HTTP 204 archived_at=true`. `restaurer` par le même jeton → `HTTP 403`.
   - Risque : un agent fait disparaître une tâche humaine active de la liste, sans trace. Cela contourne l'esprit de la décision du 02/12 (un agent ne retire une tâche que si un agent IA en est responsable).
   - Correction exacte : ajouter après la ligne 36 : `abort_if($request->user()->estCompteServiceAgent() && ! $request->user()->peutCloturer($tache), 403, 'Archivage réservé au manager : aucun responsable de cette tâche n’est un agent IA.');`. Ajouter aussi la même ligne au début de `TacheApiController::destroy`, car un `DELETE` de tâche humaine par un compte de service répond 200 (sonde P2). La consigne l'autorisait ; c'est au manager de trancher.
   - Tracer l'archivage : un commentaire ou un historique au nom du compte.

3. **Jetons Codex existants : la portée s'élargit dès le déploiement.**
   - Constat : `estCompteServiceAgent()` se fonde sur `agent_code` (`User.php`). Tout jeton déjà émis pour `agent.codex` par `sgt:agent-token` obtient donc la visibilité totale, l'orchestration (ordres, suppression) et la clôture des tâches confiées à un agent IA.
   - Preuve : capacités de ces jetons `taches:create, taches:update, …, mcp:read, mcp:write` (`app/Console/Commands/SgtAgentToken.php:21`), sans réémission.
   - Correction : inventorier puis révoquer ces jetons dans la même fenêtre que le déploiement (étape 4 du § 11 du CADRAGE). Ce ne doit pas être une étape facultative « après accord ».

4. **R7, web : une clôture lancée en AJAX tombe sur une erreur générique.**
   - Constat : sur la fiche web, le changement de statut passe par `sgtFetch` (`resources/views/taches/show.blade.php:635-656, 688`). La requête attend du JSON : elle reçoit un 423 (sonde P3 : `HTTP 423`), et l'utilisateur voit « Erreur serveur (423) ».
   - Effet : le blocage reste sûr, mais l'usage pose problème. Le manager ne peut clôturer qu'en passant par le formulaire de modification.
   - Correction : dans `sgtFetch`, sur `res.status === 423`, lire `confirmer` dans le JSON puis faire `location.href = confirmer`. `url.intended` vaut déjà la fiche.

## 🟢 Améliorations
- Confirmation : 20 essais par heure sont permis, soit 480 par jour, sur une session déjà détenue. Après 3 échecs consécutifs, alerter le manager (notification push ou Telegram) et invalider la session : un échec de confirmation dans la session du manager est un signal d'intrusion.
- `phpunit.txt` du dossier de preuves n'est qu'un résumé JSON d'une ligne. `codex-exec.log` est absent du dossier, ce qui rend invérifiable la réserve de ma relecture du 02/12 (« codex-exec.log sans jeton réel »). Dans les fichiers présents, j'ai cherché le motif `id|40 caractères` : 0 occurrence dans les captures, le rapport, le CADRAGE et `storage/logs/laravel.log`.
- `ConfirmationProvisoire::tache()` : si la liaison du modèle n'a pas encore eu lieu et que `Tache::find` renvoie `null`, la requête est traitée comme une création. Prévoir un repli strict : un identifiant présent mais introuvable doit répondre 404.
- Les comptes de service peuvent désormais prendre un ordre (`OrdreIaController::prendre`, `isAgentIa`) et en émettre (`OrdresIa::emettre:13`). Un agent peut donc s'émettre un ordre à lui-même puis le prendre. Ce risque est déclaré (§ 6) ; il doit être tranché avant de brancher un exécutant automatique.

## Réponses aux questions de la saisine
1. **Clôture, archivage, suppression ou levée d'une tâche provisoire par un compte de service ou un jeton : non**, quel que soit le chemin essayé.
   - Sondes : `PATCH /statut` 403 (P4b), `DELETE` 403 (P5c), `archiver` 403 (P5d), `synchroniser` 403 (P5b : `ability:mobile`), `progression=100` sans clôture (P5).
   - Le retrait du marqueur par un compte de service laisse `est_provisoire=true` (P4).
   - Tests verts : création de membre 403, changement de rôle 403, `auth/token` et `/mobile/session` refusés à `agent_ia` (`SessionMobileController.php:19`, `attemptWhen(! isAgentIa)`), aucun jeton `mobile` obtenable, page de confirmation refusée à un compte `agent_ia` (P6 : 302 par `not-agent-account`).
   - Réserve : les tâches **non** provisoires des humains peuvent être archivées ou supprimées (importants n° 2 et n° 3).
2. **Contournement de R7 :**
   - les jetons personnels sont volontairement exclus, et `GardeCloture` refuse tout jeton non `['mobile']` exact ;
   - un TransientToken n'existe qu'en session Sanctum stateful (même session que le web, donc même confirmation : c'est cohérent) ;
   - le délai de 600 s est correct (`shouldConfirmPassword(…, 599)`, test d'expiration vert) ;
   - limiteurs : préfixes `confirmation-mdp` et `confirmation-mdp-heure` présents (`routes/web.php`), indépendance testée ;
   - le journal des échecs ne contient que `user_id` et `ip` (`ConfirmationMotDePasseController.php:27`), et `password` est exclu du flash par défaut ;
   - **un trou : la modification qui marque et clôture en une fois** (important n° 1).
3. **Fuites :**
   - aucun jeton dans les captures ni dans les journaux locaux (0 correspondance) ;
   - `sgt:jetons-agents` n'écrit dans le journal que les codes, les id, les capacités et la date (`JetonsAgents.php:90-95`) ; le jeton en clair ne passe que par `$this->line` ;
   - le dry-run n'affiche ni la colonne `token` ni les jetons (`JetonsAgents.php:51-54`) ;
   - R4 : tous les messages 403 de l'application sont des chaînes fixes (recherche des `403` construits avec `$` : seul `GardeCloture.php:73` passe `$message`, toujours une constante). Un corps non-objet (HTML d'un proxy) n'est pas recopié (`typeof corps.message === "string"`). Pas de fuite par la limite de 500 caractères.
4. **Risques résiduels du § 6 : acceptables, aucun bloquant**, à condition que :
   - le manager les accepte par écrit ;
   - la révocation des jetons `*`, `mcp-sgt` du manager et Codex préexistants soit faite dans la fenêtre de déploiement (important n° 3) ;
   - les mots de passe SGT ne soient pas enregistrés dans le navigateur du poste où tournent les agents ;
   - l'émission d'ordres soit réservée au canal humain avant tout exécutant automatique.
   - Le connecteur OAuth claude.ai lié au manager reste le risque résiduel principal (rôle manager hors tâches provisoires) : décision du manager à prendre avant la clôture de #400.

## Points validés
- Invariant respecté : aucun `isManager()` des gardes humaines n'a été remplacé (`GardeCloture`, `JetonMobileStrict`, `MembresController`, `TacheObserver`, levée, annulation d'ordre, `ordres-ia/projets`, budget `ProjetApiController` ~80 inchangés).
- `peutCloturer` est évalué sur les responsables d'avant la requête. Un compte de service ne peut pas ajouter un responsable agent IA à une tâche confiée uniquement à des humains (`TacheApiController.php` update ~191-226, test vert).
- `destroy` appelle `GardeCloture::verifier` avant `delete()` (défense en profondeur).
- `sgt:jetons-agents` :
  - capacités exactes `['mcp:read','mcp:write']` ;
  - durée bornée de 1 à 365 jours ;
  - transaction avec verrou ;
  - refus si le compte est manager, n'est pas `agent_ia`, ou si son `username` ou son code est incohérent ;
  - mot de passe aléatoire jamais affiché.
- R4 : modification minimale (`src/tools.js:15`), 4 tests verts, troncature à 500 caractères.
- Bloquant B1 de T400 (jeton `*` vers jeton mobile) : toujours fermé ; la régression d'escalade passe aussi avec un jeton de service.

Non vérifié :
- comportement réel du client PWA `sgt_mobile` face au 423 ;
- capacités réelles des jetons en production ;
- contenu de `codex-exec.log` (absent) ;
- suite complète des 416 tests (seulement les 126 tests de sécurité relancés).

— Expert Cybersécurité KT
