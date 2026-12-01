# Contrôle de sortie design : SGT KayTech (DESIGN-3011, SGT #391)

**Contrôleur** : Le-Doyen-Design
**Date** : 01/12/2026
**Référence** : `CONTROLE_FINAL_DESIGN.md` (30/11, 8,7/10, Solide, N1 à N9 demandés pour 9,1)
**Code contrôlé** : commit local `9e4fd3c` (non poussé) au-dessus de `origin/main 60f362a`, plus le menu Projets de PROJETS-001 (SGT #394) déjà sur `origin/main`
**Sources** : 80 captures (20 pages × 4 formats) dans `scratchpad/apercu/png/`, HTML rendu dans `scratchpad/apercu/html/`, code du dépôt
**Méthode** : chaque correction annoncée vérifiée sur capture **et** dans le code ; couleurs d'avatar relevées par script dans le HTML rendu (`background:#xxxxxx … >HD<`)

---

## 0. Conditions de capture (non comptées)

- Graphiques Chart.js vides (consigne).
- `14-profil-mobile-ecran.png` s'ouvre au milieu du formulaire (champ Prénom en haut), pas sur l'en-tête du profil. La version longue est normale. C'est probablement le script d'onglets (`profil/index.blade.php` l. 419) ou la capture. À vérifier une fois à la main sur un téléphone.

---

## 1. Suivi N1 à N9

| # | Constat | État | Preuve |
|---|---|---|---|
| N1 | Priorité confondue avec le statut | **Corrigé** | `.kt-prio` (contour + drapeau) dans `sgt-systeme.css` l. 230-236 ; captures 01, 02, 03, 10 : « En cours » en pastille bleue pleine, « Haute » en contour orange avec drapeau. Les deux informations se distinguent maintenant. Sessions IA : `.badge-session-statut--en_cours` sur `--st-progress` (l. 95). **Reste** une pastille verte `#15885A` codée en dur dans la pastille bleue (`agents/sessions.blade.php` l. 257) : voir D6. |
| N2 | Une personne, une couleur d'avatar | **Partiel** | Accesseur `User::getCouleurAvatarAttribute` en place et repris par le tableau de bord, `_card`, agents, Membres, Profil et Rapports/Sessions IA. Le relevé dans le HTML confirme que HD est `#CC5500` partout où l'accesseur est utilisé. **Mais 3 vues gardent une palette par rang** : en-têtes de groupe de Tâches (AS bleu nuit en en-tête et vert sur la carte juste dessous ; LM orange puis sarcelle ; DevAgent bordeaux puis bleu), cartes Collaborateurs du Rapport général (HD bleu nuit, LM orange) et responsables de la fiche tâche (tout en bleu nuit). Voir D1. Le test `test_une_personne_garde_la_meme_couleur_d_avatar` ne couvre pas ces trois vues. |
| N3 | Tâches IA mobile | **Corrigé** | `10-taches-ia-mobile.png` : titre sur toute la largeur, pastilles sur une 3e ligne, méta « Sup'ISTEM · 8/8 sous-tâches · 27/11/2026 » sans tiret orphelin, libellés de projet lisibles. Plus aucune règle `.bst-*` (grep vide). |
| N4 | Profil : icônes collées | **Corrigé** | `profil/index.blade.php` l. 33 + utilitaires `sgt-systeme.css` l. 238 ; `14-profil-pc.png` : « admin · Membre depuis juin 2026 » correctement espacé. |
| N5 | Historique mobile | **Corrigé** | `04-historique-mobile-ecran.png` : bandeau en colonne, 3 indicateurs de même largeur, bouton « Tâches actives » pleine largeur ; en-têtes de groupe `role="button"`, `tabindex`, `aria-expanded` mis à jour (l. 342, 474) ; masque de bord sur les onglets (l. 216). |
| N6 | Violet en base | **Corrigé** | Seeder, migration `2026_11_30_000003`, `--kt-purple` neutralisé (`charte-graphique.css` l. 40) ; aucun `#7C3FBF` dans `resources/`, `public/`, `app/`, `database/seeders` ; ProjectAgent KT en sarcelle sur les captures 01, 05, 11, 12 ; pastille « Auto » grise ; fond violet des Recommandations retiré. |
| N7 | Sites mobile | **Partiel** | Le nom mène bien à la modification (l. 116), la colonne Statut est masquée, et les liens portent un `aria-label`. **Mais** `15-sites-mobile-ecran.png` ne montre toujours que Site et Tâches actives : l'en-tête « TÂCHES ACTIVES » touche le bord droit et la colonne d'actions est rejetée dans un défilement horizontal que rien ne signale. **La suppression reste inaccessible sur téléphone.** Voir D2. |
| N8 | Pastille de type sur 2 lignes | **Corrigé** | `agents/rapports.blade.php` l. 60 `white-space:nowrap` ; `11-rapports-ia-pc-ecran.png` : « Rapport d'évolution » sur une ligne. |
| N9 | Émoji des notifications | **Corrigé** | `App\Support\MessageNotification` utilisé dans le menu (l. 433), la page et l'API ; source corrigée dans `TacheCreeeNotification` ; `16-notifications` : « … créée par l'agent IA ProjectAgent KT. » ; 0 « 🤖 » dans les 20 pages rendues. |

**Bilan N1-N9 : 7 corrigés, 2 partiels (N2, N7).**

## 2. Suivi des finitions 🟢

| # | Finition | État |
|---|---|---|
| 1 | Titres du Rapport général sur 2 lignes / 340 px | **Corrigé** (`rapports/index` l. 105 ; capture 05 PC) |
| 2 | `duree-chip` en chiffres tabulaires, sans retour à la ligne | **Corrigé** (« ⧗ en cours » sur une ligne) |
| 3 | Pastille Ordres IA seulement si > 0 | **Corrigé** (`layouts/app` l. 344, 395) |
| 4 | Icône d'action de `x-etat-vide` | **Corrigé** (flèche sur « Ouvrir les tâches ») |
| 5 | Tirets « — » du tableau de bord | **Corrigé** (Tâches critiques et Échéances sans ligne vide) |
| 6 | Taux de complétion sur 2 colonnes | **Corrigé** (grille 4 + 4 complète, capture 01 PC) |
| 7 | Barre verte pour « Dans les temps » | **Corrigé sur une page qui n'est plus servie.** `rapports/projets/index.blade.php` l. 48 a été corrigé, mais `/rapports/projets` redirige maintenant vers `/projets` (`routes/web.php` l. 80). La page réelle, `projets/index.blade.php` l. 63, ne colore en vert qu'à 100 % : Pharmacie La Méridionale (66 %, « Dans les temps ») reste en orange. Voir D4. |
| 8 | Note « au moment du rapport » sur la fiche | **Partiel** : la phrase existe (`rapports/projets/show.blade.php` l. 263), mais tout en bas de la page. Sous « Dernier rapport d'évolution », l'écart 85 % / 84 % reste sans explication (capture 07). |
| 9 | Masque de bord sur les onglets (Historique, Profil) | **Corrigé** (`archives` l. 216, `sgt-systeme.css` l. 241) |
| 10 | Tri de l'Historique insensible à la casse | **Corrigé** (A Auto Market, ASSG.ga… capture 04) |
| 11 | Chiffres des cartes collaborateurs alignés en bas | **Non corrigé** (non annoncé) : la carte d'Audrey SANGO reste décalée d'environ 15 px (capture 05 PC) |
| 12 | Tests de non-régression | **Corrigé** : `DesignSystemeTest`, 5 tests (étiquettes, durée, avatar, émoji, priorité) |
| 13 | PDF imprimé réel | Toujours à faire (non vérifiable sur captures) |

---

## 3. Notes par page

Légende du périmètre : **D** = page de DESIGN-3011 ; **P** = page ou bloc livré par PROJETS-001 (#394) ; **D+P** = page de DESIGN-3011 dans laquelle PROJETS-001 a ajouté des blocs.

| # | Page | Périmètre | Avant | Sortie | Ce qui retient la note |
|---|---|---|---|---|---|
| 00 | Connexion | D | 9,2 | **9,2** | Rien de nouveau |
| 01 | Tableau de bord | D | 8,5 | **9,2** | Lecture nette : grille complète, priorité distincte, une couleur par personne. Plus rien de notable |
| 02 | Tâches | D | 8,6 | **8,8** | Couleurs d'en-tête de groupe différentes de celles de la carte juste dessous (D1) : c'est la page où N2 se voit le plus |
| 03 | Fiche tâche | D | 9,0 | **9,0** | Responsables tous en bleu nuit (D1) |
| 04 | Historique | D | 8,5 | **9,1** | Bouton Filtrer au dégradé `#F47A1F` (D5) |
| 05 | Rapport général | D | 8,6 | **8,8** | Collaborateurs colorés par rang, avec rouge `#DC2626` et rose `#BE185D` hors palette (D1) ; carte d'Audrey décalée |
| 06 | Projets (liste) | P | — (9,0 pour l'ancienne page) | **8,4** | Barre orange pour « Dans les temps » (D4) ; « Aucun sprint en cours » et « Échéance non fixée » répétés 31 fois ; « Reclasser » en double (en-tête + bandeau) ; boutons hors système (D5) |
| 07 | Fiche ERP Sup'ISTEM | D+P | 8,8 | **8,5** | « Fiche d'identité » en titre noir de 24 px, hors système (D3) ; « Début — · Cible — » ; écart 85 % / 84 % ; 5 indicateurs sur 60 % de la largeur, « Sans activité > 30 j » sur 2 lignes |
| 07b | Sprints | P | — | **8,2** | Formulaire « Nouveau sprint » avec triangle natif, titre noir et libellés différents du reste du SGT ; état vide en italique au lieu de `x-etat-vide` ; orange `#F47A1F` (D3, D5) |
| 07c | Tâches du projet | P | — | **8,8** | Liste propre et lisible sur mobile ; la priorité n'apparaît pas (seul le statut est montré) |
| 08 | Fiche SGT | D+P | 9,1 | **8,6** | Même « Fiche d'identité » hors système (D3) ; 3 points d'attention P1 affichés « ouverts » alors qu'ils sont corrigés par ce commit (donnée, voir D9) |
| 09 | Ordres IA | D | 8,9 | **9,3** | — |
| 10 | Tâches IA | D | 8,3 | **9,2** | — |
| 11 | Rapports IA | D | 8,8 | **9,2** | Initiale unique (« H ») là où le reste du SGT écrit « HD » |
| 12 | Sessions IA | D | 8,4 | **9,0** | Point vert dans la pastille bleue « En cours » ; carte active avec une pastille bleu nuit et une icône de processeur devant un humain (D6) |
| 13 | Membres | D | 8,8 | **9,1** | Avatars carrés ici, ronds partout ailleurs |
| 14 | Profil | D | 8,8 | **9,1** | L'en-tête « Applications connectées » n'a pas la même construction que « Informations personnelles » |
| 15 | Sites | D | 8,4 | **8,6** | Actions hors écran sur mobile (D2) |
| 16 | Notifications | D | 8,0 | **9,2** | « il y a 5 mois » en gris clair, juste lisible |
| 17 | Nouvelle tâche | D | 8,9 | **8,9** | Inchangée |

**Moyennes**
- Périmètre DESIGN-3011 (15 pages D) : **9,04**
- Pages et blocs PROJETS-001 (06, 07, 07b, 07c, 08) : **8,50**
- Système complet (20 pages) : **8,91**

## Note système : **8,9/10** (DESIGN-3011 seul : 9,0/10)

## Verdict : **SOLIDE**, pas encore Excellent

DESIGN-3011 a fait l'essentiel : **7 des 9 points sont corrigés et prouvés**, et les trois défauts de système du contrôle précédent sont résolus, entièrement pour la priorité et le violet, aux trois quarts pour les avatars. Quatre pages passent au-dessus de 9,1 (tableau de bord, Tâches IA, Rapports IA, Ordres IA). La grille demande toutefois au plus **trois corrections mineures** pour « Excellent ». Il en reste davantage :
- 2 points DESIGN-3011 inachevés (N2 sur 3 vues, N7) ;
- 1 finition corrigée sur une page morte (barre verte) ;
- les pages PROJETS-001, cohérentes dans leur esprit (jetons `--st-*`, `kt-status`, onglets masqués) mais construites avec leurs propres boutons, leur propre formulaire et un titre hors système. Elles tirent le système vers le bas.

Aucun bloquant : aucune information fausse, aucune page cassée, aucun débordement de page.

---

## 4. Défauts restants

### 🔴 Bloquants
Aucun.

### 🟡 Importants (nécessaires pour 9,1 / Excellent)

**D1. N2 à terminer : trois vues colorent encore par rang** (DESIGN-3011)
- `resources/views/taches/index.blade.php` l. 410-421 : supprimer `$collabColors` et `$collabColorMap`, puis
  ```blade
  $collabColor = $responsablePrincipal?->couleur_avatar ?? '#64748B';
  ```
- `resources/views/rapports/index.blade.php` l. 195 et l. 227 : supprimer `$kpiColors` (il contient aussi `#DC2626` et `#BE185D`, hors palette), puis
  ```blade
  @php $color = $kpi['user']->couleur_avatar; @endphp
  ```
- `resources/views/taches/show.blade.php` l. 276 : `style="background:{{ $r->couleur_avatar }}"`, et `mb_substr` au lieu de `substr` (initiales accentuées).
- Étendre `DesignSystemeTest::test_une_personne_garde_la_meme_couleur_d_avatar` aux pages `taches.index`, `rapports.index` et `taches.show`.

**D2. N7 : actions des Sites hors écran sur téléphone** (DESIGN-3011)
`resources/views/sites/index.blade.php` l. 72-75 : dans le bloc `@media (max-width:640px)`, ajouter
```css
table.kt-table thead th, table.kt-table tbody td { padding:.6rem .45rem; }
table.kt-table thead th:nth-child(3) { white-space:normal; }
.site-icon { display:none; }
```
Ou, mieux, passer le tableau en `sgt-table-cartes` comme Rapports IA et Membres. Critère d'acceptation : sur `15-sites-mobile-ecran.png`, le crayon et la corbeille sont visibles sur chaque ligne sans défiler.

**D3. « Fiche d'identité » et « Nouveau sprint » hors système** (PROJETS-001)
- `resources/views/rapports/projets/_styles.blade.php` l. 53 : le sélecteur `.rp-section > h2` n'atteint pas le `h2` placé dans le `summary` (`show.blade.php` l. 58), qui s'affiche donc en 24 px noir. Corriger :
  ```css
  .rp-section > h2, .rp-section > summary > h2 { … }   /* même règle */
  .rp-section > summary { list-style:none; } .rp-section > summary::-webkit-details-marker { display:none; }
  ```
- `show.blade.php` l. 61 : ne pas afficher « Début — · Cible — ». Si aucune date n'est saisie, écrire « Dates non fixées ».
- `resources/views/projets/sprints.blade.php` l. 15 : même traitement du `summary` (`class="rp-summary-titre"`, titre en Archivo bleu nuit 0,95 rem) ; l. 32 : `<x-etat-vide titre="Aucun sprint planifié" icone="bi-signpost-split" texte="Le plan de conception du project-agent apparaîtra ici." />`.
- `.pj-form label` (`projets/_styles.blade.php`) : reprendre le style des libellés du SGT (petites capitales 0,72 rem, `letter-spacing:.06em`, `--sgt-texte-3`) pour que le formulaire de sprint ressemble à « Nouvelle tâche ».

**D4. Barre verte « Dans les temps » sur la vraie page** (finition 7 ; défaut porté par PROJETS-001)
`resources/views/projets/index.blade.php` l. 63 :
```blade
<div class="rp-barre {{ ($s['avancement'] >= 100 || $c['sante'] === 'ok') ? 'ok' : '' }}" …>
```
Supprimer ensuite `resources/views/rapports/projets/index.blade.php`, qui n'est plus servi (redirection 301), pour qu'on ne corrige plus une page morte.

**D5. Deux oranges d'action** (système, révélé par PROJETS-001)
`public/charte-graphique.css` l. 37 définit `--kt-orange: #F47A1F`, l'orange du logo. Le système DESIGN-3011 utilise le dégradé `#E0600F → #CC5500` (`sgt-systeme.css` l. 222). Les captures 06, 07, 07b et 08 montrent un orange nettement plus clair et plat sur « Nouveau projet », « Nouvelle tâche » et « Planifier le sprint », et `sgt-eclat.css` l. 61 donne un troisième mélange (`#F47A1F → #CC5500`) au bouton Filtrer de l'Historique. Correction :
```css
/* projets/_styles.blade.php */
.pj-btn.principal { background:linear-gradient(135deg,#E0600F,#CC5500); border:none; box-shadow:0 4px 14px rgba(204,85,0,.3); }
/* en-tête navy : bouton secondaire comme .sgt-btn-ph.secondaire */
.rp-header .pj-btn:not(.principal) { background:rgba(255,255,255,.12); border-color:rgba(255,255,255,.28); color:#fff; }
/* sgt-eclat.css l. 61 */
.btn-primary, … { background:linear-gradient(135deg,#E0600F,#CC5500) !important; }
```
Garder `#F47A1F` pour le logo uniquement. Le mieux serait que l'en-tête des pages Projets passe par `<x-page-header>`.

### 🟢 Finitions (de 9,1 à 9,4)

- **D6** `agents/sessions.blade.php` l. 257 : retirer `style="color:#15885A"` du point (il prend la couleur du texte) ; l. 150 : `.session-active-pulse` sur `var(--st-progress-bg)` / `var(--st-progress)` ; l. 152 : icône `bi-cpu` seulement si `$session->user?->isAgentIa()`, sinon `bi-person`.
- **D7** `agents/rapports.blade.php` l. 255 et `agents/sessions.blade.php` l. 230 : initiales sur 2 lettres pour les humains (« HD »), comme partout ailleurs.
- **D8** `projets/index.blade.php` l. 68 et 85 : ne rien afficher quand il n'y a pas de sprint ni d'échéance (31 répétitions sans information), et retirer le bouton « Reclasser » du bandeau l. 24, puisque l'en-tête l. 15 le porte déjà.
- **D9** (donnée) Fiche SGT : lever les points d'attention P1 « Applications connectées sans style », « Markdown brut » et « Pagination brute », corrigés par `9e4fd3c`, une fois en production (`lever_point_attention`).
- **D10** Fiche projet : sous « Dernier rapport d'évolution » (`show.blade.php` l. 87), ajouter `<span class="rp-meta">Avancement au moment du rapport ; en direct : {{ $s['avancement'] }} %</span>` quand les deux chiffres diffèrent.
- **D11** `.rp-kpis` (`_styles` l. 54) : `repeat(auto-fit, minmax(140px,1fr))` au lieu de `auto-fill`, pour que les 5 indicateurs occupent toute la largeur.
- **D12** `membres/index.blade.php` l. 92 : `border-radius:50%` sur `.membre-avatar` (avatars ronds partout).
- **D13** Rapport général : chiffres des cartes alignés en bas (`.kpi-card { display:flex; flex-direction:column }` + `.kpi-stats { margin-top:auto }`).
- **D14** Profil : construire l'en-tête « Applications connectées » comme « Informations personnelles » (pastille d'icône carrée bleu nuit, titre centré verticalement).
- **D15** PDF imprimé réel du Rapport général et d'une fiche projet : toujours à faire.

---

## 5. Pour atteindre 9,1 (Excellent)

| # | Correction | Périmètre | Effort |
|---|---|---|---|
| 1 | D1 : avatars sur les 3 vues restantes + test étendu | DESIGN-3011 | 20 min |
| 2 | D2 : actions des Sites visibles sur mobile | DESIGN-3011 | 15 min |
| 3 | D3 : titres de `summary`, dates vides, formulaire et état vide des sprints | PROJETS-001 | 30 min |
| 4 | D4 : barre verte sur `/projets` + suppression de la page morte | PROJETS-001 | 5 min |
| 5 | D5 : un seul orange d'action | système | 15 min |

Soit environ 1 h 25. Note attendue : **9,2/10, Excellent** (aucune page sous 8,8). Les 🟢 D6 à D14 font passer à 9,4.

**À l'attention du manager :** DESIGN-3011 seul est à 9,0. Le passage sous la barre d'« Excellent » vient pour moitié de la session PROJETS-001, qui n'a pas réutilisé les composants du système (`x-page-header`, `x-etat-vide`, boutons `.sgt-btn-ph`, libellés de formulaire). Je recommande d'ajouter à la définition de « terminé » de PROJETS-001 (#394) : « toute nouvelle page passe par les composants de DESIGN-3011 ».

---

## 6. Points forts confirmés

- **Priorité et statut enfin séparés** : contour + drapeau d'un côté, pastille pleine de l'autre. La ligne « En cours · Haute » se lit en une seconde.
- **Plus de violet**, ni dans les feuilles de style ni en base ; une palette d'états unique, que PROJETS-001 a d'ailleurs bien reprise (`kt-status`, `--st-*`).
- **Corrections à la source** : `MessageNotification` (menu, page, API), accesseur d'avatar, migration de données. Ce sont des sources uniques, pas des rustines par page.
- **Mobile maîtrisé** sur Tâches IA, Historique, Rapport général, Tâches du projet ; masque de bord sur toutes les barres d'onglets, y compris celles de PROJETS-001.
- **Accessibilité en progrès** : en-têtes de groupe au clavier avec `aria-expanded`, `aria-label` sur les actions, pastille Ordres IA annoncée.
- **Filet de tests** : 5 tests de design qui verrouillent les régressions du contrôle précédent.

---

## 7. Méthode

- 80 captures examinées : PC long et écran des 20 pages, plus les mobiles des pages modifiées (01, 02, 04, 06, 07, 07c, 10, 14, 15).
- Relevé automatique des couleurs d'avatar par initiales dans le HTML rendu (`01`, `02`, `13` : HD toujours `#CC5500` ; `02` : AS en `#003366` et `#15885A`, LM en `#CC5500` et `#0E7490`, ce qui prouve D1).
- Code vérifié : `User.php`, `MessageNotification.php`, `sgt-systeme.css`, `charte-graphique.css`, `sgt-eclat.css`, `partials/badge_priorite`, `agents/{taches,sessions,rapports}`, `taches/{index,show,archives,_card}`, `rapports/index`, `rapports/projets/{index,show,_styles}`, `projets/{index,sprints,_styles}`, `sites/index`, `membres/index`, `profil/index`, `layouts/app`, `routes/web.php`, `DesignSystemeTest`.
- Aucun fichier du dépôt modifié en dehors de ce rapport.
