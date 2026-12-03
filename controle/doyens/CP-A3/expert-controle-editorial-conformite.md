# expert-controle-editorial-conformite — CP-A3 — 03/12/2026

Verdict : Validé ✅
Score : 97/100

**Périmètre examiné :** ERP `928b60a..00adc45` (GardeCloture.php, TacheApiController.php, SousTacheApiController.php, SynchronisationMobileController.php, ConfirmationProvisoire.php, 429.blade.php, CADRAGE.md §11) + PWA `b215b29..d341dfd` (horsLigne.ts, http.ts, BandeauHorsLigne.tsx) + 5 captures CP-A3.
**Méthode :** 3 passes (Exactitude → Risque → Forme) + contrôle multi-supports ERP/PWA + vérification des corrections demandées en CP-A2.

---

## 1. Tableau de cohérence multi-supports

| Information | ERP web (Blade/PHP) | PWA (TSX/TS) | Cohérent ? |
|---|---|---|---|
| Erreur 429 | "Trop de tentatives. Patientez avant de réessayer." (`429.blade.php`, bloc `@section('message')`) | "Trop de tentatives. Patientez avant de réessayer." (`http.ts:74`) | ✅ — réserve I-1 de CP-A2 levée |
| Bouton rejouer | — | "Rejouer l'action" (`BandeauHorsLigne.tsx`, prop `titre=`) | ✅ — coquille A-2 de CP-A2 corrigée |
| Modification tâche — refus compte de service | "Modification réservée au manager : aucun responsable de cette tâche n'est un agent IA." (`GardeCloture.php`, MESSAGE_MODIFICATION) | — | ✅ — message API, non affiché côté PWA directement |
| Retrait dernier agent IA | "Un compte de service ne peut pas retirer le dernier agent IA responsable." (`TacheApiController.php:233`) | — | ✅ — libellé distinct et cohérent avec le pattern B3 |
| Délai 429 | "Délai avant une nouvelle tentative : {{ $delai }} s." (`429.blade.php`) | — (non requis côté PWA) | ✅ — ajout conforme aux réserves mineures de CP-A2 |
| Lien retour 429 | "Retour" (`429.blade.php`, balise `<a>`) | — | ✅ — ajout conforme aux réserves mineures de CP-A2 |
| CADRAGE §11 étape 0 | "Avant le déploiement… `--list`… `--revoke=ID`… vérifier à nouveau avec `--list`." (nouveau §11-0) | — | ✅ — étape R4 ajoutée, séquence claire |

---

## 2. Alertes réglementaires

Aucun vocabulaire propre à un secteur réglementé (santé, assurance CIMA, finance, formation certifiante) n'est utilisé hors contexte. Aucune promesse absolue. Aucune donnée personnelle exposée dans les nouveaux textes. Aucun secret visible dans les fichiers audités.

---

## 🔴 Bloquants

Aucun.

---

## 🟡 Importants

Aucun.

---

## 🟢 Améliorations

### A-1 — CADRAGE §9/R7 : antécédent « cette URL » toujours non corrigé (ouvert depuis CP-A1)

**Preuve :** `docs/projets/SEC-R10-001/CADRAGE.md`, §9, entrée R7 : non touché dans le diff `928b60a..00adc45`.
**Statut :** Classé "prochaine révision" en CP-A1 et CP-A2 — toujours ouvert. Pas de risque utilisateur immédiat.
**Reformulation recommandée :** `"le client PWA doit ouvrir l'URL de confirmation renvoyée dans la propriété confirmer, puis proposer de relancer l'action au retour"`.

---

## 3. Points validés

**Réserve I-1 levée ✅** — `app/src/api/http.ts:74` porte désormais `'Trop de tentatives. Patientez avant de réessayer.'`, identique à `resources/views/errors/429.blade.php`. L'écart de formulation signalé en CP-A2 est résolu.

**Coquille A-2 corrigée ✅** — `app/src/ui/BandeauHorsLigne.tsx` porte `titre="Rejouer l'action"` (prop `Bouton`) en lieu et place de `Rejoyer l'action`. Visible dans la capture `pwa-rejeu-390.png` : le bouton affiche bien "Rejouer l'action".

**Nouveaux messages B3 ✅** :
- `GardeCloture::MESSAGE_MODIFICATION` : "Modification réservée au manager : aucun responsable de cette tâche n'est un agent IA." — accord grammatical correct ("réservée" féminin, accord avec "Modification"), apostrophe U+2019 dans "n'est" conforme à la convention de la base de code, message clair et actionnable.
- `TacheApiController.php:233` : "Un compte de service ne peut pas retirer le dernier agent IA responsable." — formulation précise, non technique, sans ambiguïté pour un utilisateur.

**Page 429 enrichie ✅** :
- Corps : "Trop de tentatives. Patientez avant de réessayer." — inchangé, conforme.
- Délai : "Délai avant une nouvelle tentative : {{ $delai }} s." — abréviation "s." correcte, affiché conditionnellement (vérifiée capture `429-360.png` : "Délai avant une nouvelle tentative : 42 s.").
- Lien : "Retour" — libellé bref, non trompeur, cible conditionnelle (confirmation → dashboard → login) conforme au contexte.

**CADRAGE §11 étape 0 ✅** : séquence `--list` → validation manager → `--revoke=ID` → `--list` de contrôle — lisible pour un manager non développeur, aucun secret exposé, cohérente avec les étapes suivantes du §11. L'étape 4 réécrite conserve la même lisibilité.

**Captures CP-A3 ✅** :
- `confirmation-360.png` et `confirmation-1280.png` : "Confirmer votre mot de passe" (titre page), corps de confirmation visible ("Cette action porte sur une tâche provisoire (cas B) : clôture, archivage, suppression ou levée du marquage. Par sécurité, saisissez de nouveau votre mot de passe. La confirmation reste valable 10 minutes."), message d'erreur "Mot de passe incorrect." encadré rouge, boutons "Confirmer" / "Annuler" — conformes au code Blade audité.
- `pwa-confirmation-390.png` : bandeau "1 en attente de synchro", message "Confirmez votre mot de passe pour reprendre la synchronisation.", bouton "Confirmer le mot de passe" — conformes à `BandeauHorsLigne.tsx`. Le message "Le SGT n'a pas pu répondre. Réessayez." sous le bandeau provient de l'API tableau de bord non simulée (signalé dans le rapport de recette — hors périmètre éditorial de ce contrôle, message existant validé en CP-A1).
- `pwa-rejeu-390.png` : bandeau "1 en attente de synchro", message "Après avoir confirmé votre mot de passe, relancez l'action en attente.", boutons "Confirmer le mot de passe" et "Rejouer l'action" — conformes. La coquille "Rejoyer" est absente.

---

## 4. Priorité d'action

**Avant déploiement en production :** aucune correction éditoriale requise.

**Prochaine révision :**
- A-1 : préciser l'antécédent "cette URL" dans CADRAGE §9/R7 (ouvert depuis CP-A1, aucun risque utilisateur).

---

## 5. Mention légale

Non applicable. Contenu interne (ERP, PWA, messages d'API, documentation projet) sans diffusion publique.

---

## 🧠 Bilan d'apprentissage — expert-controle-editorial-conformite

**Améliorations :** Vérification systématique sur captures : lire chaque texte visible dans la capture et le croiser avec le fichier source correspondant (libellé bouton dans la capture → prop `titre=` dans le JSX). Évite de valider un texte sur le seul code sans vérifier le rendu réel.

**Erreurs retenues :** aucune.

**Techniques apprises :** Vérification de correction cycle N+1 : comparer le diff N (ici `928b60a..00adc45`) point par point avec la liste des réserves du verdict N-1 (CP-A2), en cochant explicitement chaque item. Garantit qu'aucun item ouvert n'est déclaré clos sans preuve dans le diff.

**Compétences acquises :** aucune nouvelle hors périmètre.
