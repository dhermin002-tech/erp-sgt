# CP-A3 — SEC-R10-001 · SGT #400 / 2210

Recette locale du 3 décembre 2026. ERP sur `fix/sec-r10-cloture-agents` à partir de `8ec829c` et de la décision manager intégrée à `928b60a`. PWA sur `fix/sec-r10-pwa-423` à partir de `b215b29`, correctif `d341dfd`.

## ERP

- **B1** — La confirmation de mot de passe lit le titre et la description tels qu’ils seraient après fusion de la requête avec la tâche enregistrée. Quatre cas vérifient les deux ordres, via la session web et via l’API PWA.
- **B3** — La garde commune exige un responsable agent IA pour les écritures d’un compte de service sur une tâche existante. Elle couvre la modification des champs, les routes statut et progression, les écritures sur les sous-tâches et la synchronisation mobile avant l’anti-rejeu. L’archivage, la suppression et la levée du marquage conservent leurs gardes. Les routes web de tâche sont réservées aux comptes humains. Le périmètre porte sur la tâche et sa progression. Les contributions autonomes de l’API, comme les commentaires et les rapports, continuent de suivre leurs règles d’accès propres.
- **B3, affectation** — Une modification autorisée est refusée si le remplacement des responsables retirerait le dernier agent IA. La vérification suit la résolution des codes agents et couvre aussi une liste vide ou nulle. La modification API lit la tâche verrouillée dans une transaction. Les tests vérifient le motif du 403, l’accord après affectation d’un agent, le refus du retrait et la conservation des données. Le test de synchronisation utilise une capacité Sanctum simulée en recette. Les capacités des jetons émis restent identiques.
- **R4** — Le § 11 du CADRAGE décrit l’inventaire préalable par `php artisan sgt:agent-token --list`, la validation des ID par le manager et la révocation `--revoke=ID` durant la fenêtre de bascule. La commande liste les jetons actifs des comptes de type agent IA.
- **Finitions** — Le bouton de confirmation reprend la police de l’interface et un arrondi de 7 px. La page 429 affiche le délai transmis par `Retry-After` et offre un lien de retour. Message commun à la PWA et à l’ERP « Trop de tentatives. Patientez avant de réessayer. »

## PWA

- **B2** — Les refus définitifs 403, 404, 409 et 422 retirent l’entrée, avec un message, même après confirmation. La file avance vers l’entrée suivante. Les erreurs réseau et les statuts 401, 419, 429 et 5xx conservent l’entrée et la suite de la file. Le 423 suspend le rejeu et conserve le contexte de confirmation.
- **Confirmation** — Un 423 durant la synchronisation automatique attend un appui sur le bouton. Le bandeau utilise `Bouton`, vérifie la destination de confirmation et propose un rejeu explicite après ouverture. Les tests couvrent le 423 dans `DetailTache`, le refus d’un lien externe, la navigation déclenchée par le bouton et le rejeu depuis le bandeau.

## Vérifications et captures

- ERP — 428 tests PHPUnit et 1 926 assertions réussis sur SQLite en mémoire. [Rapport JUnit complet](captures/CP-A3/phpunit-cp-a3.junit.xml).
- PWA — 72 tests Jest réussis. TypeScript, lint et export web local réussis.
- ERP — [Erreur de confirmation à 360 px](captures/CP-A3/confirmation-360.png), [erreur de confirmation à 1 280 px](captures/CP-A3/confirmation-1280.png), [page 429 à 360 px](captures/CP-A3/429-360.png). Les données et le délai de 42 secondes proviennent d’une recette locale.
- PWA — [Bandeau avant confirmation](captures/CP-A3/pwa-confirmation-390.png) et [bandeau avant rejeu](captures/CP-A3/pwa-rejeu-390.png). Captures de l’export web à 390 px sous Chrome, avec file synthétique et API simulée. L’API de tableau de bord n’est pas simulée au niveau du contrat, d’où le message d’erreur visible sous le bandeau.
- ✅ Vérifié agent KT — classes du bouton et du bandeau, cibles tactiles de 48 px, état d’erreur accessible, CSRF de la confirmation, barrières serveur et tests locaux.

## Bascule

Aucun push, déploiement ou inventaire de production. Aucun jeton révoqué. La validation du déploiement couplé ERP et PWA relève du manager.
