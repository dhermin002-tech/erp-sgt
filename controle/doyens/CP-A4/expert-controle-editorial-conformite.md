# expert-controle-editorial-conformite — CP-A4 — 03/12/2026

Verdict : Validé ✅
Score : 97/100

**Périmètre examiné :** ERP `b6f5f05..4843c8d` (GardeCloture.php, SgtAgentToken.php, JetonsAgents.php, 429.blade.php, errors/invite.blade.php, CADRAGE.md §11 étapes 0, 4, point 9) + PWA `d341dfd..1942335` (BandeauHorsLigne.tsx) + rapports CP-A3 et CP-A4_RAPPORT.md.
**Méthode :** 3 passes (Exactitude → Risque → Forme) + contrôle de cohérence multi-supports ERP/PWA/documentation + vérification du point A-1 ouvert depuis CP-A1.

---

## 1. Tableau de cohérence multi-supports

| Information | ERP web / API (PHP) | Documentation (CADRAGE §11) | PWA (TSX) | Cohérent ? |
|---|---|---|---|---|
| Écriture refusée — tâche entièrement humaine | "Écriture réservée au manager : aucun responsable de cette tâche n'est un agent IA." (`GardeCloture.php:40`, MESSAGE_ECRITURE) | Point 9 : "n'écrit rien sur une tâche dont aucun responsable n'est un agent IA exécutant" | — (message API, non affiché côté PWA) | ✅ |
| Retrait dernier agent | "Un agent IA ne peut pas retirer le dernier agent IA responsable." (`GardeCloture.php:42`, MESSAGE_DERNIER_AGENT) | Point 9 : "ne peut pas retirer le dernier agent IA responsable" | — | ✅ |
| --revoke refusé | — | Étape 0 : "La révocation refuse tout jeton qui n'appartient ni à un agent IA ni à la famille `mcp-sgt`" | — | ✅ — message code (`SgtAgentToken.php:157-158`) reprend la même formulation |
| Section --list comptes humains | "Jetons mcp-sgt des comptes humains" (`SgtAgentToken.php:121`) | Étapes 0 et 4 : "y compris les jetons `mcp-sgt` des comptes humains" | — | ✅ |
| Commande bascule étape 1 | `sgt:jetons-agents {--dry-run} {--creer}` (`JetonsAgents.php:13`) | Étape 1 : "`sgt:jetons-agents --dry-run`… "`sgt:jetons-agents --creer`" | — | ✅ |
| Consigne bandeau — confirmation fermée | — | — | "Confirmez votre mot de passe pour reprendre la synchronisation." (`BandeauHorsLigne.tsx:39`) | ✅ (inchangé depuis CP-A3) |
| Consigne bandeau — confirmation ouverte | — | — | "Après avoir confirmé votre mot de passe, relancez l'action en attente." (`BandeauHorsLigne.tsx:37`) | ✅ |
| Erreur bandeau | — | — | "L'action reste en attente. Réessayez." (`BandeauHorsLigne.tsx:20`) | ✅ — nouveau message, clair et non technique |

---

## 2. Alertes réglementaires

Aucun vocabulaire propre à un secteur réglementé. Contenu interne (ERP, PWA, commandes Artisan, documentation projet) sans diffusion publique. Aucune promesse absolue, aucune donnée personnelle exposée dans les nouveaux textes. Aucune alerte.

---

## 🔴 Bloquants

Aucun.

---

## 🟡 Importants

Aucun.

---

## 🟢 Améliorations

### A-1 — CADRAGE §9/R7 : antécédent « cette URL » toujours non corrigé (ouvert depuis CP-A1)

**Preuve :** `docs/projets/SEC-R10-001/CADRAGE.md`, §9, entrée R7 : "le client PWA doit ouvrir cette URL puis proposer de relancer l'action au retour." L'antécédent de "cette URL" reste ambigu à la lecture isolée de la phrase.
**Statut :** classé "prochaine révision" en CP-A1, CP-A2 et CP-A3 — toujours ouvert. Aucun risque utilisateur immédiat (la phrase précédente "Sur 423 avec la propriété `confirmer`" fournit le contexte).
**Reformulation recommandée :** "le client PWA doit ouvrir l'URL de confirmation renvoyée dans la propriété `confirmer`, puis proposer de relancer l'action au retour."

---

## 3. Points validés

**MESSAGE_ECRITURE ✅** (`GardeCloture.php:40`) : "Écriture réservée au manager : aucun responsable de cette tâche n'est un agent IA." Forme parallèle à MESSAGE_MODIFICATION, accord grammatical correct (féminin "Écriture réservée"), apostrophe U+2019 dans "n'est" conforme à la convention de la base de code.

**MESSAGE_DERNIER_AGENT ✅** (`GardeCloture.php:42`) : "Un agent IA ne peut pas retirer le dernier agent IA responsable." Formulation précise, non technique, sans ambiguïté pour un manager. Cohérente avec CADRAGE §11 point 9 et CP-A4_RAPPORT.md.

**sgt:agent-token --revoke refusé ✅** (`SgtAgentToken.php:157-158`) : "Token #N (nom) refusé : il n'appartient ni à un agent IA ni à la famille mcp-sgt. Vérifiez l'ID avec --list." — clair, actionnable, cohérent avec CADRAGE §11-0 et §11-4. Apostrophe U+2019 dans "l'ID" syntaxiquement correct (chaîne délimitée par guillemet simple droit U+0027).

**sgt:agent-token --revoke succès ✅** (`SgtAgentToken.php:163`) : "✅ Token #N (nom) de <nom complet> révoqué." — libellé bref, non trompeur.

**sgt:agent-token --list ✅** (`SgtAgentToken.php:121`) : section "Jetons mcp-sgt des comptes humains" présente, libellé identique à la description du CADRAGE §11-0 et §11-4. Ligne de jeton (ID, nom, dernière utilisation, échéance, scopes) conforme à la description de §11-0.

**sgt:jetons-agents ✅** (`JetonsAgents.php:13`) : signature `sgt:jetons-agents {--dry-run} {--creer}` — commande présente dans le code, cohérente avec CADRAGE §11 étape 1. Aucune incohérence de nom.

**429.blade.php ✅** : corps "Trop de tentatives. Patientez avant de réessayer." (inchangé), délai avec espaces insécables HTML (`&nbsp;:` et `&nbsp;s.`), bouton "Retour" (48 px, contraste blanc sur #8B0000). Gabarit `errors.invite` pour les visiteurs non connectés.

**errors/invite.blade.php ✅** : titre `@yield('title') — SGT KayTechnologie` (tiret cadratin correct), police IBM Plex Sans cohérente avec la page de connexion, fond sombre `#060D1A`, bordure supérieure de carte `#8B0000` (rouge KayTech), couleur `h1` `#003366` (bleu charte). Aucun texte statique à risque.

**CADRAGE §11 ✅** :
- Étape 0 : séquence `--list` → validation manager → `--revoke=ID` → `--list` de contrôle — libellé lisible pour un manager non développeur, cohérent avec `SgtAgentToken.php`.
- Étape 4 (modifiée) : "inventorier (`sgt:agent-token --list`, section « Jetons mcp-sgt des comptes humains ») et révoquer par ID (`--revoke=ID`)… Exclure la colonne token de l'inventaire." — instruction de sécurité correcte, libellé cohérent avec le code.
- Point 9 : décisions du 03/12/2026 — formulation précise, liste exhaustive des opérations bloquées, exception ordres du manager ("prendre", "rendre-compte") explicitement mentionnée. Cohérent avec `GardeCloture.php`.

**BandeauHorsLigne.tsx ✅** : nouveau message d'erreur "L'action reste en attente. Réessayez." (`ligne 20`) — clair, non technique, encourage une action sans promettre le succès. Consignes et boutons inchangés depuis CP-A3.

---

## 4. Priorité d'action

**Avant déploiement en production :** aucune correction éditoriale requise.

**Prochaine révision :**
- A-1 : préciser l'antécédent "cette URL" dans CADRAGE §9/R7 (ouvert depuis CP-A1, aucun risque utilisateur).

---

## 5. Mention légale

Non applicable. Contenu interne (ERP, PWA, commandes Artisan, documentation projet) sans diffusion publique.

---

## 🧠 Bilan d'apprentissage — expert-controle-editorial-conformite

**Améliorations :** Avant de signaler une incohérence de nom de commande dans une documentation, vérifier l'existence de la commande dans le code (ici `JetonsAgents.php` pour `sgt:jetons-agents`) : deux commandes distinctes coexistent dans le même §11 (`sgt:agent-token` pour list/revoke, `sgt:jetons-agents` pour création en lot), ce qui est cohérent une fois vérifié.

**Erreurs retenues :** aucune.

**Techniques apprises :** aucune nouvelle hors périmètre.

**Compétences acquises :** aucune nouvelle hors périmètre.
