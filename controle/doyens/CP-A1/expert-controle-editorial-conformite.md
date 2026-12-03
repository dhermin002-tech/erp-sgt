# expert-controle-editorial-conformite — CP-A1 — 03/12/2026

**Périmètre examiné :** `9738ba0..30e4b64` — confirmer-mot-de-passe.blade.php, ConfirmationProvisoire.php, ConfirmationMotDePasseController.php, JetonsAgents.php, GardeCloture.php (messages), TacheApiController.php (messages 403), tools.js@c4b6f6b, CADRAGE.md §9 et §11, captures CP-A1.
**Méthode :** 3 passes (Exactitude → Risque → Forme) + contrôle multi-supports.

---

## Verdict : Validé sous réserve ⚠️
## Score : 88/100

---

## 1. Tableau de cohérence multi-supports

| Information | Blade (vue) | Middleware (MESSAGE) | Contrôleur (succès) | GardeCloture (403) | CADRAGE §9/R7 | Capture 1280 | Capture 360 |
|---|---|---|---|---|---|---|---|
| Durée de confirmation | "10 minutes" (calcul dynamique DELAI_SECONDES/60) | — | — | — | "dix minutes" | "10 minutes" | "10 minutes" |
| Actions sensibles | "clôture, archivage, suppression ou levée du marquage" | "action sur une tâche provisoire" | "action sur la tâche provisoire" | "clôturer, l'archiver, la supprimer ou lever son marquage" | identique | conforme | conforme |
| Terminologie centrale | "tâche provisoire (cas B)" | "tâche provisoire" | "tâche provisoire" | "Tâche provisoire (cas B)" | "tâche provisoire" / "cas B" | conforme | conforme |

Cohérence globale : **conforme**. La durée "10 minutes" / "dix minutes" (chiffre vs lettres) est acceptable (contextes différents : interface vs document interne).

---

## 2. Alertes réglementaires

Aucun vocabulaire propre à un secteur réglementé (santé, assurance CIMA, finance) n'est utilisé hors contexte.
Aucune promesse absolue ("garanti", "illimité", "sécurisé à 100 %").
Aucune donnée personnelle exposée dans les messages affichés.

---

## 3. Points importants (🟡)

### I-1 — MESSAGE_CLOTURE : formulation ambiguë pour les agents IA
**Fichier :** `app/Http/Controllers/Api/TacheApiController.php` (constante MESSAGE_CLOTURE)
**Passage exact :** `'Clôture réservée au manager : aucun responsable de cette tâche n'est un agent IA.'`
**Problème :** Un agent IA qui reçoit ce refus peut lire "aucun responsable n'est un agent IA" comme un constat sur les responsables de la tâche, et non comme "vous (compte de service) n'êtes pas désigné responsable". La logique réelle est l'inverse : un compte de service ne peut clôturer QUE les tâches dont il est responsable.
**Reformulation proposée :**
`'Clôture refusée : ce compte de service n'est pas désigné responsable de cette tâche.'`

### I-2 — Incohérence d'article dans les refus au manager humain
**Fichier :** `app/Http/Controllers/Api/TacheApiController.php`
**Passages exacts :**
- Chemin A : `'Seul le manager peut clôturer une tâche.'` (article défini)
- Chemin B : `'Seul un manager peut clôturer une tâche.'` (article indéfini)
**Problème :** "Seul le manager" affirme l'unicité du rôle (correct dans ce SGT), "Seul un manager" laisse entendre qu'il pourrait y en avoir plusieurs. Harmoniser sur "le manager" (article défini) dans les deux occurrences.

---

## 4. Corrections de forme (🟢)

### F-1 — Espaces insécables avant les deux-points (Blade)
**Fichier :** `resources/views/auth/confirmer-mot-de-passe.blade.php`, ligne 9
**Passage :** `(cas B) : clôture, archivage, suppression ou levée du marquage`
En typographie française web, le signe `:` est précédé d'une espace insécable. Remplacer l'espace ordinaire par `&nbsp;:` ou utiliser la propriété CSS `white-space` si la règle s'applique globalement au projet.
Priorité : prochaine révision (pas bloquant pour la publication).

### F-2 — Antécédent ambigu dans CADRAGE §9/R7
**Fichier :** `docs/projets/SEC-R10-001/CADRAGE.md`, §9, entrée R7
**Passage exact :** `"Sur 423 avec la propriété confirmer, le client PWA doit ouvrir cette URL puis proposer de relancer l'action au retour."`
"Cette URL" n'a pas d'antécédent clair dans la phrase. Reformulation proposée :
`"Sur 423 avec la propriété confirmer, le client PWA doit ouvrir l'URL de confirmation renvoyée dans la réponse, puis proposer de relancer l'action au retour."`

### F-3 — Sortie JetonsAgents : double nom de variable sans précision de contexte
**Fichier :** `app/Console/Commands/JetonsAgents.php`, ligne 99
**Passage :** `'SGT_API_TOKEN / KAYTECH_SGT_TOKEN'`
La barre oblique laisse entendre deux variables interchangeables sans explication. Le manager qui lit la sortie en direct ne sait pas laquelle renseigner où. Ajouter une note courte dans la ligne suivante ou dans --dry-run, par exemple :
`"claude-compte1 : SGT_API_TOKEN (MCP local) ou KAYTECH_SGT_TOKEN (passerelle) : <token>"`

---

## 5. Points validés

- Terminologie "tâche provisoire", "cas B", "levée du marquage", "clôturer", "archiver", "supprimer" : cohérente sur tous les supports lus (Blade, middleware, contrôleur, service, CADRAGE, captures).
- Apostrophes dans les chaînes PHP : vérification hexadécimale confirmée — U+2019 (RIGHT SINGLE QUOTATION MARK) utilisé dans les contractions françaises, U+0027 réservé aux délimiteurs de chaînes. Aucun risque de syntaxe PHP.
- Messages de validation : `'Le mot de passe est obligatoire.'` et `'Mot de passe incorrect.'` — corrects, clairs, en bon français.
- Message de succès après confirmation (ConfirmationMotDePasseController, ligne 35) : clair et actionnable.
- GardeCloture.MESSAGE (403 complet) : informatif, cite les preuves requises (/controle-doyens, dispense), en français correct, avec guillemets français pour « Validable ».
- tools.js@c4b6f6b : le corps du 403 est désormais transmis pour les codes 422, 409 et 403. Les agents liront le message complet de GardeCloture.MESSAGE. Correction conforme au CADRAGE §6 (R4).
- JetonsAgents.php : `"Copiez-le maintenant : il ne sera plus jamais affiché."` — impératif clair, urgent, sans ambiguïté.
- Captures 1280px et 360px : texte affiché identique au code Blade, lisible sur les deux formats.
- CADRAGE §11 (procédure bascule jetons) : lisible pour un manager non développeur, étapes numérotées, aucun secret exposé dans la documentation.
- Aucune mention de risque réglementaire. Aucune promesse absolue.

---

## 6. Priorité d'action

**Avant déploiement :**
- I-1 : corriger MESSAGE_CLOTURE (reformulation, 1 ligne).
- I-2 : harmoniser "Seul le manager" / "Seul un manager" (1-2 occurrences).

**Prochaine révision :**
- F-1 : espaces insécables Blade.
- F-2 : antécédent CADRAGE §9/R7.
- F-3 : précision sortie JetonsAgents.

---

## 7. Mention légale

Non applicable. Contenu interne (ERP, messages d'API, commande Artisan) sans diffusion publique.

---

## Bilan d'apprentissage — expert-controle-editorial-conformite

**Améliorations :** Vérification hexadécimale systématique des apostrophes dans les chaînes PHP avant de signaler un faux bug de syntaxe (U+2019 vs U+0027). Cette étape évite de remonter une alerte technique bloquante à tort sur un code typographiquement correct.

**Erreurs retenues :** aucune erreur commise sur cette tâche.

**Techniques apprises :** Audit de messages d'API destinés à des agents IA — appliquer la même grille de clarté que pour les messages utilisateur, car l'agent IA est lui-même un "lecteur" dont la compréhension du refus conditionne son comportement (boucle, escalade, abandon).

**Compétences acquises :** Lecture croisée code PHP + capture visuelle + documentation technique pour vérifier la cohérence d'un même libellé sur trois niveaux (source PHP, rendu HTML, capture écran) en une seule passe.
