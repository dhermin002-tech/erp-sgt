# Contrôle design de fin de sprint : SGT KayTech

**Contrôleur** : Le-Doyen-Design
**Date** : 30/11/2026
**Périmètre** : 14 pages de production (sgt.kaytechnologie.online), compte manager, PC 1440 px et mobile 390 px
**Sources** : captures HTML réelles du 30/11/2026 (`scratchpad/design/captures-sgt/*.html`) et PNG fournis, plus les vues `resources/views/**` et `public/*.css` pour remonter aux causes

---

## 0. Note préalable sur les captures mobiles

Les PNG `*-mobile.png` fournis **ne montrent pas un vrai écran de 390 px**. Chrome sans interface sous Windows impose une largeur minimale de fenêtre : la mise en page a été calculée sur **572 px**, puis l'image a été coupée à 390 px. Mesuré avec `innerWidth = 572` sur une page témoin. C'est pourquoi toutes les pages semblaient déborder à droite : la colonne droite des indicateurs, le formulaire de connexion et l'en-tête apparaissaient coupés.

J'ai refait les rendus avec une **émulation exacte de 390 px** (`Emulation.setDeviceMetricsOverride`, mobile) à partir des mêmes fichiers HTML de production. Résultat : `scrollWidth = 390` sur les 14 pages, donc **aucun débordement horizontal au niveau de la page**. Les éléments plus larges que l'écran sont tous dans des zones qui défilent seules (tableaux, onglets, pastilles). Mes rendus sont dans `scratchpad/verif/*-m390.png`. **Le jugement mobile ci-dessous repose sur ces rendus corrigés.**

Autres effets de la capture, **non comptés comme défauts** :
- les graphiques du tableau de bord et l'histogramme d'évolution restent vides (Chart.js et les données arrivent après le chargement) ;
- les cartes de tâches n'apparaissent pas sur `02-taches-pc.png` (animation d'apparition au défilement). Elles s'affichent normalement quand on fait défiler la page dans le rendu refait (`02-taches-1440.png`).

---

## 1. Notes par page

| # | Page | PC | Mobile | Note /10 | Constat principal |
|---|---|---|---|---|---|
| 00 | Connexion | ✓ | ✓ | **8,5** | Belle page, conforme à la charte ; sous-titre gris clair trop pâle |
| 01 | Tableau de bord | ✓ | ✓ | **7,5** | Date en anglais ; 7 indicateurs empilés un par ligne sur mobile |
| 02 | Tâches | ✓ | ✓ | **6** | 🔴 Pagination sans style (liste à puces brute) ; compteurs qui se contredisent |
| 03 | Fiche tâche | ✓ | ✓ | **7,5** | « 1 hour ago » en anglais ; sous-tâches barrées peu lisibles ; statut relégué en bas sur mobile |
| 04 | Historique | ✓ | ✓ | **7** | Noms de projets en double ; sur mobile, nom du projet et pastilles se chevauchent |
| 05 | Rapport général | ✓ | ✓ | **6,5** | Mobile : statut et progression cachés à droite du tableau ; page de 27 000 px |
| 06 | Rapport par projet | ✓ | ✓ | **8** | Bonne grille ; 24 projets sur 31 en rouge sans synthèse ni filtre |
| 07 | Fiche projet ERP Sup'ISTEM | ✓ | ✓ | **6** | 🔴 Markdown affiché brut (`**`, `###`) ; bloc de texte massif |
| 08 | Fiche projet SGT | ✓ | ✓ | **6,5** | 🔴 Même défaut Markdown ; reste de la page propre |
| 09 | Ordres IA | ✓ | ✓ | **5** | Page hors du système de design : titre, filtres et bouton différents ; état vide pauvre |
| 10 | Tâches IA | ✓ | ✓ | **6,5** | Thème violet hors charte ; titres coupés à environ 15 caractères sur mobile |
| 11 | Rapports IA | ✓ | ✓ | **5,5** | 🔴 Pagination brute ; sur mobile la colonne Titre est hors écran ; date en anglais |
| 12 | Membres | ✓ | ✓ | **7** | 3e style d'en-tête ; noms sur 4 à 5 lignes dans le tableau mobile |
| 13 | Profil | ✓ | ✓ | **6** | 🔴 Bloc « Applications connectées » sans style (boutons du navigateur) ; « June 2026 » |

**Moyenne arithmétique : 7,1. Note système retenue : 6,8/10.** Je retire 0,3 point parce que trois défauts visibles (pagination, Markdown, bloc profil) se répètent d'une page à l'autre et donnent une impression de produit inachevé.

**Verdict : FRAGILE.** Le socle est bon : charte respectée, barre latérale, bandeaux, cartes et pastilles de qualité professionnelle. Mais des blocs restent sans style sur 5 pages, et deux sous-systèmes visuels coexistent (orange/bleu et violet « IA »).

---

## 2. Constats priorisés

### 🔴 Bloquants (visibles par tout utilisateur, à corriger avant de présenter le produit)

1. **Pagination affichée en liste à puces brute** (`‹ 1 2 3 … 11 ›` en lien bleu souligné) sur Tâches et Rapports IA, et probablement aussi sur Sessions IA, Sites et Notifications.
   - Cause : `links('pagination::bootstrap-4')` alors qu'**aucune feuille de style Bootstrap n'est chargée** et qu'aucune règle `.pagination`, `.page-item` ou `.page-link` n'existe dans `public/*.css`. C'est l'erreur ERR-PHP-003 du catalogue.
   - Fichiers : `taches/index.blade.php:530`, `agents/rapports.blade.php:305`, `agents/sessions.blade.php:301`, `sites/index.blade.php:161`, `notifications/index.blade.php:46`.
   - Correction : ajouter dans `charte-graphique.css` un bloc `.pagination{display:flex;gap:.3rem;list-style:none;padding:0;flex-wrap:wrap;justify-content:center} .page-link{min-width:36px;height:36px;…border-radius:8px} .page-item.active .page-link{background:#003366;color:#fff} .page-item.disabled{opacity:.4}`. Autre solution : une vue `resources/views/vendor/pagination/sgt.blade.php` utilisée partout. Sur mobile, prévoir une version courte (« Précédent · page 2/11 · Suivant »).

2. **Le Markdown s'affiche brut dans les fiches projet** (« Dernier rapport d'évolution », rapports détaillés, notes, revues). On voit `**Avancement**` et `### Grands titres terminés`.
   - Fichier : `rapports/projets/show.blade.php` lignes 47, 120, 184, 229 et 239 (`<pre class="rp-md">{{ $…->contenu }}</pre>`).
   - Correction : `{!! Str::markdown($x->contenu, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}` dans une `<div class="rp-md">`, avec des styles pour `h3`, `ul` et `strong`. Faire valider l'échappement par expert-cybersecurite-kt (XSS).

3. **Bloc « Applications connectées » sans style sur la page Profil** : titre en police système, boutons « Révoquer » gris du navigateur, aucune carte autour.
   - Cause : classes Bootstrap (`h5`, `d-flex`, `btn btn-sm btn-outline-danger`) sans Bootstrap chargé. Fichier : `profil/index.blade.php:361-373`.
   - Correction : utiliser la carte du profil (`.profil-card` ou équivalent) et un bouton danger de la charte. Ajouter aussi le nom du client, la date de connexion et une confirmation avant de révoquer.

### 🟡 Importants (à corriger dans le sprint suivant)

4. **Dates et durées en anglais** dans une interface en français : « Monday 30 November 2026 », « 1 hour ago », « 56 minutes ago », « 30 November 2026 », « Membre depuis June 2026 ».
   - Cause : `config/app.php` vaut `'locale' => env('APP_LOCALE','en')`. Le menu FR/EN montre **EN actif** pour le manager, alors que les textes de l'interface sont écrits en dur en français.
   - Correction : `APP_LOCALE=fr` en production, `Carbon::setLocale('fr')` dans `AppServiceProvider`, et repasser le manager en `fr`. Tant que l'interface n'est pas traduite, **masquer le bouton EN** : il promet une traduction qui n'existe pas.

5. **Trois styles d'en-tête de page coexistent** :
   - bandeau bleu dégradé (Tableau de bord, Tâches, Historique, Rapports) ;
   - bandeau violet (Tâches IA, Rapports IA) ;
   - titre seul sans bandeau (Ordres IA en `h1` de 2,2 rem, Membres avec icône orange).
   - Correction : un seul composant partiel `partials/page-header.blade.php` (titre, sous-titre, action) pour toutes les pages. L'appartenance à la famille « IA » se signale par une pastille ou une icône, pas par une autre couleur de fond.

6. **Sous-thème violet « IA » hors charte** : élément actif de la barre latérale, boutons Filtrer, bandeaux, bouton « Nouvel agent IA ». Deux couleurs d'accent (orange #CC5500 et violet #7c3aed) brouillent la marque et le sens de l'élément actif.
   - Correction : garder l'orange pour tout élément actif et toute action principale. Réserver le violet à une petite pastille « IA » à côté du nom d'un agent.

7. **La page Ordres IA est hors système** : libellés noirs en gras au lieu des petites capitales grises, listes déroulantes en bleu gras, bouton bleu marine au lieu d'orange, état vide en une phrase sans icône ni action.
   - Fichiers : `ordres-ia/index.blade.php`, `ordres-ia/styles.blade.php`.
   - Correction : reprendre la carte de filtres de Tâches et un état vide standard (icône, phrase, bouton « Émettre un ordre »).

8. **Tableaux larges sur mobile** : sur Rapport général (920 px de large) et Rapports IA (1 020 px), les colonnes utiles (Statut, Progression, Titre, Voir) sont hors écran. Le lecteur ne voit que Agent et Projet. Sur Membres, les noms passent sur 4 à 5 lignes.
   - Correction : sous 640 px, transformer chaque ligne en carte (titre en premier, puis pastille de statut, barre de progression, responsable). Au minimum, ajouter `overscroll-behavior-x:contain`, une ombre de bord pour signaler le défilement et une première colonne fixe.

9. **Liste Tâches IA sur mobile** : titres coupés à environ 15 caractères (« [ERP-SUP] ANBG-003 : fr… »), donc illisibles ; en-tête d'agent écrasé (nom sur 3 lignes, code sur 3 lignes). Correction : titre sur 2 lignes (`-webkit-line-clamp:2`), pastilles en dessous ; code de l'agent masqué sous 480 px.

10. **Compteurs qui se contredisent** :
    - Tâches : « 154 tâche(s) en cours » dans le bandeau, mais « Tout 15 » dans l'onglet, alors que le tableau de bord affiche 47 tâches actives ;
    - Tâches IA : « 68 en cours » dans le bandeau, mais l'indicateur « En cours » affiche 27.
    - Correction : un seul vocabulaire (actives = non terminées ; en cours = statut « En cours ») et un libellé exact pour l'onglet (« 15 sur cette page »).

11. **Historique : référentiel de projets en double** (ERP ASSG et ERP-ASSG, ERP SUP et ERP-SUP, CHAT-XRAY et CHAT_XRAY_PRO, MONESPACE et MonEspaceSup, ASSG.GA et assg_ga). Visuellement, cela ressemble à une liste mal tenue. Sur mobile, « (Sans projet) » est recouvert par sa pastille et « KAYTECH » est coupé en « KAYTE ».
    - Correction : fusionner les codes par une migration de données (avec db-agent), puis ajouter `min-width:0; flex:1` sur le nom et `flex-wrap:wrap` sur les pastilles.

12. **Rapport par projet : « EN RETARD » partout** (24 sur 31) sans synthèse. Le rouge ne guide plus l'œil.
    - Correction : bandeau de synthèse en tête (« 24 en retard · 6 dans les temps · 1 à surveiller ») cliquable comme filtre, et tri par gravité déjà côté serveur. Ajouter une ligne d'explication du pourcentage pondéré : on lit « 93 % » pour « 1/2 terminés », ce qui surprend.

13. **Fiche projet : bloc « Dernier rapport d'évolution » de 650 px** avant les grands titres. Correction : le replier à 6 lignes avec « Lire la suite », comme sur la fiche tâche. Sur mobile, mettre le pourcentage et le chevron sous le titre du grand titre, pas à côté : aujourd'hui le titre ne dispose que d'environ 45 % de la largeur.

14. **Tableau de bord mobile** : 7 indicateurs empilés un par ligne, soit environ 900 px de défilement avant le premier contenu utile. Correction : grille de 2 colonnes sous 640 px (`grid-template-columns:repeat(2,1fr)`), avec « En retard » mis en avant sur toute la largeur.

### 🟢 Améliorations de finition

15. Émojis mêlés aux icônes Bootstrap Icons (📁 Historique, ✍ créateur, 🗒 Tout, 👥 Équipe, 🤖) : rendu variable selon Android. Remplacer par des `bi-*`.
16. Libellés sans accents : « Developpeur », « Synthese », « Jean Batiste » (nom saisi). Corriger dans les constantes de rôle et de type.
17. Fiche tâche : les sous-tâches terminées sont barrées en gris clair (contraste d'environ 2,5:1). Utiliser du gris #64748b barré avec la coche verte.
18. Fiche tâche mobile : faire remonter le sélecteur de statut juste sous le titre. C'est l'action la plus fréquente du manager.
19. Rapports IA : colonne Statut toujours à « Info », donc sans information : la retirer ou la remplacer par la gravité. Afficher le nom de l'agent (« Le Doyen KT ») plutôt que son code (`le-doyen-kt`).
20. Couleurs des barres de progression attribuées par personne (Rapport général) : Junior est à 100 % avec une barre **rouge**. Utiliser une seule couleur de progression, ou vert à 100 %.
21. Connexion : sous-titre « Entrez vos identifiants… » et pied de carte en gris trop pâle (environ 3:1). Les foncer à #64748b.
22. Barre supérieure : le libellé « Dir. A » n'a pas de sens pour un utilisateur. Écrire « Thème » ou mettre une icône avec info-bulle.
23. Impression des rapports : non vérifiable sur des captures d'écran. À contrôler sur PDF réel, notamment que le bandeau dégradé passe avec `print-color-adjust:exact` et que les blocs repliés s'ouvrent à l'impression (leçon du 30/11).

---

## 3. Points forts à conserver

- La charte est respectée sur la plus grande partie du système : bleu #003366 pour la barre latérale, orange #CC5500 pour l'actif et les actions, fond clair, Syne et DM Sans.
- La page de connexion est le meilleur écran : en deux panneaux, avec logo sur badge blanc (ERR-CSS-003 respectée) et une version mobile bien recomposée.
- Les cartes de projet du Rapport par projet sont nettes : statut écrit en plus de la couleur, pourcentage en gros, dernière activité affichée.
- La fiche tâche est bien structurée sur PC : en-tête de la tâche, sous-tâches avec progression, colonne d'informations.
- Aucun débordement horizontal au niveau de la page à 390 px, et le menu mobile fonctionne.

---

## 4. Plan d'amélioration en 3 lots

### Lot 1 : propreté visible (environ 1 jour, à faire avant toute démonstration)
- Styler la pagination pour les 5 vues, avec une version courte sur mobile (constat 1).
- Rendre le Markdown des fiches projet de façon sûre (constat 2).
- Refaire le bloc « Applications connectées » (constat 3).
- Passer l'application en français (`APP_LOCALE=fr`, Carbon en `fr`) et masquer le bouton EN (constat 4).
- Corriger les accents des libellés (constat 16).

### Lot 2 : un seul système (2 à 3 jours)
- Créer un composant partiel d'en-tête de page, appliqué aux 14 pages (constat 5).
- Supprimer le thème violet au profit de l'orange et d'une pastille « IA » (constat 6).
- Remettre Ordres IA dans le système et créer un composant d'état vide standard (constats 7 et 15).
- Harmoniser le vocabulaire des compteurs (constat 10).

### Lot 3 : lecture mobile et décision (3 jours)
- Afficher les tableaux en cartes sous 640 px : Rapport général, Rapports IA, Membres (constat 8).
- Titres sur 2 lignes dans Tâches IA ; grille de 2 colonnes pour les indicateurs du tableau de bord (constats 9 et 14).
- Ajouter une synthèse filtrable au Rapport par projet et replier le rapport d'évolution (constats 12 et 13).
- Nettoyer le référentiel des projets (constat 11, avec db-agent).
- Contrôle final : vrais rendus à 390, 1280 et 1440 px, plus un PDF imprimé des rapports (constat 23).

Note visée après les lots 1 et 2 : **8/10 (Solide)**. Après le lot 3 : **8,5 à 9/10**.

---

## 5. Méthode et traçabilité

- 28 PNG fournis examinés.
- 14 pages refaites à 390 px en émulation exacte, et Tâches refaite à 1440 px avec défilement, dans `scratchpad/verif/`.
- Causes vérifiées dans le code : `taches/index.blade.php`, `agents/rapports.blade.php`, `rapports/projets/show.blade.php`, `profil/index.blade.php`, `ordres-ia/index.blade.php`, `config/app.php`, `app/Http/Middleware/SetLocale.php` et `public/*.css` (aucune règle de pagination).
- Aucun fichier du dépôt n'a été modifié en dehors de ce rapport.
