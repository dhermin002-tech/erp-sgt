# RAPPORT-PROJETS-001 — Rubrique Rapport par projet

**SGT** : tâche #390, sous-tâches #2079 à #2086
**Statut** : cadrage — en attente de la décision du manager
**Ouvert et inscrit le** : 30/11/2026
**Cible** : exécution le soir du 30/11/2026, mise en production sur accord du manager
**Coût** : 0 FCFA (SGT existant, VPS existant, abonnement Claude existant)

---

## 1. Besoin exprimé par le manager

Une rubrique « Rapport » qui, pour chaque projet :
1. résume les grandes lignes de ce qui a été exécuté ;
2. donne un niveau d'avancement pour chaque grand titre du projet ;
3. permet d'ouvrir le détail ;
4. contient les rapports détaillés des doyens (comme dans les sessions Claude) ;
5. liste les points d'attention et les notes ;
6. présente l'évolution de chaque projet dans le temps.

Les doyens sont impliqués dans la production et le contrôle du dispositif.

## 2. Existant vérifié dans le code

| Élément | Fichier | Constat |
|---|---|---|
| Page Rapport général | `app/Http/Controllers/PageRapportController.php`, `resources/views/rapports/index.blade.php` | Liste plate des tâches actives et terminées + taux par responsable. **Aucun regroupement par projet** |
| Rapports d'agents | `app/Http/Controllers/RapportsAgentsController.php` (`/agents/rapports`, manager) | Liste plate filtrable par projet. Types : session, sprint, bug, deploiement, audit, quotidien. **Aucun verdict ni score de doyen** |
| Colonne projet | `taches.projet` (40 car., indexée) | En place — base du regroupement |
| Avancement | `taches.progression` + sous-tâches | En place — base du calcul par grand titre |
| Revues des doyens | `REVIEW.md`, dossiers `controle/` de chaque dépôt | **Hors SGT** — invisibles dans l'application |
| Points d'attention, notes | — | **Absents** |

Conclusion : le SGT n'a pas cette rubrique. Il possède les données de base (tâches, projet, progression, rapports d'agents), mais ni vue par projet, ni revues des doyens, ni points d'attention.

## 3. Dispositif proposé

### Règle « grand titre » (à confirmer en S0)
- **Grand titre = une tâche SGT** du projet (ex. #390 RAPPORT-PROJETS-001) ; son détail = ses sous-tâches, commentaires, rapports.
- Avancement du grand titre = `progression` de la tâche (100 % si terminée).
- Avancement du projet = moyenne des grands titres, pondérée par la priorité (urgente 4, haute 3, normale 2, basse 1).

### Lot 1 — Base de données
| Table | Champs principaux |
|---|---|
| `revues_doyens` | projet, tache_id (facultatif), doyen_code, domaine, verdict (validé / corrections / refusé / favorable avec réserves…), score /100, points_validés, risques, corrections, contenu détaillé (markdown), décision du manager, date |
| `points_attention` | projet, tache_id, gravité (P0–P3), libellé, origine (doyen, agent, manager), statut (ouvert / levé), levé_le, levé_par |
| `notes_projet` | projet, tache_id, auteur, contenu, épinglée |

Soft deletes, FK explicites, index sur `projet`.

### Lot 2 — Pages
- **`/rapports/projets` — portefeuille** : une carte par projet : avancement global (barre), tâches terminées / en cours / en retard, dernier verdict de doyen et son score, nombre de points d'attention ouverts (P0 en rouge), date de dernière activité.
- **`/rapports/projets/{projet}` — fiche projet** :
  1. En-tête : synthèse (dernier rapport d'évolution), avancement global, tendance sur 30 jours ;
  2. Grands titres : une ligne par tâche avec barre d'avancement ; dépliée : sous-tâches cochées, commentaires, rapports d'agents liés, revues des doyens liées ;
  3. Revues des doyens : chronologie, verdict, score, rapport complet dépliable ;
  4. Points d'attention ouverts puis levés ;
  5. Notes ;
  6. Évolution : historique des rapports du soir (avancement jour par jour).
- Accès : manager — tout ; membre — seulement les projets où il a des tâches (`visiblePar`). À confirmer en S0.
- Charte SGT existante, lisible sur Android d'entrée de gamme, impression / PDF de la fiche projet.

### Lot 3 — Alimentation par les agents (MCP)
- `publier_revue_doyen` : chaque doyen dépose son verdict, son score et son rapport détaillé (repris de `/controle-doyens`).
- `signaler_point_attention` / `lever_point_attention`.
- `ajouter_note_projet`.
- **Rapport d'évolution du soir** : à l'heure choisie, Claude produit pour chaque projet actif une synthèse (fait ce jour, avancement, points d'attention, prochaine action), publiée en `rapports_agents` type `synthese` et visible dans la fiche projet.

### Lot 4 — Reprise de l'existant
Lecture des `REVIEW.md` et `controle/` de chaque projet (SGT, ERP Sup'ISTEM, portail, CCPE, TontineGA, assg.ga…) et versement des revues déjà rendues dans `revues_doyens`, pour que la rubrique ne démarre pas vide.

## 4. Implication des doyens

| Doyen | Rôle dans RAPPORT-PROJETS-001 | Moment |
|---|---|---|
| Expert-KT puis Le-Doyen-KT | Revue du cadrage (architecture, règle de calcul) — verdict | S1, avant le code |
| Le-Doyen-BD-KT | Modèle de données : tables `revues_doyens`, `points_attention`, `notes_projet`, index, FK, normalisation du champ `projet`, performance du portefeuille — score /100 ; puis contrôle des migrations avant production | S1 (avant L1) et contrôle après L1 |
| Le-Doyen-Design | Lisibilité du portefeuille et de la fiche projet | Contrôle après L2 |
| Expert-Cybersécurité-KT | G2 : cloisonnement par rôle (un membre ne voit pas les revues d'un autre projet), jetons MCP | Contrôle après L3 |
| Le-Doyen-Audit-Contrôle-KT | Recette et avis avant mise en production | Avant mise en production |
| Tous les doyens | Après livraison : déposent leurs revues de chaque projet par `publier_revue_doyen` | En continu |

Avis consultatifs ; la décision de mise en production appartient au manager.

## 5. Calendrier du 30/11 au soir

| Étape | Durée estimée |
|---|---|
| S0 décision manager + S1 revue Expert-KT / Le-Doyen-KT | 30 min |
| L1 base + tests | 1 h |
| L2 pages + tests | 1 h 30 |
| L3 outils MCP + rapport du soir | 1 h |
| Contrôle doyens + corrections | 45 min |
| Mise en production (sur accord) + premier rapport | 30 min |

L4 (reprise de l'existant) peut suivre le 01/12 sans bloquer la mise en ligne.

## 6. Décisions du manager (S0)

**30/11/2026** : mode **A COMPLET** retenu ; Le-Doyen-BD-KT ajouté aux doyens impliqués. Points 2 à 4 : propositions par défaut appliquées tant que le manager ne les modifie pas.

Décisions initialement soumises :

1. Mode de gouvernance : A complet (recommandé : nouveau module) ou B allégé.
2. Règle « grand titre » = tâche SGT, avancement pondéré par la priorité : oui / autre.
3. Visibilité : membres limités à leurs projets, revues des doyens réservées au manager : oui / non.
4. Heure du rapport d'évolution du soir (proposé : 21 h 00).

## 7. Risques

- Champ `projet` libre : variantes d'écriture (« SGT », « sgt », « erp_sgt ») → normalisation en L1 (liste des projets déduite et corrigée en aperçu avant écriture en production).
- 106 tâches en retard au 30/11 : le portefeuille les fera ressortir en rouge ; ce n'est pas un défaut du module.
- Rapport du soir dépendant du PC allumé si lancé depuis Claude Code local → le préparer côté VPS (commande planifiée) pour la partie chiffrée, Claude ajoutant la synthèse rédigée.
