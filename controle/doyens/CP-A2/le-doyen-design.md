# le-doyen-design — CP-A2 — 03/12/2026
Verdict : Validé sous réserve ⚠️
Score : 80/100 (verdict design : Solide)

Périmètre lu : ERP `246aac6..8ec829c` (`confirmer-mot-de-passe.blade.php`, `errors/429.blade.php`, `taches/show.blade.php`),
`public/sgt-systeme.css`, `public/sgt-premium.css`, `layouts/app.blade.php` ; PWA `76939e1..b215b29`
(`app/src/ui/BandeauHorsLigne.tsx`, `app/src/screens/DetailTache.tsx`, `app/src/api/horsLigne.ts`, comparés à
`app/src/ui/commun.tsx` et `BandeauMiseAJour.tsx`). Captures : `cp-a2-confirmation-erreur-360.png` (seule nouvelle),
`confirmation-1280.png`, `confirmation-360.png`. `CP-A2_RAPPORT.md` non pris pour preuve.

## Concordance captures / code
- `cp-a2-confirmation-erreur-360.png` (11:49) concorde avec la vue de `8ec829c` : champ ≈ 48 px (y 361-409), « Confirmer »
  orange ≈ 48 px (y 451-498), « Annuler » ≈ 48 px (y 511-558) empilés en pleine largeur, message « Mot de passe incorrect. »
  ≈ 14 px sous le champ (`confirmer-mot-de-passe.blade.php:7, 9, 30, 31, 35`). Mesure à l'œil sur l'image 360 px (PIL absent).
- `confirmation-1280.png` et `confirmation-360.png` (10:41) sont **périmées** : elles montrent l'ancien bouton bleu marine
  sans hauteur minimale. Aucune capture 1280 de l'état actuel, aucune capture de la page 429, aucune capture PWA.

## 🔴 Bloquants
Aucun.

## 🟡 Importants
1. Bouton « Confirmer » à moitié habillé — `.btn-save` ne définit que fond, couleur, bordure et ombre
   (`public/sgt-systeme.css:225-229`) ; sa forme complète n'existe que dans `profil/index.blade.php:103`. Sur cette page, le
   bouton garde la police et le libellé natifs du navigateur (≈ 13 px, non gras), angles droits, alors que « Annuler » a
   rayon 7 px, graisse 600 et 16 px (`confirmer-mot-de-passe.blade.php:8`). Visible : `cp-a2-confirmation-erreur-360.png`
   (libellé « Confirmer » plus petit que « Annuler », coins carrés). Blanc ≈ 13 px normal sur #CC5500 ≈ 4,3:1 < 4,5:1.
   Correction : dans le `<style>` de la page, `.confirmation-actions .btn-save { border-radius:7px; padding:.55rem 1.1rem;
   font:600 1rem 'DM Sans',sans-serif; cursor:pointer; }` (ou, mieux, porter ces propriétés sur `.btn-save` dans
   `sgt-systeme.css:225` pour tout le système).
2. Page 429 nue — `errors/429.blade.php:6-8` : un en-tête puis un `<p>` sans carte, sans délai, sans chemin de retour.
   La règle est connue (6/min, `routes/web.php:56`) : le manager doit savoir combien attendre et où revenir.
   Correction : envelopper dans la même carte que la confirmation (fond blanc, bord `--slate-200`, rayon 12 px, max 500 px),
   texte « Vous avez fait trop d'essais. Réessayez dans 1 minute. », puis un lien-bouton 48 px « Retour à la tâche »
   (`url()->previous()`, classe `.confirmation-annuler`). Fournir la capture 360 de cet état.
3. Bandeau PWA de rejeu hors système (`BandeauHorsLigne.tsx:41-61, 66-75`) :
   - boutons recréés à la main au lieu du composant `Bouton` (`commun.tsx:135`) : libellé sans police ni taille
     (`styles.libelle` = couleur seule, l.75), non centré (pas d'`alignItems:'center'`, l.68-74), aucun état désactivé
     visible alors que `disabled={occupe || !connecte}` (l.45, 55) : l'utilisateur tape sans retour ;
   - quand `confirmation.ouverte` et `url` coexistent, deux boutons bleus identiques (« Confirmer le mot de passe »,
     « Rejouer l'action ») : aucune hiérarchie, alors que l'action attendue est la reprise ;
   - texte d'explication et erreur sans style (l.37-41, 59) : police et couleur par défaut, hors bandeau bleu, deux
     `accessibilityRole="alert"` de plus (annonces en double avec l.29).
   Correction : reprendre le motif de `BandeauMiseAJour.tsx:52-75` (carte `orangePale` bordée `orange`, titre `polices.titre`,
   texte `polices.texte` 14-16 px `couleurs.texte`) ; utiliser `<Bouton titre="Reprendre l'envoi" … />` en principal quand
   `ouverte`, `<Bouton secondaire titre="Confirmer le mot de passe" … />` sinon ou en second ; libellé « Reprendre l'envoi »
   au lieu du jargon « Rejouer l'action » ; un seul `alert` (le message d'erreur).
4. Application Android : `Platform.OS === 'web'` (`BandeauHorsLigne.tsx:36`) — sur l'APK, une file bloquée par la
   confirmation n'affiche que « 1 en attente de synchro » sans dire quoi faire. Correction : sur natif, une ligne
   « Action sensible : confirmez-la depuis le SGT web. » (ou lien `Linking.openURL`) — à arbitrer avec la technique.

## 🟢 Améliorations
1. Erreur sur le champ : la bordure `--kt-maroon` (`confirmer-mot-de-passe.blade.php:30`) est écrasée par le focus marine
   `!important` (`sgt-premium.css:158-164`) ; le champ ayant `autofocus`, l'erreur n'est portée que par le texte. Ajouter
   `input[aria-invalid="true"]:focus { border-color: var(--kt-maroon) !important; }` dans la page.
2. Retirer « (cas B) » (jargon interne, `confirmer-mot-de-passe.blade.php:18`), mettre la durée en gras ; libeller « Annuler »
   en « Retour à la tâche ».
3. `show.blade.php:656` : l'`alert()` natif « confirmation indisponible » est hors charte (déjà le cas pour 403/419) — à
   remplacer un jour par le toast du système.
4. Fournir à chaque CP les captures de tous les états livrés (ici : 1280 actuel, 429, bandeau PWA 360).

## Points validés
- R6 : **levée** sur ses cinq critères — 48 px champ et boutons (`confirmer-mot-de-passe.blade.php:7, 30` ; capture
  erreur 360), `.btn-save` orange D5 (l.35 ; `sgt-systeme.css:225`), empilement < 640 px (l.9 ; capture), 429 dans le
  layout et en français (`errors/429.blade.php:1-8` ; test `ConfirmationProvisoireTest.php:99` `assertSee('Trop de tentatives')`),
  erreur 14 px reliée au champ (`aria-invalid` + `aria-describedby="erreur-password"` + `role="alert"`, l.29-31).
  Les importants 1 et 2 portent sur la finition de ces corrections, pas sur leur absence.
- Champ en 16 px (pas de zoom iOS/Android), `autocomplete="current-password"` (l.28-30).
- 423 côté web : redirection vers la confirmation limitée à la même origine (`show.blade.php:648-656`), message français.
- Bandeau PWA : boutons ≥ 48 px (`BandeauHorsLigne.tsx:67`), couleurs prises dans `theme.ts` (`couleurs.bleu`),
  textes en français, état d'erreur prévu (l.59).
- Limite : bandeau PWA jugé sur le code seul, sans capture ; le jugement de lisibilité réelle (soleil, 360 px) reste à confirmer.

## 🧠 Bilan d'apprentissage
- **Améliorations** : contrôle de la classe imposée (`.btn-save`) jusqu'à sa définition complète, pas seulement sa couleur.
- **Erreurs retenues** : aucune commise ; risque évité : valider « .btn-save appliqué » sans vérifier que la classe système
  ne porte que la couleur (forme définie dans une seule vue).
- **Techniques apprises** : un focus `!important` global écrase la bordure d'erreur d'un champ `autofocus` ; vérifier
  l'état erreur sur la capture, pas dans le code seul.
- **Compétences acquises** : audit d'un bandeau React Native par comparaison au composant `Bouton` et au bandeau voisin
  (`BandeauMiseAJour`) pour établir l'écart au système sans capture.
