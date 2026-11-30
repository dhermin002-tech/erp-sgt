# Recontrôle design : SGT KayTech (DESIGN-3011, après lots 1, 2 et 3)

**Contrôleur** : Le-Doyen-Design
**Date** : 30/11/2026
**Référence** : `controle/doyens/RAPPORT-PROJETS-001/DESIGN_FIN_SPRINT.md` (6,8/10, Fragile)
**Périmètre** : 18 pages, PC 1440 px et mobile 390 px (largeur réelle), code non commité + copie des données de production
**Sources** : `scratchpad/apercu/png/*.png` (36 captures), `scratchpad/apercu/html/`, `git diff` du dépôt (40 fichiers modifiés, nouveaux fichiers `public/sgt-systeme.css`, `components/page-header`, `components/etat-vide`, `vendor/pagination/sgt`, `app/Support/Markdown.php`)

---

## 0. Conditions de capture (non comptées comme défauts)

- **Graphiques Chart.js vides** sur le tableau de bord (rappel de la consigne).
- **Hauteur de fenêtre artificielle** : `captures.py` rend le PC dans une fenêtre de 1440 × 2400 px et le mobile dans un cadre de 390 × 3600 px. Toute règle en `100vh` vaut donc 2400 ou 3600 px. C'est ce qui étire la page de connexion (carte centrée au milieu de 2400 px sur PC, panneau identité de 1 250 px et grand vide sous le formulaire sur mobile). Sur un vrai téléphone de 844 px de haut, ce défaut n'apparaît pas. Je recommande quand même une petite précaution (voir 🟢 G9).
- Les pages plus longues que 2400 / 3600 px sont coupées en bas de l'image ; je n'ai jugé que ce qui est visible.

**Correction d'un de mes propres constats du 30/11** : j'avais écrit que la charte typographique Syne + DM Sans était respectée. C'est faux. L'application utilise **Archivo** pour les titres et **IBM Plex Sans** pour le texte, et la page de connexion utilise **Space Grotesk + DM Sans** (vérifié dans `layouts/app.blade.php`, `auth/login.blade.php` et `--font-display` / `--font-ui`). Je le signale en 🟡 G5 ; ce n'était pas dans le plan, ce n'est donc pas reproché aux lots réalisés.

---

## 1. Notes par page : avant → après

| # | Page | Avant | Après | Ce qui a progressé | Ce qui retient la note |
|---|---|---|---|---|---|
| 00 | Connexion | 8,5 | **9,0** | Logo officiel net sur badge blanc, textes secondaires lisibles | 4e famille de police (Space Grotesk) propre à cette page |
| 01 | Tableau de bord | 7,5 | **8,3** | Date en français, « En retard » mis en avant, indicateurs en 2 colonnes sur mobile | Le taux de complétion s'affiche « 46 » **sans %** ; trou dans la grille PC (7 indicateurs dans 4 colonnes) ; pastille « Auto » violette ; tiret « — » vide sous chaque tâche critique ; listes déroulantes de largeurs inégales sur mobile |
| 02 | Tâches | 6,0 | **8,4** | Pagination stylée, compteurs exacts (« 158 non terminées · 15 affichées sur cette page »), en-tête unique | Listes déroulantes de filtres de largeurs inégales sur mobile ; bouton Supprimer au même poids visuel que Voir/Éditer |
| 03 | Fiche tâche | 7,5 | **8,3** | Statut remonté sous le titre sur mobile, étapes terminées lisibles, « il y a 7 heures » | **Titre tronqué à 2 lignes sur sa propre fiche** (mobile : « …Rubrique Rapport par projet :… ») ; pastilles de dates coupées à droite sans signe de défilement (« Échéance : 01/1… ») |
| 04 | Historique | 7,0 | **8,2** | Référentiel de projets propre, plus de doublons, plus de chevauchement mobile | **Icône dossier invisible** (icône sombre sur carré bleu nuit) ; liseré gauche de couleur aléatoire (violet sur CCPE, vert sur CUMCCO) ; 3 indicateurs du bandeau qui n'occupent que 60 % de la largeur ; onglet « Par Actions » coupé sur mobile |
| 05 | Rapport général | 6,5 | **7,0** | Cartes sous 640 px, barres de progression d'une seule couleur, cartes collaborateurs/agents nettes | 🔴 **Les étiquettes des cartes mobiles sont décalées d'une colonne** : « SITE » affiche le responsable, « ÉCHÉANCE » affiche le site, « STATUT » affiche l'échéance |
| 06 | Rapport par projet | 8,0 | **9,0** | Synthèse filtrable (24 / 2 / 5), explication de l'avancement pondéré, tri par gravité | Paragraphe d'explication un peu long ; barre orange pour un projet « Dans les temps » à 66 % (Pharmacie) |
| 07 | Fiche projet ERP Sup'ISTEM | 6,0 | **8,8** | Markdown rendu (titres, puces), rapport replié avec « Lire la suite », pourcentage sous le titre sur mobile | « 85 % » dans l'indicateur et « 84 % » dans le rapport du même jour, sans explication |
| 08 | Fiche projet SGT | 6,5 | **8,8** | Idem, revues et points d'attention lisibles | Revue signée « le-doyen-design » (code technique) au lieu du nom |
| 09 | Ordres IA | 5,0 | **8,8** | Entièrement dans le système : en-tête, filtres, état vide avec icône, phrase et action | Pastille « 0 » orange dans le menu (un zéro n'a pas à attirer l'œil) ; icône « + » sur « Ouvrir les tâches » (ce bouton n'ajoute rien) |
| 10 | Tâches IA | 6,5 | **8,0** | Violet supprimé de l'en-tête, titres sur 2 lignes, code agent masqué sur mobile | **Pastilles de statut avec une autre palette que le reste du SGT** (« En cours » jaune ici, bleu partout ailleurs ; « Nouveau » bleu ici, gris ailleurs) ; bouton Filtrer bleu nuit (orange ailleurs) ; méta-lignes qui commencent par « — · » |
| 11 | Rapports IA | 5,5 | **8,4** | Cartes mobiles, pagination, nom de l'agent, colonne Statut inutile retirée | Projet affiché en code brut (« PORTAILSUPISTEM », « SANSPROJET », « MONESPACE » et « MonEspaceSup ») ; pastille « Rapport d'évolution » sur 2 lignes ; Filtrer bleu nuit |
| 12 | Sessions IA | n.n. | **7,0** | Cartes mobiles, en-tête unique | 🔴 **Durée « 2.4166666666667 min »** (nombre brut) et « 16.7 h » (point décimal) ; avatar « A » pour Hermin DINGOKA ; 1re ligne de carte mobile sans titre |
| 13 | Membres | 7,0 | **7,8** | En-tête unique, colonnes masquées sur mobile | **Bandeau « 7 agent(s) IA enregistré(s) » encore violet** (et en-tête de la fenêtre modale) ; noms toujours sur 4 à 5 lignes sur mobile |
| 14 | Profil | 6,0 | **8,7** | Bloc « Applications connectées » refait, date et révocation claires, « juin 2026 » | Icônes collées au texte (« 👤admin · 🕒Membre ») ; 2 lignes « Claude » impossibles à distinguer ; onglet « Préférences » coupé sur mobile ; bouton Enregistrer bleu nuit |
| 15 | Sites | n.n. | **8,3** | Tableau sobre et lisible | Sur mobile, les actions Modifier / Supprimer disparaissent sans autre accès |
| 16 | Notifications | n.n. | **8,0** | Pagination courte sur mobile (« Précédent · 1/4 · Suivant ») | Émoji 🤖 encore présent dans le texte des notifications ; pastille « Nouveau » qui se confond avec « non lu » |
| 17 | Nouvelle tâche | n.n. | **7,6** | Formulaire clair, responsables en pastilles | **Le champ « Date d'échéance » déborde de la carte sur mobile** (grille 2 colonnes conservée à 390 px) ; libellés de formulaire dans un autre style que les filtres |

**Moyenne arithmétique : 8,24. Note système retenue : 8,2/10** (contre 6,8).

Je ne retire pas de point cette fois : les défauts restants sont localisés, pas systémiques. Mais **trois bloquants** restent visibles par tout utilisateur. Selon la grille du Doyen, un seul bloquant suffit à classer « Fragile ».

**Verdict en l'état : FRAGILE (8,2/10).**
**Après les 3 bloquants (environ 1 heure) : SOLIDE (8,5/10).**
**Après la liste « Pour atteindre 9/10 » ci-dessous : EXCELLENT (9,0 à 9,2/10).**

Le saut est réel : un seul en-tête, une seule couleur d'action, un vrai état vide, une pagination, le Markdown rendu, le français partout, le logo officiel. Le produit a maintenant l'air d'un seul système. Ce qui le retient, ce sont des finitions de données et quelques pages qui ont gardé leur propre palette.

---

## 2. Constats restants priorisés

### 🔴 Bloquants (information fausse ou mise en page cassée)

**B1. Rapport général : étiquettes décalées dans les cartes mobiles**
- Fichier : `resources/views/rapports/index.blade.php`, lignes 303 à 318 (tâches actives) et 350 à 354 (terminées).
- Cause : les `data-label` ont été posés avec un décalage d'une colonne. La 1re cellule (titre) porte `data-label="Responsables"`, la 2e (responsables) porte `"Site"`, etc. La cellule de progression n'a pas d'étiquette.
- Correction (tâches actives) :
  ```blade
  <td data-label="" class="sgt-td-titre">…titre…</td>
  <td data-label="Responsables">…responsables…</td>
  <td data-label="Site">…site…</td>
  <td data-label="Échéance">…date…</td>
  <td data-label="Statut">@include('partials.badge_statut',…)</td>
  <td data-label="Progression" class="sgt-td-large">…barre…</td>
  ```
  Terminées : `""` (titre), `Responsables`, `Site`, `Statut`, `Clôturé le`.
- Ajouter un test de non-régression simple : vérifier dans la réponse HTML que `data-label="Site"` précède le nom du site.

**B2. Sessions IA : durée affichée en nombre brut**
- Fichier : `app/Models/SessionAgent.php`, `getDureeAttribute()` (lignes 27 à 36). Avec Carbon 3, `diffInMinutes()` renvoie un nombre décimal.
- Correction :
  ```php
  $minutes = (int) round(abs($this->demarree_a->diffInMinutes($this->terminee_a)));
  if ($minutes < 60) return "{$minutes} min";
  $h = intdiv($minutes, 60); $m = $minutes % 60;
  return $m ? "{$h} h " . str_pad($m, 2, '0', STR_PAD_LEFT) : "{$h} h";
  ```
  Résultat : « 2 min », « 16 h 42 ». Dans `agents/sessions.blade.php` ligne 230, l'avatar doit prendre l'initiale du nom (`$session->user->nom_complet`), pas `agent_code ?? 'A'`.

**B3. Nouvelle tâche / Modifier la tâche : débordement à 390 px**
- Fichiers : `resources/views/taches/create.blade.php` ligne 7 et `taches/edit.blade.php` ligne 7 (`.form-row{grid-template-columns:1fr 1fr}`).
- Correction :
  ```css
  .form-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
  .form-row input, .form-row select { min-width: 0; width: 100%; }
  ```
  Contrôler aussi `membres/create`, `membres/edit`, `sites/create` et `sites/edit` à 390 px.

### 🟡 Importants (nécessaires pour 9/10)

**G1. Taux de complétion sans « % »** (tableau de bord). Le compteur animé de `layouts/app.blade.php` (lignes 585 à 596) remplace tout le texte par le nombre. Correction : `data-suffixe="%"` sur la ligne 329 de `dashboard.blade.php`, et `el.textContent = Math.round(eased * target) + (el.dataset.suffixe || '');`.

**G2. Violet résiduel** :
- `membres/index.blade.php` lignes 130 et 183 (`linear-gradient(135deg,#1e0a3c,#3b0764)`) → `linear-gradient(135deg,#001f3f,#003366)` comme les autres bandeaux ;
- `dashboard.blade.php` ligne 497 (pastille « Auto » `#7C3FBF`) → style `chart-tag` neutre (gris ardoise) ;
- `charte-graphique.css` ligne 40 : retirer ou renommer le jeton violet pour qu'il ne serve plus.

**G3. Une seule palette de statut et de priorité.** `agents/taches.blade.php` lignes 71 à 78 redéfinit ses propres pastilles (`.bst-cours` jaune, `.bst-nouveau` bleu, `.bst-haute` identique à `.bst-attente`). Remplacer les `<span class="bst-…">` par `@include('partials.badge_statut')` et `@include('partials.badge_priorite')`, puis supprimer les règles `.bst-*`. Un statut doit avoir la même couleur sur toutes les pages, sinon la couleur ne sert plus à lire.

**G4. Une seule couleur d'action principale.** Le bouton Filtrer est orange sur Tâches, Historique, Rapport général et Ordres IA, mais bleu nuit sur Tâches IA, Rapports IA et Sessions IA (`.btn-filter` dans `agents/*.blade.php`), et Enregistrer est bleu nuit sur Profil. Dans `sgt-systeme.css` :
```css
.btn-filter, .profil-card .btn-enregistrer { background:#CC5500 !important; border-color:#CC5500 !important; color:#fff !important; }
```
(ou supprimer les règles locales). Règle : orange = action principale, bleu nuit = action secondaire.

**G5. Typographie : 4 familles pour 2 rôles.** Application : Archivo + IBM Plex Sans ; connexion : Space Grotesk + DM Sans ; plusieurs vues locales appellent encore `'Space Grotesk'` (`membres/index`, `taches/show` ligne 54). Décision du manager à prendre : soit la charte KayTech (Syne + DM Sans), soit Archivo + IBM Plex comme charte propre du SGT. Dans les deux cas, une seule paire, déclarée dans `sgt-systeme.css` (`--font-display`, `--font-ui`), et aucune famille écrite en dur dans les vues (`grep -rn "Space Grotesk" resources/views`).

**G6. Filtres mobiles de largeurs inégales** (Tableau de bord, Tâches, Historique, Rapport général, Rapports IA, Sessions IA, Tâches IA). Ordres IA fait bien. Dans `sgt-systeme.css` :
```css
@media (max-width: 640px) {
  .filters-bar .filter-group { flex: 1 1 100%; width: 100%; min-width: 0; }
  .filters-bar select, .filters-bar input { width: 100%; min-width: 0; }
  .filters-bar button[type="submit"] { width: 100%; }
}
```

**G7. Fiche tâche : le titre doit être lu en entier sur sa fiche.** `taches/show.blade.php` ligne 60 (`-webkit-line-clamp: 2`). Le tronquage a sa place dans une liste, pas sur la page de détail. Supprimer `display:-webkit-box; -webkit-line-clamp; overflow:hidden` de `.tache-titre-show`. Sur la même page, `.tache-meta-scroll` (ligne 101) : passer en `flex-wrap: wrap` sous 640 px au lieu d'un défilement caché.

**G8. Historique : icône invisible et couleurs de liseré.** `taches/archives.blade.php` ligne 134 : ajouter `color:#fff` à `.proj-icon`. Le liseré gauche vient de `Tache::couleurProjet()` qui donne des couleurs sans signification (dont du violet) : soit une seule couleur (`#003366`), soit la couleur liée à l'état du projet (rouge en retard, vert à jour), comme sur Rapport par projet. L'en-tête de groupe est un `<div onclick>` : en faire un `<button type="button" aria-expanded>` pour le clavier.

**G9. Membres mobile : noms sur 4 à 5 lignes.** Sous 480 px, passer la ligne en 2 niveaux : avatar + nom sur toute la largeur, pastille de rôle et actions dessous (`grid-template-columns:auto 1fr; grid-template-areas:"av nom" "av role"`), ou réutiliser `.sgt-table-cartes`.

**G10. Rapports IA et fiches projet : afficher des noms, pas des codes.**
- `agents/rapports.blade.php` ligne 264 : `{{ $rapport->projet }}` → nom issu du référentiel (`Projet::libelle($rapport->projet)` ou relation), ce qui règle aussi « MONESPACE » / « MonEspaceSup » ;
- `rapports/projets/show.blade.php` lignes 93 et 117 : `doyen_code` → libellé (« Le-Doyen-Design »).
- `.type-pill` : `white-space:nowrap` pour « Rapport d'évolution ».

**G11. Sites mobile : actions inaccessibles.** `sites/index.blade.php` : les actions sont masquées par `hide-mobile`. Rendre la ligne cliquable vers la fiche du site, ou garder la colonne d'actions en icônes de 40 px.

### 🟢 Finitions (polish)

1. Tableau de bord PC : 7 indicateurs dans une grille de 4 laissent un trou. Passer « Taux de complétion » sur 2 colonnes (`grid-column: span 2`) ou faire une rangée de 4 + une rangée de 3 centrée.
2. Tableau de bord et Tâches IA : ne pas afficher « — » quand le site est vide (supprimer le séparateur et le tiret).
3. Menu latéral : masquer la pastille « 0 » d'Ordres IA (`@if($nb > 0)`).
4. Ordres IA : icône `bi-arrow-right` au lieu de `bi-plus` sur « Ouvrir les tâches ».
5. Profil : `gap:.3rem` entre icône et texte dans la ligne d'identité ; afficher la date ou l'identifiant client pour distinguer les deux « Claude ».
6. Notifications : retirer l'émoji 🤖 stocké dans le texte (au rendu : `str_replace('🤖 ', '', …)` ou migration de données) et renommer la pastille « Nouveau » de statut pour qu'on ne la lise pas comme « non lue ».
7. Fiche projet : quand l'indicateur et le rapport du jour diffèrent (85 % / 84 %), écrire « au moment du rapport ».
8. Rapport par projet : barre verte ou bleue pour « Dans les temps », quel que soit le pourcentage ; raccourcir l'explication à une phrase avec info-bulle.
9. Connexion mobile : `grid-template-rows:auto 1fr` sur `.login-wrap` sous 680 px, et `min-height:100dvh`, pour que le panneau identité ne s'étire jamais sur une grande tablette.
10. Onglets coupés sur mobile (Historique « Par Actions », Profil « Préférences ») : ajouter un dégradé de bord pour signaler le défilement.
11. Imprimer un PDF réel du Rapport général et d'une fiche projet (bandeau en `print-color-adjust:exact`, blocs repliés ouverts) : non vérifiable sur ces captures, toujours à faire (constat 23 du 30/11).

---

## 3. Pour atteindre 9/10 : liste exacte

| # | Correction | Fichier(s) | Effort |
|---|---|---|---|
| 1 | B1 étiquettes du Rapport général | `rapports/index.blade.php` | 10 min |
| 2 | B2 durée des sessions + initiale de l'avatar | `SessionAgent.php`, `agents/sessions.blade.php` | 15 min |
| 3 | B3 formulaires en 1 colonne sous 640 px | `taches/create`, `taches/edit` (+ contrôle membres et sites) | 15 min |
| 4 | G1 « % » du taux de complétion | `dashboard.blade.php`, `layouts/app.blade.php` | 10 min |
| 5 | G2 violet résiduel | `membres/index.blade.php`, `dashboard.blade.php`, `charte-graphique.css` | 15 min |
| 6 | G3 palette unique des statuts et priorités | `agents/taches.blade.php` | 30 min |
| 7 | G4 orange pour toute action principale | `sgt-systeme.css` ou `agents/*.blade.php`, `profil/index.blade.php` | 15 min |
| 8 | G6 filtres pleine largeur sur mobile | `sgt-systeme.css` | 10 min |
| 9 | G7 titre complet et dates en retour à la ligne sur la fiche tâche | `taches/show.blade.php` | 10 min |
| 10 | G8 icône et liseré de l'Historique | `taches/archives.blade.php` | 20 min |
| 11 | G9 Membres sur 2 niveaux sous 480 px | `membres/index.blade.php` | 30 min |
| 12 | G10 noms de projets et de doyens au lieu des codes | `agents/rapports.blade.php`, `rapports/projets/show.blade.php` | 30 min |

Total : environ 3 h 30. **G5 (typographie)** demande d'abord une décision du manager ; elle n'est pas nécessaire pour 9/10 mais l'est pour 9,5/10. G11 et les 🟢 font passer de 9 à 9,5.

Contrôle de sortie à faire : refaire les captures avec une hauteur de fenêtre réaliste (PC 1440 × 900 puis capture pleine page, mobile 390 × 844 avec `captureBeyondViewport`), à 390, 1280 et 1440 px, et un PDF imprimé.

---

## 4. Points forts à conserver

- **Un seul système visible** : en-tête bleu nuit identique sur 18 pages, orange pour l'élément actif du menu, pastille « IA » discrète au lieu d'un sous-thème.
- **Composants partagés** (`x-page-header`, `x-etat-vide`, pagination `sgt`) : c'est la bonne architecture, elle évitera les dérives futures.
- **Rapport par projet et fiches projet** : désormais les meilleures pages du produit (synthèse filtrable, Markdown propre, rapport replié, avancement expliqué).
- **Logo officiel** net sur badge blanc dans le menu et à la connexion (ERR-CSS-003 respectée), version emblème lisible dans la barre mobile.
- **Français partout** : dates, durées relatives, accents des rôles.
- **Aucun débordement horizontal de page à 390 px**, sauf le formulaire de création (B3).

---

## 5. Méthode

- 36 PNG examinés (18 pages × 2 formats).
- Causes vérifiées dans le code : `rapports/index.blade.php` (data-label), `SessionAgent.php` (durée), `taches/create.blade.php` (grille), `layouts/app.blade.php` (compteur), `membres/index.blade.php` et `dashboard.blade.php` (violet), `agents/taches.blade.php` (palette `.bst-*`), `taches/archives.blade.php` (`.proj-icon`), `taches/show.blade.php` (line-clamp), `auth/login.blade.php` (100vh), `scratchpad/captures.py` (hauteur des fenêtres de capture).
- Aucun fichier du dépôt n'a été modifié en dehors de ce rapport.
