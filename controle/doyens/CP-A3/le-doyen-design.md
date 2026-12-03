# le-doyen-design — CP-A3 — 03/12/2026
Verdict : Validé sous réserve ⚠️ (Solide)
Score : 82/100

Périmètre lu : ERP `git diff 928b60a 00adc45` (`auth/confirmer-mot-de-passe.blade.php`, `errors/429.blade.php`),
`public/sgt-systeme.css:224-229`, `routes/web.php:28` ; PWA `git diff b215b29 d341dfd` (`app/src/ui/BandeauHorsLigne.tsx`,
`app/src/ui/Bouton.tsx`, `app/src/ui/commun.tsx`, `app/src/api/http.ts`). Les cinq captures `controle/captures/CP-A3/*.png`
ouvertes et comparées au code. `CP-A3_RAPPORT.md` non pris pour preuve.

## 🔴 Bloquants
Aucun.

## 🟡 Importants
1. **Page 429 : toujours nue, lien hors charte** — `429-360.png` : texte noir posé à même le fond, sans carte ; lien « Retour »
   bleu natif du navigateur (#0000EE) souligné, cible ≈ 18 px de haut (< 48 px), libellé vague. Code : `errors/429.blade.php:13-17`
   (`<a … style="text-decoration:underline">Retour</a>`, aucun conteneur). Le délai (« 42 s ») est bien affiché (l.6, 14-16) :
   la moitié de la réserve est levée.
   Correction exacte : envelopper l.13-17 dans `<div style="background:var(--white);border-radius:12px;border:1px solid var(--slate-200);padding:1.75rem;max-width:500px;width:100%">` ;
   délai en gras ; lien remplacé par `<a href="{{ $retour }}" class="confirmation-annuler" style="min-height:48px;margin-top:1rem">Retour à la confirmation</a>`
   (libellé « Retour au tableau de bord » / « Retour à la connexion » selon `$retour`) et y recopier la règle `.confirmation-annuler`
   de `confirmer-mot-de-passe.blade.php:9` (ou la porter dans `sgt-systeme.css`). Fournir une nouvelle capture 360.
2. **429 côté invité non traité et non capturé** — `errors/429.blade.php:1` bascule sur `errors::minimal` (gabarit Laravel gris,
   texte du message en petites capitales `uppercase`, hors charte) pour les invités ; or la connexion est limitée à 5/min
   (`routes/web.php:28`) : c'est la page 429 la plus vue. Les `<p>` et le lien (l.13-17) s'insèrent dans le `div` de message du
   gabarit minimal. Correction : vue autonome charte (fond `#f3f1ec`, carte blanche, Syne/DM Sans, logo en badge blanc) pour
   l'invité, ou réutiliser le layout de la page de connexion ; capture `429-invite-360.png`.
3. **Bandeau PWA : `Bouton` adopté mais hiérarchie absente** — `pwa-rejeu-390.png` : deux boutons orange identiques
   « Confirmer le mot de passe » et « Rejouer l'action » ; l'œil ne sait pas lequel presser alors que l'action attendue est la
   reprise. Code : `BandeauHorsLigne.tsx:41-54` (aucun `secondaire`). Correction : quand `confirmation.ouverte`, rendre
   `Confirmer le mot de passe` avec `secondaire` et le placer **sous** le bouton de reprise ; libellé « Reprendre l'envoi » au
   lieu du jargon « Rejouer l'action » (l.50) et du texte l.38 (« relancez l'action en attente » → « reprenez l'envoi »).
4. **Bandeau PWA : textes hors système** — `BandeauHorsLigne.tsx:36-40, 55` : `<Text>` sans style (police système, couleur
   par défaut), posés sur le fond de page sous la barre bleue ; marge intérieure 8 px (l.63) contre ≈ 20 px pour le contenu de
   l'écran : le bloc ne s'aligne pas sur la page (`pwa-confirmation-390.png`, texte à x≈28, titre « Tableau de bord » à x≈20,
   boutons 28→362 contre 20→370). Trois `accessibilityRole="alert"` (l.28, 36, 55) annoncés en série. Correction : carte
   `orangePale` bordée `orange` comme `BandeauMiseAJour.tsx`, `padding: 16`, texte `fontFamily: polices.texte, fontSize: 15,
   color: couleurs.texte` ; retirer `accessibilityRole="alert"` de l.36, le garder sur l'erreur l.55 (en `couleurs` rouge du thème).
5. **APK Android** — inchangé : `Platform.OS === 'web'` (`BandeauHorsLigne.tsx:34`) ; sur natif l'utilisateur ne voit que
   « 1 en attente de synchro ». Report de la réserve CP-A2, à arbitrer avec la technique.

## 🟢 Améliorations
1. Bordure d'erreur du champ toujours écrasée par le focus marine (`confirmation-360.png`, `confirmation-1280.png` : champ bordé
   bleu marine malgré « Mot de passe incorrect. ») — ajouter `input[aria-invalid="true"]:focus{border-color:var(--kt-maroon)!important}`.
2. « (cas B) » encore présent (`confirmer-mot-de-passe.blade.php:19`) : jargon interne pour un manager ; durée en gras.
3. États non prouvés en capture : bouton désactivé (opacité 0,6, `Bouton.tsx:30`) hors ligne, message d'erreur du bandeau (l.55).
4. Forme de `.btn-save` portée dans la page (`confirmer-mot-de-passe.blade.php:8`) : à remonter dans `sgt-systeme.css:225`
   pour que tout `.btn-save` du système ait police, rayon et graisse.

## Points validés
- **Bouton `.btn-save` : réserve levée.** `confirmer-mot-de-passe.blade.php:8` (`font: inherit; font-weight:600; border-radius:7px;
  padding .55rem 1.1rem`). `confirmation-360.png` : « Confirmer » orange dégradé, ≈ 48 px de haut (y≈451-498), même police,
  même graisse et même arrondi que « Annuler », empilés en pleine largeur ; `confirmation-1280.png` : côte à côte, alignés, hiérarchie
  orange > contour nette. Blanc 600 ≈ 16 px sur #CC5500-#E0600F : texte « grand gras », lisible.
- **429 : délai `Retry-After` lu et affiché** (`errors/429.blade.php:6, 14-16` ; `429-360.png` « 42 s »), retour contextuel vers la
  confirmation, le tableau de bord ou la connexion (l.7-9), en-tête de page du système (l.21), texte français aligné sur la PWA
  (`http.ts` cas 429 : « Trop de tentatives. Patientez avant de réessayer. »).
- **Bandeau PWA sur le composant `Bouton`** (`BandeauHorsLigne.tsx:5, 42-54` ; `Bouton.tsx:47-63`) : `minHeight: 48`, centré,
  police titre 19 px blanc sur #CC5500, état désactivé (`opacity 0.6`, `accessibilityState`) et pressé — les défauts CP-A2
  (libellé sans police, non centré, aucun état désactivé) sont corrigés. Captures : boutons ≈ 48 px (y≈109-157, 165-213).
  `Bouton` extrait proprement dans `Bouton.tsx` et réexporté par `commun.tsx` (pas de doublon).
- **Message d'erreur sous le bandeau (API simulée) : plausible.** « Le SGT n'a pas pu répondre. Réessayez. » est le cas
  `default` de `app/src/api/http.ts:77` (réponse hors contrat ou statut non listé), cohérent avec un tableau de bord non simulé ;
  il appartient à la carte d'erreur de l'écran, indépendante du bandeau. **La preuve reste suffisante pour le bandeau** (rendu,
  textes, deux états ouvert/fermé), pas pour juger l'écran Tableau de bord, hors périmètre.

## 🧠 Bilan d'apprentissage
- **Améliorations** : vérifier les deux branches d'un `@extends` conditionnel (connecté / invité) d'une page d'erreur, pas seulement celle capturée.
- **Erreurs retenues** : aucune.
- **Techniques apprises** : rattacher un message d'erreur visible sur une capture « API simulée » à sa source exacte (cas `default` du traducteur d'erreurs) pour juger si la capture reste probante.
- **Compétences acquises** : aucune.
