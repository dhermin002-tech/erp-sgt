# Contrôle final design : SGT KayTech (DESIGN-3011, après corrections du recontrôle)

**Contrôleur** : Le-Doyen-Design
**Date** : 30/11/2026
**Référence** : `controle/doyens/DESIGN-3011/RECONTROLE_DESIGN.md` (8,2/10, Fragile, 3 bloquants)
**Périmètre** : 18 pages × 4 formats (PC 1440 page longue et écran 1440 × 900, mobile 390 page longue et écran 390 × 844), code non commité
**Sources** : `scratchpad/apercu/png/` (72 captures, toutes ouvertes), `scratchpad/apercu/html/`, `git diff` (44 fichiers), `public/sgt-systeme.css`, `resources/views/`

---

## 0. Conditions de capture (non comptées)

- Graphiques Chart.js vides (consigne).
- `14-profil-pc-ecran.png` : bande blanche de 285 px en haut, barre supérieure et menu décalés. La version longue `14-profil-pc.png` est normale et rien dans le code ne fait défiler la page au chargement. Je le classe comme accident de capture, pas comme défaut. À revérifier une fois à la main.
- La page de connexion se juge maintenant sur les captures « écran » : PC 1440 × 900 carte centrée, mobile 390 × 844 avec le bouton « Se connecter » visible sans défiler. Le défaut d'étirement du précédent contrôle était bien dû au cadre de capture.

---

## 1. Suivi des constats du recontrôle

### Bloquants

| # | Constat | État | Preuve |
|---|---|---|---|
| B1 | Étiquettes décalées dans les cartes mobiles du Rapport général | **Corrigé** | `05-rapport-general-mobile.png` : Responsables / Site / Échéance / Statut / Progression en face de la bonne valeur |
| B2 | Durée « 2.4166666666667 min » | **Corrigé** | `SessionAgent.php` l. 27-41 ; captures 12 : « 2 min », « 16 h 45 » ; avatar « H » pour Hermin |
| B3 | Débordement du formulaire à 390 px | **Corrigé** | `sgt-systeme.css` l. 214-219 ; `17-nouvelle-tache-mobile-ecran.png` : une colonne, aucun débordement |

### Importants

| # | Constat | État | Preuve / reste à faire |
|---|---|---|---|
| G1 | « % » du taux de complétion | **Corrigé** | `01-tableau-de-bord-pc.png` : « 46% » |
| G2 | Violet résiduel | **Partiellement** | Bandeaux Membres en bleu nuit, `--kt-purple` redéfini en `#0E7490` (`sgt-systeme.css` l. 19). **Mais la couleur de ProjectAgent KT est `#7C3FBF` en base** (`AgentAccountsSeeder.php` l. 41) : avatar violet sur Tableau de bord, Rapport général, Tâches IA (avatar et liseré), Rapports IA (7 lignes en tête de liste), Sessions IA. C'est la donnée, pas la feuille de style, qui ramène le violet. La pastille « Auto » est passée en orange plein (`dashboard.blade.php` l. 497) au lieu du gris neutre demandé. |
| G3 | Palette unique des statuts | **Corrigé sur Tâches IA** | `agents/taches.blade.php` l. 172-173 utilise les partials ; « En cours » bleu, « Nouveau » gris comme ailleurs. Restent les règles mortes `.bst-*` l. 70-78. Voir aussi nouveau défaut N1 (priorité = mêmes couleurs que statut). |
| G4 | Une seule couleur d'action principale | **Corrigé** | `sgt-systeme.css` l. 222-227 ; Filtrer orange sur Tâches IA, Rapports IA, Sessions IA ; Enregistrer orange sur Profil |
| G5 | Typographie | **Corrigé** | `grep "Space Grotesk\|DM Sans"` ne trouve plus que la règle de neutralisation de `sgt-premium.css` ; connexion en Archivo. La paire Archivo + IBM Plex Sans reste à acter par le manager comme charte propre du SGT (la charte KayTech dit Syne + DM Sans). |
| G6 | Filtres mobiles | **Corrigé** | grille 2 colonnes, bouton pleine largeur (captures 01, 02, 04, 05, 10, 11, 12 mobile) |
| G7 | Titre complet sur la fiche tâche | **Corrigé** | `03-tache-mobile.png` : titre en entier sur 5 lignes, dates et responsables passent à la ligne |
| G8 | Historique : icône et liseré | **Corrigé** (visuel) | icône blanche sur carré bleu nuit, liseré bleu nuit unique. L'en-tête de groupe reste un `<div onclick>` (`taches/archives.blade.php` l. 341) : pas accessible au clavier. |
| G9 | Membres mobile sur 2 niveaux | **Corrigé** | `13-membres-mobile.png` : noms sur 1 à 2 lignes, rôle dessous |
| G10 | Noms au lieu des codes | **Partiellement** | Rapports IA : « Portail Sup'ISTEM », « Mon Espace Sup », « Sans projet » ✓ ; revue signée « Le-Doyen-Design » ✓. **Restent** : pastille « Rapport d'évolution » sur 2 lignes sur PC (`.badge-type` sans `nowrap`) ; Tâches IA affiche toujours le code brut dans la méta-ligne (« ERP-SUP », « ERP SUP », « ERPSUP », « ERP-SUPISTEM » pour un même projet). |
| G11 | Sites mobile : actions inaccessibles | **Non corrigé** | `15-sites-mobile.png` : seules les colonnes Site et Tâches sont visibles, ni Statut ni Modifier / Supprimer, et la ligne n'est pas un lien |

### Finitions du recontrôle

| # | Finition | État |
|---|---|---|
| 1 | Trou dans la grille des 7 indicateurs (PC) | Non corrigé |
| 2 | « — » sous les tâches critiques et échéances | Non corrigé (`dashboard.blade.php` l. 429 et 460) ; Tâches IA « — · » aussi |
| 3 | Pastille « 0 » d'Ordres IA | Non corrigé (`layouts/app.blade.php` l. 343 et 396) |
| 4 | Icône « + » sur « Ouvrir les tâches » | Non corrigé (`components/etat-vide.blade.php` l. 8, icône codée en dur) |
| 5 | Profil : icônes collées, deux « Claude » | Icônes **toujours collées** (voir N4) ; les deux « Claude » se distinguent maintenant par l'heure (00:40 / 00:24) ✓ |
| 6 | Émoji 🤖 des notifications | **Non corrigé** : `16-notifications-pc.png`, « créée par 🤖 ProjectAgent KT » sur les 20 lignes |
| 7 | 85 % / 84 % sur la fiche ERP Sup'ISTEM | Non corrigé : aucune mention « au moment du rapport » |
| 8 | Barre orange pour un projet « Dans les temps » | Non corrigé (Pharmacie 66 %, YAMSSA 36 %) |
| 9 | Connexion `100dvh` | Sans objet : rendu réel correct (captures écran) |
| 10 | Onglets coupés sans signe de défilement | Non corrigé (Historique « Pa… », Profil « F… ») |
| 11 | PDF imprimé réel | Non vérifiable sur captures, toujours à faire |

---

## 2. Notes par page

| # | Page | Avant | Après | Ce qui retient la note |
|---|---|---|---|---|
| 00 | Connexion | 9,0 | **9,2** | Rien de notable ; une seule paire de polices |
| 01 | Tableau de bord | 8,3 | **8,5** | Avatars « Activités récentes » de 5 couleurs pour la même personne (N2) ; avatar violet ProjectAgent ; « — » ; trou de grille ; pastille « Auto » orange = couleur d'action |
| 02 | Tâches | 8,4 | **8,6** | DevAgent bordeaux ici, bleu ailleurs (N2) ; « Normale » et « En cours » de même bleu (N1) ; « × » rouge plus fort que Voir / Éditer |
| 03 | Fiche tâche | 8,3 | **9,0** | — |
| 04 | Historique | 8,2 | **8,5** | Mobile : les 3 indicateurs du bandeau s'empilent en colonne étroite de largeurs inégales (N5) ; onglet coupé ; tri « CUMCCO » avant « Chat X-RAY » |
| 05 | Rapport général | 7,0 | **8,6** | Titres tronqués à 240 px sur PC alors que la colonne Responsables est large (N6) ; avatar violet |
| 06 | Rapport par projet | 9,0 | **9,0** | Barre orange pour « Dans les temps » ; explication longue |
| 07 | Fiche ERP Sup'ISTEM | 8,8 | **8,8** | 85 % / 84 % sans explication |
| 08 | Fiche SGT | 8,8 | **9,1** | Doyen nommé ; 5 indicateurs qui n'occupent que 60 % de la largeur |
| 09 | Ordres IA | 8,8 | **8,9** | « + » sur une action de navigation ; pastille « 0 » |
| 10 | Tâches IA | 8,0 | **8,3** | Mobile : titres écrasés à 12 caractères par les pastilles (N3) ; codes projet bruts ; « — · » ; violet |
| 11 | Rapports IA | 8,4 | **8,8** | Pastille de type sur 2 lignes (PC) ; 7 avatars violets en tête |
| 12 | Sessions IA | 7,0 | **8,4** | « ⧗ en cours » sur 2 lignes en police à chasse fixe (PC) ; « En cours » vert ici, bleu partout ailleurs (N1) ; avatar violet |
| 13 | Membres | 7,8 | **8,8** | HD orange ici, bleu nuit sur Rapport général (N2) |
| 14 | Profil | 8,7 | **8,8** | Icônes collées au texte (correction annoncée mais sans effet, N4) ; onglet coupé |
| 15 | Sites | 8,3 | **8,4** | Actions inaccessibles sur mobile (G11) |
| 16 | Notifications | 8,0 | **8,0** | 🤖 dans chaque ligne |
| 17 | Nouvelle tâche | 7,6 | **8,9** | — |

**Moyenne : 8,71. Note système : 8,7/10** (contre 8,2).

**Verdict : SOLIDE.** Plus aucun bloquant : aucune information fausse, aucune mise en page cassée. Ce n'est pas encore « Excellent » : la grille exige au plus trois corrections mineures, il en reste une douzaine, dont trois défauts de **système** (couleurs d'avatar, priorité confondue avec le statut, violet en base) qui se voient sur plusieurs pages.

---

## 3. Défauts restants, priorisés

### 🔴 Bloquants
Aucun.

### 🟡 Importants (nécessaires pour 9/10)

**N1. La priorité porte les mêmes couleurs que le statut.** (nouveau constat, systémique)
`partials/badge_priorite.blade.php` l. 2-7 : `haute → wait` (orange de « En attente »), `normale → progress` (bleu de « En cours »). Une ligne « En cours · Normale » montre deux pastilles bleues identiques, « En attente · Haute » deux orange (Tâches, Tâches IA, fiche tâche). L'œil ne peut plus séparer les deux informations. Correction : forme différente pour la priorité, sans fond coloré.
```blade
{{-- badge_priorite.blade.php --}}
<span class="kt-prio" data-prio="{{ $priorite }}"><i class="bi bi-flag-fill" aria-hidden="true"></i>{{ ucfirst($priorite) }}</span>
```
```css
/* sgt-systeme.css */
.kt-prio { display:inline-flex; align-items:center; gap:.3rem; font-size:.72rem; font-weight:700;
  padding:.15rem .5rem; border-radius:6px; border:1px solid var(--sgt-bord); background:#fff; color:#475569; white-space:nowrap; }
.kt-prio i { font-size:.7rem; }
.kt-prio[data-prio="urgente"] { color:#B91C1C; border-color:#FECACA; }
.kt-prio[data-prio="haute"]   { color:#9A3F00; border-color:#FED7AA; }
.kt-prio[data-prio="normale"] i, .kt-prio[data-prio="basse"] i { color:#94A3B8; }
```
Même règle pour Sessions IA : `agents/sessions.blade.php` l. 95, `.badge-session-statut--en_cours` vert → reprendre le jeton bleu « progress » de `kt-status` (`@include('partials.badge_statut', ['statut' => 'en_cours'])`).

**N2. Une personne doit avoir une seule couleur d'avatar.** (nouveau constat)
- `dashboard.blade.php` l. 412 et 479 : couleur choisie par **rang de ligne** (`$avatarBgDash[$i % …]`) : Hermin DINGOKA apparaît en bleu, orange, sarcelle, bordeaux et vert dans le même bloc.
- `taches/_card.blade.php` l. 42 (+ `taches/index.blade.php` l. 12, `agents/taches.blade.php` l. 12) : même logique par rang ; DevAgent KT est bordeaux sur Tâches, bleu partout ailleurs.
- `membres/index.blade.php` l. 323 : couleur par niveau ; HD orange sur Membres et Profil, bleu nuit sur Rapport général.
Correction : un seul accesseur, réutilisé partout.
```php
// app/Models/User.php
public function getCouleurAvatarAttribute(): string
{
    if ($this->agent_couleur) return $this->agent_couleur;
    $palette = ['#003366', '#CC5500', '#0E7490', '#8B0000', '#15885A'];
    return $palette[$this->id % count($palette)];
}
```
puis `background:{{ $user->couleur_avatar }}` dans les 4 vues (et supprimer les tableaux `$avatarBg`, `$avatarBgDash`, `$avatarColors`).

**N3. Tâches IA mobile : titres écrasés.** `agents/taches.blade.php` l. 79-84 : sous 480 px, les deux pastilles restent à droite et laissent ~130 px au titre (« [SUPISTEM] PERF-2711 —… »). Ajouter dans le bloc `@media (max-width:480px)` :
```css
.task-compact { flex-wrap:wrap; row-gap:.4rem; }
.tc-body { flex:1 1 calc(100% - 20px); }
.tc-badges { order:3; width:100%; padding-left:calc(3px + .75rem); }
```
Et l. 164-168 : retirer le tiret quand le site est vide, et afficher le libellé du projet.
```blade
@php $meta = array_filter([
    $tache->site?->nom,
    $tache->projet ? ($libellesProjets[\App\Models\Projet::cle($tache->projet)] ?? $tache->projet) : null,
    $stTotal ? "{$stDone}/{$stTotal} sous-tâches" : null,
    $tache->date_echeance?->format('d/m/Y'),
]); @endphp
<div class="tc-meta">{{ implode(' · ', $meta) }}</div>
```
(`$libellesProjets` à passer depuis `TachesAgentsController`, comme pour Rapports IA.) Supprimer les règles mortes `.bst-*` l. 70-78.

**N4. Profil : icônes collées au texte.** `profil/index.blade.php` l. 167 et 169 utilisent `me-1`, classe Bootstrap, alors que Bootstrap CSS n'est pas chargé (seules les icônes le sont) : la correction n'a aucun effet (capture agrandie : « ⚇admin · ◷Membre »). Remplacer par :
```css
/* l. 32 */
.profil-hero-meta i { margin-right:.3rem; }
```
Vérifier les autres `me-1` / `ms-1` / `gap-*` Bootstrap : `grep -rn 'class="[^"]*\b\(me\|ms\|mt\|mb\)-[0-9]' resources/views`.

**N5. Historique mobile : indicateurs du bandeau empilés.** `taches/archives.blade.php` : le bouton « Tâches actives » reste à droite du titre et réduit la colonne de gauche à ~150 px ; les 3 cartes s'empilent avec des largeurs différentes. Dans le bloc `@media (max-width:640px)` l. 212 :
```css
.page-header { flex-direction:column; align-items:stretch; }
.stats-row { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); }
.stat-card { min-width:0; padding:.6rem .7rem; }
```
Sur PC, même grille (`repeat(3, minmax(0,1fr))`) pour que la rangée occupe toute la largeur. Profiter du passage pour l. 341 : `<button type="button" class="proj-group-header" aria-expanded="false" onclick="toggleProj(this)">` (et basculer `aria-expanded` dans `toggleProj`).

**N6. Violet en base de données (suite de G2).** `database/seeders/AgentAccountsSeeder.php` l. 41 : `'agent_couleur' => '#7C3FBF'` → `'#0E7490'` (sarcelle déjà utilisée par le système), plus une migration de données pour la production :
```php
DB::table('users')->where('agent_couleur', '#7C3FBF')->update(['agent_couleur' => '#0E7490']);
```
Retirer aussi le jeton `--kt-purple: #7C3FBF` de `public/charte-graphique.css` l. 40 et le commentaire « identité violette » de `layouts/app.blade.php` l. 97. Pastille « Auto » (`dashboard.blade.php` l. 497) : `style="background:#F1F5F9;color:#475569"` (une étiquette n'est pas une action, l'orange est réservé aux actions).

**N7. Sites mobile (G11).** `sites/index.blade.php` l. 112 : rendre la cellule du nom cliquable vers la modification, et garder les actions visibles en icônes.
```blade
<div class="site-nom"><a href="{{ route('sites.edit', $site) }}" style="color:inherit;text-decoration:none">{{ $site->nom }}</a></div>
```
et ajouter `class="hide-mobile"` sur l'en-tête et la cellule Statut (l. 101 et 128) pour libérer la place de la colonne d'actions, qui reste visible.

**N8. Rapports IA : pastille de type sur 2 lignes.** `agents/rapports.blade.php` l. 58-61 : ajouter `white-space:nowrap;` à `.badge-type`.

**N9. Notifications : émoji 🤖.** `notifications/index.blade.php` l. 23 :
```blade
{{ trim(str_replace(['🤖 ', '🤖'], '', $data['message'] ?? '—')) }}
```
puis corriger à la source (texte de la notification « Nouvelle tâche … créée par … ») pour les prochaines.

### 🟢 Finitions (de 9 à 9,5)

1. Rapport général PC : `rapports/index.blade.php` l. 105, `.cell-titre` : remplacer `max-width:240px; white-space:nowrap` par `max-width:340px; white-space:normal; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;` (le rapport s'imprime : un titre coupé à 30 caractères ne se relit pas sur papier).
2. Sessions IA : `agents/sessions.blade.php` l. 109-112 : `.duree-chip { font-family:inherit; font-variant-numeric:tabular-nums; white-space:nowrap; }` (« ⧗ en cours » ne passe plus sur 2 lignes, et plus de police à chasse fixe pour une durée).
3. Menu : `layouts/app.blade.php` l. 343 et 396, `@if($ordresEnAttente > 0) … @endif` autour de la pastille.
4. État vide : `components/etat-vide.blade.php` l. 1 et 8, ajouter `'actionIcone' => 'bi-plus-lg'` et l'utiliser ; Ordres IA l. 55 : `action-icone="bi-arrow-right"`.
5. Tableau de bord l. 429 et 460 : `@if($t->site)<div …>{{ $t->site->nom }}</div>@endif`.
6. Tableau de bord PC : `.kpi-card` « Taux de complétion » en `grid-column: span 2` au-dessus de 900 px pour fermer le trou.
7. Rapport par projet : `rapports/projets/index.blade.php` l. 48, classe `ok` aussi quand `$etat === 'ok'` (barre verte), ou bleu nuit si l'on veut garder le vert pour 100 %.
8. Fiche projet : sous le titre du rapport, « Avancement au moment du rapport » quand `$r->avancement !== $fiche['avancement']`.
9. Onglets coupés (Historique, Profil) : masque de bord `mask-image: linear-gradient(90deg,#000 85%,transparent)` sur `.hist-tabs` et sur la barre d'onglets du Profil sous 640 px.
10. Historique : tri des groupes insensible à la casse (`sortBy(fn($g,$k) => mb_strtolower($libelle))`) ; « Chat X-RAY Pro » passe avant « CUMCCO ».
11. Rapport général : aligner les chiffres des cartes collaborateurs en bas (`display:flex; flex-direction:column;` + `margin-top:auto` sur la rangée des chiffres) ; la carte d'Audrey SANGO est décalée de 15 px.
12. Tests de non-régression : B1 (ordre des `data-label`) et B2 (format « 16 h 45 ») ne sont couverts par aucun test (`grep data-label tests/` vide).
13. PDF imprimé réel du Rapport général et d'une fiche projet : toujours à faire.

---

## 4. Pour atteindre 9/10

| # | Correction | Fichier(s) | Effort |
|---|---|---|---|
| 1 | N1 priorité en contour, sessions sur le jeton bleu | `partials/badge_priorite`, `sgt-systeme.css`, `agents/sessions` | 30 min |
| 2 | N2 couleur d'avatar unique par personne | `User.php`, `dashboard`, `taches/_card`, `taches/index`, `agents/taches`, `membres/index` | 40 min |
| 3 | N3 Tâches IA mobile + méta propre + libellés projet | `agents/taches`, `TachesAgentsController` | 30 min |
| 4 | N4 icônes du Profil | `profil/index` | 5 min |
| 5 | N5 bandeau Historique mobile + bouton accessible | `taches/archives` | 20 min |
| 6 | N6 violet en base + pastille Auto neutre | seeder, migration de données, `charte-graphique.css`, `dashboard` | 15 min |
| 7 | N7 à N9 | `sites/index`, `agents/rapports`, `notifications/index` | 20 min |

Total : environ 2 h 40. Note attendue après ces 7 points : **9,1/10, Excellent** (aucune page sous 8,8). Les 🟢 font passer à 9,4-9,5.

Contrôle de sortie : refaire les 72 captures, et ajouter une vérification simple par script : aucun `#7C3FBF` dans `users.agent_couleur`, aucun « 🤖 » dans le HTML rendu, et la même couleur d'avatar pour un même utilisateur sur toutes les pages.

---

## 5. Points forts confirmés

- **Plus aucune information fausse** : étiquettes, durées, pourcentages sont justes.
- **Une seule couleur d'action** (orange) sur les 18 pages, bleu nuit en secondaire : la règle est maintenant tenue.
- **Typographie unifiée** : Archivo + IBM Plex Sans partout, y compris la connexion ; aucune famille écrite en dur dans les vues.
- **Mobile maîtrisé** : formulaires sur une colonne, filtres en grille, Membres et fiche tâche lisibles, aucun débordement horizontal de page.
- **Fiche tâche et fiche projet SGT** : désormais au niveau 9.
- **Composants partagés** (`x-page-header`, `x-etat-vide`, partials de statut) : c'est ce qui a permis de corriger vite ; N1 et N2 doivent suivre le même principe (une source unique).

---

## 6. Méthode

- 72 PNG ouverts (18 pages × 4 formats) ; agrandissement ciblé du Profil (icônes) et lecture des pixels de la fiche tâche (étapes barrées : gris `#64748B`, pas de rouge, constat écarté).
- Causes vérifiées dans le code : `badge_priorite`, `badge_statut`, `SessionAgent.php`, `sgt-systeme.css`, `AgentAccountsSeeder.php`, `dashboard.blade.php` (l. 412, 429, 460, 479, 497), `taches/_card`, `agents/taches`, `agents/rapports`, `agents/sessions`, `profil/index`, `taches/archives`, `sites/index`, `notifications/index`, `components/etat-vide`, `layouts/app`.
- Aucun fichier du dépôt modifié en dehors de ce rapport.
