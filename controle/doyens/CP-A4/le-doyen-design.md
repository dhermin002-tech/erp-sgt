# le-doyen-design — CP-A4 — 03/12/2026
Verdict : Validé sous réserve ⚠️ (Solide)
Score : 88/100

Périmètre lu : ERP `git diff b6f5f05 4843c8d -- resources` (`errors/429.blade.php`, `errors/invite.blade.php`), `layouts/app.blade.php:18`
(`@stack('styles')`), `auth/login.blade.php:24-38` (fond de référence) ; PWA `git diff d341dfd 1942335 -- app/src`
(`ui/BandeauHorsLigne.tsx`), `ui/Bouton.tsx`, `ui/theme.ts`. Captures `controle/captures/CP-A4/429-invite-360.png` et
`429-invite-1280.png` ouvertes. `CP-A4_RAPPORT.md` lu comme donnée, non pris pour preuve.

## 🔴 Bloquants
Aucun.

## 🟡 Importants
1. **Bandeau PWA : le bouton secondaire passe avant le principal.** La hiérarchie de couleur est bonne
   (`BandeauHorsLigne.tsx:44` `secondaire={confirmation.ouverte}` → fond `pale` #EEF2F7, texte bleu 15 px, `Bouton.tsx:59,37` ;
   « Rejouer » reste orange #CC5500, Archivo 19 px, `Bouton.tsx:58,62`), mais l'ordre du code rend « Confirmer le mot de passe »
   (l.41-48) **au-dessus** de « Rejouer l'action » (l.49-55). Sur mobile, l'œil lit de haut en bas : la première cible reste
   l'action secondaire. Correction exacte : quand `confirmation.ouverte`, rendre le bloc l.49-55 avant l.41-48 (ou deux rendus
   conditionnels). Le libellé « Rejouer l'action » (l.51) et la consigne « relancez l'action en attente » (l.38) restent du jargon :
   « Reprendre l'envoi » / « reprenez l'envoi » (demandé au CP-A3, importante 3, non repris).
2. **Capture PWA indispensable avant la mise en production.** Le jugement ci-dessus est fait sur le code seul ; l'état
   « confirmation ouverte » combine deux boutons de tailles de texte différentes (15 et 19 px), une carte blanche bordée
   (`l.68`) sous une barre bleue `couleurs.bleu` #173A7A, et l'erreur sur fond rose (`l.70-78`). Exiger
   `pwa-confirmation-ouverte-390.png` (et une avec l'erreur affichée) en émulation 390 px réelle, avant le déploiement couplé.

## 🟢 Améliorations
1. Page 429 invité : titre et première phrase redondants (« Trop de tentatives » ×2, capture 360 y≈285 et y≈322) →
   première phrase : « Patientez avant de réessayer. » (`429.blade.php:29`).
2. Titre rendu en police de repli (forme Arial sur les deux captures) : Archivo ne s'est pas chargée en capture headless
   (`invite.blade.php:10`, repli `sans-serif` l.20). Ajouter un repli `'Archivo', system-ui, sans-serif` et vérifier en ligne.
3. Aucun repère de marque sur la page invité (la connexion a son `logo-badge`, `login.blade.php:119-127,363`) : emblème en badge
   blanc au-dessus de la carte, facultatif.
4. Libellé « Retour » toujours générique (l.33) : « Retour à la connexion » / « Retour au tableau de bord » selon `$retour`.
5. Branche connectée (`layouts.app`) non capturée : le code est sain (`.erreur-429` carte bordée, styles poussés dans
   `@stack('styles')` présent `app.blade.php:18`) ; une capture 360 la prouverait.
6. Délai en rouge #8B0000 gras (l.16) : lu comme une erreur ; un bleu #003366 gras serait plus neutre (information, pas faute).

## Points validés
- **R7 / importantes CP-A3 1 et 2 levées.** `429.blade.php:1` n'utilise plus `errors::minimal` mais `errors.invite` ; gabarit
  autonome (`invite.blade.php`) au fond de la page de connexion (#060D1A + halo bleu, identique à `login.blade.php:24,36`),
  carte blanche rayon 12, filet haut #8B0000 4 px, titre #003366, corps IBM Plex Sans. Captures : carte centrée, marges 16 px
  à 360 px (x≈16→344), 440 px à 1 280 px ; contraste fort au soleil (noir-blanc).
- **Bouton « Retour » 48 px** : `min-height:48px`, `min-width:120px`, blanc 600 sur #8B0000 (≈ 10:1), rayon 7 comme `.btn-save`,
  focus visible orange 3 px (l.17-23). Capture 360 : y≈423→470 (≈ 48 px), x≈44→164 ; 1 280 : 448→568 × 433→481.
- **Délai** : espace insécable avant « : » et « s » (l.31), affiché « 42 s. » sans coupure orpheline sur la capture 360.
- **Carte non doublée côté invité** : `.erreur-carte .erreur-429 { border:0; padding:0 }` (l.14) — une seule carte visible.
- **Bandeau PWA** : consigne stylée (`l.69`, IBM Plex 15 px, `couleurs.texte` #0F172A, centrée) ; erreur stylée rouge
  #8C1622 sur #FBE6E7 (`l.70-78`, contraste AA) ; **une seule alerte** (`accessibilityRole="alert"` seulement l.57), barre
  d'état en `accessibilityLiveRegion="polite"` (l.28) ; actions sur carte blanche bordée, padding 12 (l.68) au lieu du texte nu.
- **Importante 5 CP-A3 (bandeau absent de l'APK, `Platform.OS === 'web'`, l.34)** : antérieure à SEC-R10, non touchée par ce
  lot ; **peut rester en suivi** (tâche à part, arbitrage technique), elle ne conditionne pas ce CP.

## 🧠 Bilan d'apprentissage
- **Améliorations** : contrôler l'ordre de rendu des boutons dans le code, pas seulement la propriété `secondaire` : une hiérarchie de couleur juste peut être contredite par l'ordre de lecture.
- **Erreurs retenues** : aucune.
- **Techniques apprises** : sur une capture headless, reconnaître une police de titre tombée en repli (forme Arial) et la distinguer d'un défaut du code.
- **Compétences acquises** : aucune.
(Inscription via apprendre.mjs non faite : interdite par la saisine ; à reporter par la session principale.)
