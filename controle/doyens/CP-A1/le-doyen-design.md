# le-doyen-design — CP-A1 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 72/100 (verdict design : Solide)

Périmètre examiné : `9738ba0..30e4b64` (vue ajoutée en 68c8312), `resources/views/auth/confirmer-mot-de-passe.blade.php`,
`layouts/app.blade.php`, `components/page-header.blade.php`, `public/sgt-systeme.css`, `public/charte-graphique.css`,
`ConfirmationMotDePasseController.php`, `ConfirmationProvisoire.php`, `routes/web.php:54-57`, captures
`confirmation-1280.png` et `confirmation-360.png`. Compte rendu `CP-A1_RAPPORT.md` non pris pour preuve.

## Concordance captures / vue
Les deux captures reproduisent mot pour mot le texte de la vue (`confirmer-mot-de-passe.blade.php:9-11`, « 10 minutes » =
`ConfirmationProvisoire.php:28` DELAI_SECONDES 600 / 60), le libellé « Mot de passe * » (l.18) et les boutons (l.25-26).
Horodatage : captures 10:41, commit de la vue 10:42:59 — pas de rendu périmé détecté.
Réserve : les icônes Bootstrap Icons (CDN, `layouts/app.blade.php:17`) ne sont pas rendues dans les captures
(icône `bi-shield-lock` du titre, `confirmer-mot-de-passe.blade.php:5`, et icônes du menu absentes) : captures prises
sans accès au CDN. Le rendu réel en ligne diffère donc légèrement.

## 🔴 Bloquants
Aucun.

## 🟡 Importants
1. Cibles tactiles sous 48 px — mesuré sur captures : bouton « Confirmer » ≈ 38-39 px de haut
   (`confirmation-1280.png` y 379-417 ; `confirmation-360.png` y 418-457), « Annuler » idem, champ mot de passe ≈ 36-37 px
   (`confirmation-360.png` y 362-398). Cause : `padding:.55rem` sans hauteur minimale
   (`confirmer-mot-de-passe.blade.php:20, 25, 26`). Correction : ajouter `min-height:48px` au champ et aux deux boutons
   (`display:inline-flex;align-items:center;justify-content:center` sur le lien Annuler), et sous 640 px passer les deux
   boutons en pleine largeur empilés (Confirmer au-dessus).
2. Couleur d'action principale hors règle D5 — le bouton « Confirmer » est en `var(--kt-navy)` (#173A7A) en style en ligne
   (`confirmer-mot-de-passe.blade.php:25`), alors que le système impose une seule couleur d'action, le dégradé orange
   `--sgt-action` (`public/sgt-systeme.css:22, 225-229, 246-249` — même `.btn-save` du profil est forcé en orange).
   Correction : `<button type="submit" class="btn-save">Confirmer</button>` (ou `.btn-kt-primary`) et retirer le style en
   ligne. Nota : blanc sur #CC5500 ≈ 4,3:1 ; garder le texte en gras ≥ 15 px ou foncer le bas du dégradé (point système,
   hors CP-A1).
3. État « limite atteinte » non conçu — la route POST est limitée (`routes/web.php:56`, 6/min et 20/h) mais aucun dossier
   `resources/views/errors/` n'existe : au 7e essai, le manager voit la page 429 par défaut de Laravel, en anglais
   (« Too Many Requests »), hors layout, sans indication du délai ni chemin de retour. Correction : créer
   `resources/views/errors/429.blade.php` (layout app, titre « Trop de tentatives », texte « Réessayez dans
   1 minute » ou lire l'en-tête Retry-After, lien « Retour à la tâche »), ou intercepter le 429 de cette route pour
   revenir sur le formulaire avec une erreur `password` en français.
4. État d'erreur sans capture ni accessibilité — aucune capture « Mot de passe incorrect » fournie (seul l'état vide l'est).
   Le message (`confirmer-mot-de-passe.blade.php:21`) est en .78rem (≈ 12,5 px, petit en plein soleil) et n'est relié
   au champ ni par `aria-invalid` ni par `aria-describedby`. Correction : `aria-invalid="true"
   aria-describedby="password-erreur"` sur l'input quand erreur, `id="password-erreur" role="alert"` sur le message,
   taille ≥ .85rem ; fournir la capture 360 de l'état erreur.

## 🟢 Améliorations
1. Message : « (cas B) » est un jargon de procédure interne ; préférer « tâche provisoire (non encore validée) » et
   placer en tête la raison en une phrase courte : « Action sensible : confirmez votre identité. »
   (`confirmer-mot-de-passe.blade.php:9`). Mettre « 10 minutes » en gras.
2. Ajouter un sous-titre au `x-page-header` (prop `sousTitre`, `components/page-header.blade.php:13-15`) avec le titre de
   la tâche concernée : le manager sait sur quoi il s'engage.
3. Annuler pointe sur `session('url.intended')` (= fiche de la tâche, `ConfirmationProvisoire.php:59`) : correct ; libeller
   « Retour à la tâche » serait plus explicite.
4. Styles en ligne : regrouper dans des classes du système (`sgt-systeme.css`) pour éviter une dérive future.
5. Bouton : prévoir un état « envoi en cours » (désactivé + libellé) comme sur la connexion (`login.blade.php:308-318`)
   pour éviter le double envoi sur 3G.

## Points validés
- Hiérarchie claire : en-tête de page unique du système (DESIGN-3011), raison, champ, action ; compréhensible en 5 s
  (`confirmation-1280.png`, `confirmation-360.png`).
- Contraste texte : slate-700 #334155 sur blanc ≈ 10,4:1 ; Annuler slate-600 #4B5A6E ≈ 7:1 ; erreur #8C1622 ≈ 8,5:1 ;
  blanc sur #173A7A ≈ 10:1 (`public/charte-graphique.css:34-46`).
- Lisibilité 360 px : carte pleine largeur, aucun débordement, texte d'explication ≈ 14,4 px, champ en 16 px (pas de
  zoom iOS, l.20), `autocomplete="current-password"` et `autofocus` (l.19).
- Cohérence : la page suit le layout et les jetons de l'application (sidebar, en-tête de page, cartes 12 px, slate-200),
  ce qui est le bon choix pour une étape intermédiaire d'une session déjà ouverte ; la connexion
  (`login.blade.php`, page autonome Archivo/IBM Plex) n'a pas à être recopiée. Bordure rouge du champ en erreur
  cohérente avec `.is-invalid` de la connexion (`login.blade.php:271`).
- Message de retour après succès en français, explicite (`ConfirmationMotDePasseController.php:35`).
- Message d'erreur générique « Mot de passe incorrect. » en français (`ConfirmationMotDePasseController.php:29`).
