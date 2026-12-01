# Verdict final design : SGT KayTech (DESIGN-3011, SGT #391)

**Contrôleur** : Le-Doyen-Design
**Date** : 01/12/2026
**Référence** : `CONTROLE_SORTIE_DESIGN.md` (8,9/10 Solide ; D1 à D5 demandés pour 9,2)
**Code contrôlé** : arbre de travail non commité (`git diff`, 21 fichiers, +108 / -44) au-dessus de `9e4fd3c`
**Sources** : 80 captures neuves (`scratchpad/apercu/png/`), HTML rendu (`scratchpad/apercu/html/`), diff du dépôt
**Méthode** : chaque correction vérifiée dans le diff **et** dans le HTML rendu ou la capture ; couleurs d'avatar relevées par script (`background:#xxxxxx … >INITIALES<`)

---

## 1. Suivi D1 à D5

| # | Demande | État | Preuve |
|---|---|---|---|
| D1 | Une personne, une couleur (3 vues restantes) | **Corrigé** | Diff : `$collabColors` / `$collabColorMap` supprimés (`taches/index`), `$kpiColors` supprimé (`rapports/index`), `couleur_avatar` + `mb_substr` (`taches/show`). Relevé HTML : **02-taches** HD `#CC5500` ×8, AS `#15885A` ×5, LM `#0E7490` ×2, DevAgent `#2563EB` en en-tête de groupe **et** sur les cartes, QA `#15885A`, Expert `#C97A0A` (en-tête = carte) ; **05-rapport-general** HD `#CC5500`, LM `#0E7490`, NO `#003366`, AS `#15885A`, JS `#8B0000` (identiques à **13-membres**) ; **03-tache** DevAgent `#2563EB`, QA `#15885A`, DesignUI `#CC5500` (identiques à 02). Plus de `#DC2626` ni `#BE185D`. Test `test_meme_couleur_d_avatar_dans_les_pages_taches_et_rapport` ajouté. |
| D2 | Actions des Sites sur mobile | **Corrigé** | `sites/index` en `sgt-table-enveloppe` + `sgt-table-cartes`, `data-label` sur chaque cellule. `15-sites-mobile-ecran.png` : une carte par site, Ville / Tâches actives / Statut / Actions, crayon et corbeille visibles sans défiler. |
| D3 | Titres `summary`, dates vides, sprints | **Partiel** | Corrigé : `.rp-section > summary > h2` dans la règle commune, triangle natif masqué, chevron (`07-…-pc-ecran` : « Fiche d'identité » en Archivo bleu nuit 0,95 rem, chevron à droite) ; `.pj-summary` sur « Nouveau sprint » et « Proposer un réajustement » (`07b` : titre bleu nuit, chevron, plus de triangle) ; `x-etat-vide` « Aucun sprint planifié » (`07b`) ; sprints : « Dates à planifier », « Réel » seulement si commencé. **Reste** : la Fiche d'identité affiche toujours « Début — · Cible — » (`rapports/projets/show.blade.php` l. 61 ; visible sur 07 et 08). Les libellés `.pj-form label` n'ont pas été alignés sur ceux du SGT (non bloquant, formulaire propre sur 07b). |
| D4 | Barre verte « Dans les temps » sur `/projets` | **Corrigé** | `projets/index.blade.php` l. 63 : `($s['avancement'] >= 100 \|\| $c['sante'] === 'ok')`. HTML 06 : `rp-barre ok` sur Pharmacie La Méridionale (66 %), YAMSSA (36 %), TEST (0 %). La page morte `rapports/projets/index.blade.php` n'a pas été supprimée (sans effet visible). |
| D5 | Un seul orange d'action | **Corrigé** | `sgt-systeme.css` (chargé en dernier, `layouts/app` l. 19) : `--kt-orange: #CC5500`, `--sgt-action` dégradé `#E0600F → #CC5500`, appliqué à `.btn-primary`, `.btn-kt-primary`, `.pj-btn.principal` avec `!important` (l'emporte sur `sgt-eclat.css` l. 61 par ordre de chargement). Graphique du tableau de bord `#CC5500`. Captures 02, 05, 06, 07, 07b, 11, 12 : « Filtrer », « Nouvelle tâche », « Nouveau projet », « Planifier le sprint » sur le même dégradé. 0 `#F47A1F` dans les 20 pages rendues. **Reste mineur** : l'état survol de `sgt-eclat.css` l. 66-68 (`#FF8C2F → #E0600F`, ombre `rgba(244,122,31,.5)`) n'est pas surchargé. |

**Bilan : 4 corrigés, 1 partiel (D3, un seul libellé restant).**

## 2. Suivi des finitions 🟢 annoncées

| Finition | État | Preuve |
|---|---|---|
| Initiales sur 2 lettres (Rapports IA, Sessions IA) | **Corrigé pour les humains, régression pour les agents** | 12 : « HD » `#CC5500`. Mais l'accesseur `User::initiales` donne aux agents les 2 premières lettres du nom : 11 affiche « PR », « DE », « LE », « AU », « EX », « QA » alors que Tâches et la fiche tâche écrivent « D », « Q », « L », « A », « E » pour les mêmes agents ; DevAgent **et** DesignUI deviennent tous deux « DE ». Voir R1. |
| Point de session en couleur du jeton | **Corrigé** | `color:currentColor` ; 12 : point bleu dans la pastille bleue « En cours ». (La carte active garde l'icône processeur devant un humain : D6 non annoncé, reste en 🟢.) |
| Avatars ronds sur Membres | **Corrigé** | `membres/index` l. 92 `border-radius:50%`. |
| Indicateurs de la fiche projet en `auto-fit` | **Corrigé** | `_styles` l. 58 ; 07 : les 5 indicateurs occupent toute la largeur, « Sans activité > 30 j » sur une ligne. |

## 3. Régressions

Une seule, mineure : **R1** (initiales des agents, ci-dessus). Aucune autre : pas de débordement, pas de couleur hors palette, pas de bouton cassé ; le passage de Sites en cartes conserve le tableau sur PC (15-pc).

---

## 4. Notes par page

| # | Page | Sortie | Final | Commentaire |
|---|---|---|---|---|
| 00 | Connexion | 9,2 | **9,2** | — |
| 01 | Tableau de bord | 9,2 | **9,2** | Graphique orange aligné |
| 02 | Tâches | 8,8 | **9,2** | En-têtes de groupe = cartes |
| 03 | Fiche tâche | 9,0 | **9,2** | Responsables à leur couleur |
| 04 | Historique | 9,1 | **9,2** | Filtrer sur le dégradé unique |
| 05 | Rapport général | 8,8 | **9,1** | Couleurs justes ; carte d'Audrey toujours décalée (D13) |
| 06 | Projets | 8,4 | **8,7** | Barres vertes justes ; « Aucun sprint en cours » / « Échéance non fixée » répétés, « Reclasser » en double (D8) |
| 07 | Fiche ERP Sup'ISTEM | 8,5 | **8,9** | Titre et indicateurs dans le système ; « Début — · Cible — » |
| 07b | Sprints | 8,2 | **8,9** | Summary, état vide et bouton dans le système |
| 07c | Tâches du projet | 8,8 | **8,8** | — |
| 08 | Fiche SGT | 8,6 | **8,9** | Même « Début — · Cible — » |
| 09 | Ordres IA | 9,3 | **9,3** | — |
| 10 | Tâches IA | 9,2 | **9,2** | — |
| 11 | Rapports IA | 9,2 | **9,1** | Initiales d'agents différentes du reste (R1) |
| 12 | Sessions IA | 9,0 | **9,1** | Point corrigé ; icône processeur devant un humain (D6) |
| 13 | Membres | 9,1 | **9,2** | Avatars ronds |
| 14 | Profil | 9,1 | **9,1** | — |
| 15 | Sites | 8,6 | **9,2** | Cartes mobiles, actions visibles |
| 16 | Notifications | 9,2 | **9,2** | — |
| 17 | Nouvelle tâche | 8,9 | **8,9** | — |

Moyenne système (20 pages) : **9,08**. Aucune page sous 8,7.

## Note système finale : **9,1/10**

## Verdict : **EXCELLENT** (au seuil, avec 3 réserves mineures)

Aucun bloquant. Les trois défauts de système relevés depuis le 30/11 sont résolus à la source : une personne garde sa couleur sur toutes les pages (prouvé par relevé), un seul orange d'action, les blocs dépliables des pages Projets suivent les titres du système. Le mobile des Sites est enfin utilisable. Il reste trois corrections mineures, ce qui correspond à la limite de la grille pour « Excellent ». La note visée de 9,2 n'est pas atteinte à cause de R1 et du libellé de dates de la Fiche d'identité.

---

## 5. Défauts restants

### 🔴 Bloquants
Aucun.

### 🟡 Mineurs (pour 9,2)

**R1. Initiales des agents différentes selon la page** (régression introduite par cette passe)
`app/Models/User.php` l. 96-105 (`getInitialesAttribute`) : pour un agent (`prenom` vide), l'accesseur prend les 2 premières lettres du nom (« DE » pour DevAgent et pour DesignUI). Aligner sur la règle de `taches/index.blade.php` l. 11 (« D ») :
```php
$initiales = mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1);
return mb_strtoupper($initiales !== '' ? $initiales : mb_substr((string) $this->agent_code ?: '?', 0, 1));
```
puis remplacer la closure `$initiales` de `taches/index.blade.php` l. 11 et les calculs en ligne de `taches/index` (en-tête de groupe), `taches/show` l. 276 et `rapports/index` l. 228 par `$r->initiales` : une seule source. Ajouter au test `assertSame('D', $agentDevAgent->initiales)`.

**R2. « Début — · Cible — » sur la Fiche d'identité** (reste de D3)
`resources/views/rapports/projets/show.blade.php` l. 61 :
```blade
<dt>Dates</dt><dd style="margin:0">
@if($projetModele->date_debut || $projetModele->date_cible)
  Début {{ $projetModele->date_debut?->format('d/m/Y') ?? '…' }} · Cible {{ $projetModele->date_cible?->format('d/m/Y') ?? '…' }}
@else
  <span class="rp-meta">Dates à planifier</span>
@endif
@if($projetModele->date_livraison) · Livré le {{ $projetModele->date_livraison->format('d/m/Y') }}@endif</dd>
```
(même formule que les sprints).

**R3. Survol des boutons sur l'ancien orange** (reste de D5)
`public/sgt-systeme.css`, après la règle D5 :
```css
.btn-primary:hover, .btn-kt-primary:hover { background: linear-gradient(135deg,#CC5500,#B34A00) !important; box-shadow: 0 4px 14px rgba(204,85,0,.35) !important; }
```

### 🟢 Finitions (de 9,2 à 9,4), inchangées depuis le contrôle de sortie
- D6 `agents/sessions.blade.php` l. 150-152 : carte active sur les jetons `--st-progress`, icône `bi-person` pour un humain.
- D8 `projets/index.blade.php` : masquer « Aucun sprint en cours » / « Échéance non fixée » quand rien n'est saisi ; retirer « Reclasser » du bandeau.
- D13 Rapport général : chiffres des cartes alignés en bas (`.kpi-stats { margin-top:auto }`).
- `.pj-form label` : petites capitales 0,72 rem comme « Nouvelle tâche ».
- Supprimer `resources/views/rapports/projets/index.blade.php` (page redirigée, plus servie).
- Le nouveau test vérifie la présence de la couleur dans la page, pas son association aux initiales : renforcer par `assertMatchesRegularExpression('/background:'.preg_quote($couleur).'[^>]*>\s*AS\s*</', $html)`.
- D15 : PDF imprimé réel toujours à faire.

---

## 6. Méthode

- Diff complet relu (21 fichiers).
- Relevé des couleurs par initiales dans `02-taches`, `03-tache`, `05-rapport-general`, `01`, `11`, `12`, `13`.
- `rp-barre ok` relevé dans `06-projets.html` ; `summary`, dates et état vide relevés dans 07, 07b, 08.
- Ordre de chargement des feuilles vérifié (`layouts/app` l. 14-19).
- Captures examinées : 02, 05, 06, 07, 07b, 11, 12 (PC) et 15 (mobile).
- Aucun fichier du dépôt modifié en dehors de ce rapport.
