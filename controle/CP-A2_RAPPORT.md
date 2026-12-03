# CP-A2 — SEC-R10-001

SGT #400 · branche fix/sec-r10-cloture-agents · verdict relu au commit 246aac6, section « Décisions du manager » comprise.

| Réserve | Correction et preuve |
|---|---|
| R1 | Confirmation exigée si la clôture apporte aussi un marqueur dans le titre ou la description, ou provisoire=true. Deux tests Feature vérifient la réponse web 302, la réponse PWA 423 et l’état inchangé. |
| R2 | La fiche envoie Accept: application/json. sgtFetch lit la propriété confirmer d’un 423 et ouvre l’URL sur la même origine. La session web garde la fiche comme destination. La recette PHP couvre le retour et le nouvel envoi. Une exécution Node des deux fonctions du gabarit a vérifié la navigation sur 423. |
| R3 | Un compte de service doit satisfaire peutCloturer avant d’archiver ou de supprimer. Les tests vérifient 403 et l’absence d’écriture pour des responsables humains seuls, puis le succès avec un responsable agent IA. |
| R4 | Le CADRAGE § 11 place l’inventaire et la révocation des anciens jetons Codex dans la fenêtre de déploiement et avant l’activation de D2. La procédure consigne les identifiants et les métadonnées utiles. |
| R5 | La PWA ouvre le formulaire de confirmation de même origine après avoir persisté la tête de file et son état. Au retour sur /app/, le rejeu est proposé à l’utilisateur. La reconnexion et le minuteur n’envoient aucune opération tant que la tête est bloquée. |
| R6 | Champ et actions à 48 px minimum, actions empilées sur mobile, bouton Confirmer en btn-save et page 429 en français. Le message à 14 px est lié au champ via aria-describedby, avec aria-invalid. [Capture mobile de l’erreur](captures/CP-A1/cp-a2-confirmation-erreur-360.png). |
| R7 | « Seul le manager peut clôturer une tâche. » est le message des refus ordinaires. L’assertion existante vérifie ce libellé. |
| R8 | [Rapport JUnit complet](captures/CP-A1/phpunit-cp-a2.junit.xml) et [résumé PHPUnit](captures/CP-A1/phpunit-cp-a2.txt). |

## Vérifications

- 422 tests PHPUnit réussis, 1881 assertions, code 0. Le JUnit confirme zéro erreur et zéro échec.
- SQLite en mémoire, bootstrap isolé du fichier de configuration local.
- Le contrôle visuel Chromium part d’un rendu Blade de l’état d’erreur avec les actifs locaux.
- R3 ajoute un contrôle dans ArchivesApiController::archiver et TacheApiController::destroy. Aucune condition isManager n’a été remplacée dans CP-A2.
- Le test historique du manager qui ajoute un marqueur à une tâche déjà terminée fournit une confirmation récente. Le contrôle du refus pour l’agent est conservé.
- PWA, branche fix/sec-r10-pwa-423 et commit b215b29. 49 tests Jest réussis, contrôle TypeScript et lint verts. Les tests couvrent la conservation de toute la file, l’absence de rejeu automatique, la reprise avec le même identifiant, l’archivage différé et le filtrage de l’URL de confirmation.

## Références des adaptations CP-A1 demandées par R8

- app/Models/User.php:147, app/Models/Tache.php:71, app/Models/Projet.php:83.
- app/Services/AnalyseTaches.php:46, app/Services/OrdresIa.php:13, app/Services/RattachementTache.php:129.
- app/Services/RapportProjetService.php:100,112,143,149,168,178.
- app/Http/Controllers/Api/TacheApiController.php:122,194,271,343,364.
- app/Http/Controllers/Api/OrdreIaController.php:27,39 et app/Http/Controllers/Api/ProjetRapportApiController.php:24,39.
- app/Http/Controllers/Api/ProjetApiController.php:31, app/Http/Controllers/Api/RapportAgentApiController.php:19 et app/Http/Controllers/Api/SupervisionApiController.php:87,93.

## Périmètre et mise en production

- La PWA couvre les actions sensibles actuellement proposées par son interface, la clôture et l’archivage. La synchronisation conserve les autres entrées de la file. Les commandes de suppression et de levée du marquage ne sont pas exposées par la PWA actuelle.
- Le déploiement doit coupler l’ERP et la PWA, après le nouveau contrôle prévu par le manager.
- Aucun push, déploiement, inventaire réel ni révocation.
