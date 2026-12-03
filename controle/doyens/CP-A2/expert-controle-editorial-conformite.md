# expert-controle-editorial-conformite — CP-A2 — 03/12/2026

Verdict : Validé ✅
Score : 93/100

**Périmètre examiné :** ERP `246aac6..8ec829c` (429.blade.php, confirmer-mot-de-passe.blade.php, taches/show.blade.php JS, ConfirmationProvisoire.php, TacheApiController.php, ArchivesApiController.php, CADRAGE.md §9/R7 et §11) + PWA `76939e1..b215b29` (BandeauHorsLigne.tsx, DetailTache.tsx, horsLigne.ts, http.ts) + capture cp-a2-confirmation-erreur-360.png.
**Méthode :** 3 passes (Exactitude → Risque → Forme) + contrôle multi-supports ERP/PWA.

---

## 1. Tableau de cohérence multi-supports

| Information | ERP web (Blade/JS) | PWA (TSX/TS) | Cohérent ? |
|---|---|---|---|
| Action sensible — refus compte de service | "Archivage/Suppression réservé(e) au manager : aucun responsable de cette tâche n'est un agent IA." | — (messages API) | ✅ — même pattern que MESSAGE_CLOTURE validé |
| Clôture — refus manager humain | "Seul le manager peut clôturer une tâche." | — | ✅ R7 levée |
| Erreur 423 — message utilisateur | alert("La confirmation du mot de passe est indisponible. Réessayez.") | "Confirmez votre mot de passe pour poursuivre." (http.ts) ; "Confirmez votre mot de passe pour reprendre la synchronisation." (Bandeau) | ✅ — niveaux de contexte distincts, cohérents |
| Bouton confirmation | "Confirmer" (Blade) | "Confirmer le mot de passe" (Bandeau) | ✅ — libellés adaptés à leurs contextes respectifs |
| Rejeu | — | "Rejoyer l'action" (Bandeau) | ✅ — cohérent avec `rejouer()` dans horsLigne.ts |
| Erreur 429 | "Trop de tentatives. Patientez avant de réessayer." (429.blade.php) | "Trop de demandes. Réessayez dans un instant." (http.ts) | 🟡 — écart de formulation (voir I-1) |
| Tâche provisoire / cas B | "tâche provisoire (cas B)" (Blade) | — | ✅ |

---

## 2. Alertes réglementaires

Aucun vocabulaire propre à un secteur réglementé (santé, assurance CIMA, finance, formation certifiante) n'est utilisé hors contexte. Aucune promesse absolue. Aucune donnée personnelle exposée. Aucun secret visible dans les fichiers audités.

---

## 🔴 Bloquants

Aucun.

---

## 🟡 Importants

### I-1 — Écart 429 ERP vs PWA : « Patientez » vs « Réessayez dans un instant »
**Preuves :**
- ERP `resources/views/errors/429.blade.php` (nouveau fichier) : `Trop de tentatives. Patientez avant de réessayer.`
- PWA `app/src/api/http.ts` case 429 (inchangé de CP-A1) : `'Trop de demandes. Réessayez dans un instant.'`

**Problème :** La signification est identique (rate-limiting) mais la formulation diverge entre la page d'erreur web et le message PWA. L'utilisateur accédant aux deux supports lit deux tournures différentes pour le même événement.

**Reformulation proposée (sans changer la PWA — déjà validée en CP-A1) :** Aligner la page 429 sur le registre déjà validé, ou inversement ajuster la PWA à la prochaine révision :
- Option A (aligner 429.blade sur PWA) : `<p>Trop de demandes. Réessayez dans un instant.</p>` et `@section('message', 'Trop de demandes. Réessayez dans un instant.')`
- Option B : conserver les deux formulations, correction à la prochaine révision (aucun risque réglementaire).

**Priorité :** Prochaine révision (pas de risque utilisateur immédiat ; les deux formulations sont françaises, claires, non ambiguës).

---

## 🟢 Améliorations

### A-1 — CADRAGE §9/R7 : antécédent « cette URL » toujours non corrigé (F-2 de CP-A1)
**Preuve :** `docs/projets/SEC-R10-001/CADRAGE.md`, §9, entrée R7 (passage conservé dans le diff) : `"le client PWA doit ouvrir cette URL puis proposer de relancer l'action au retour"`. L'antécédent de « cette URL » n'a pas été précisé.
**Statut :** Classé « prochaine révision » en CP-A1 ; toujours ouvert. Reformulation recommandée : `"le client PWA doit ouvrir l'URL de confirmation renvoyée dans la propriété confirmer, puis proposer de relancer l'action au retour"`.

### A-2 — `BandeauHorsLigne.tsx` : libellé bouton « Rejoyer l'action » — coquille
**Preuve :** `app/src/ui/BandeauHorsLigne.tsx` (diff CP-A2) : `<Text style={styles.libelle}>Rejoyer l'action</Text>` (ligne bouton « ouverte »).
**Problème :** « Rejoyer » n'est pas un mot français. La forme correcte est « Rejouer » (cohérente avec `rejouer()` dans horsLigne.ts).
**Correction exacte :** Remplacer `Rejoyer l'action` par `Rejouer l'action`.
**Priorité :** Avant déploiement en production — coquille visible par l'utilisateur de la PWA web.

---

## 3. Points validés

**R7 levée ✅** — `TacheApiController.php:195` porte désormais `'Seul le manager peut clôturer une tâche.'` (article défini) en lieu et place de `'Seul un manager…'`.

Éléments supplémentaires validés :
- `ArchivesApiController.php` et `TacheApiController::destroy` (nouveaux messages 403) : formulation exacte, accord grammatical correct (archivage masc. → « réservé » ; suppression fém. → « réservée »), cohérente avec le pattern MESSAGE_CLOTURE validé en CP-A1.
- `resources/views/errors/429.blade.php` : entièrement en français, structure Blade correcte (sections code/message pour `errors::minimal`, content pour `layouts.app` — pas de duplication visible), icone sémantique cohérente.
- `resources/views/taches/show.blade.php` JS 423 : alert `'La confirmation du mot de passe est indisponible. Réessayez.'` — clair, actionnable, non trompeur.
- `app/src/api/http.ts` case 423 : `'Confirmez votre mot de passe pour poursuivre.'` — précis, cohérent avec la page web.
- `app/src/ui/BandeauHorsLigne.tsx` : parcours utilisateur en deux étapes (1 — confirmer ; 2 — rejouer) clairement énoncé, messages distincts selon l'état `ouverte`. Accessibilité : `accessibilityRole="alert"` présent sur les messages d'état.
- `app/src/api/horsLigne.ts` : `'L'action est toujours en attente. Réessayez.'` et `'Le lien de confirmation est indisponible.'` — formulations correctes (le second ne remonte pas directement à l'utilisateur, masqué par `agir()`).
- CADRAGE §11 étape 4 (reformulation) : lisible pour un manager non développeur, séquence claire (inventorier → accord → révoquer par ID → vérifier à nouveau), aucun secret exposé.
- Apostrophes dans les nouvelles chaînes PHP et TypeScript : convention U+2019 (RIGHT SINGLE QUOTATION MARK) respectée, cohérente avec le reste de la base de code (établie en CP-A1).
- Capture cp-a2-confirmation-erreur-360.png : message d'erreur `Mot de passe incorrect.` visible, champ encadré en rouge, boutons empilés en colonne — cohérent avec le code Blade audité.

---

## 4. Priorité d'action

**Avant déploiement en production :**
- A-2 : corriger la coquille `Rejoyer` → `Rejouer` dans `BandeauHorsLigne.tsx`.

**Prochaine révision :**
- I-1 : aligner la formulation 429 ERP/PWA (deux options proposées).
- A-1 : préciser l'antécédent « cette URL » dans CADRAGE §9/R7.

---

## 5. Mention légale

Non applicable. Contenu interne (ERP, PWA, messages d'API, documentation projet) sans diffusion publique.

---

## 🧠 Bilan d'apprentissage — expert-controle-editorial-conformite

**Améliorations :** Vérification systématique de l'accord grammatical des noms d'action dans les messages de refus (archivage masc./suppression fém.) — étape ajoutée à la grille de contrôle des messages API.

**Erreurs retenues :** Dans un diff multi-fichiers, ne pas omettre de lire les libellés dynamiques des boutons TSX (textContent) : la coquille « Rejoyer » n'était visible que dans le diff JSX, pas dans les fichiers de traduction ni dans le code logique. Règle : lire tous les blocs `<Text>` et `alert()` du diff avant de rendre le verdict.

**Techniques apprises :** Vérification de cohérence ERP ↔ PWA sur le même événement (429) en comparant la page d'erreur web et le case du switch de messages d'erreur PWA — écart visible uniquement par la comparaison croisée, jamais sur un seul support.

**Compétences acquises :** Lecture d'un diff PWA React Native (TypeScript/JSX) pour en extraire tous les textes utilisateur (libellés de boutons, messages d'alerte, messages Zustand), en appliquant les mêmes 3 passes que pour un support web classique.
