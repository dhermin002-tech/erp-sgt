# CP-A1 — Matrice des 35 outils MCP

Routes sous /api/v1, avec authentification Sanctum. Le jeton de service porte exclusivement mcp:read et mcp:write. Abréviations des middleware ability de Laravel.

| Abréviation | Capacités acceptées par la route |
|---|---|
| L | mcp:read, mcp:write, mobile, taches:read |
| E | mcp:write, mobile, taches:update |
| O | mcp:write, mobile |
| P | mcp:write, mobile, rapports:create |
| S | mcp:write, mobile, sessions:manage |
| A | Authentification seule, référentiel en lecture |
| C | mcp:write, mobile, taches:create |
| D | mcp:write, mobile, taches:delete |

Les libellés des jeux de données sont les noms des outils. « Lecture » désigne le test test_lecture_mcp_conserve_le_contenu_accessible_au_manager. « Écriture » désigne test_ecriture_mcp_conserve_le_parcours. Les résultats sont les statuts attendus.

| Outil | Méthode et route | Ability | Autorisation serveur et résultat attendu | Test |
|---|---|---|---|---|
| lister_taches | GET /taches | L | Portée visiblePar étendue au compte de service, 200 | Lecture |
| creer_tache | POST /taches, GET /agents si résolution de codes | C, A | Projet admis, auteur courant, 201 | Écriture |
| changer_statut | PATCH /taches/{tache}/statut | E | Garde provisoire et responsable IA requis pour terminer, 200 | Écriture |
| supprimer_tache | DELETE /taches/{tache} | D | Orchestration et GardeCloture, 200 pour une tâche ordinaire | Écriture |
| kpis_dashboard | GET /dashboard/kpis | L | Portée des tâches visibles, 200 | Lecture |
| lister_membres | GET /membres | A | Référentiel humain, 200 | Lecture |
| lister_agents | GET /agents | A | Référentiel IA, 200 | Lecture |
| lister_sites | GET /sites | A | Sites actifs, 200 | Lecture |
| creer_sous_tache | POST /taches/{tache}/sous-taches | E | canAccessTache, 201 | Écriture |
| lister_sous_taches | GET /taches/{tache}/sous-taches | L | Accès à la tâche par TacheApiController, 200 | Lecture |
| toggle_sous_tache | PATCH /sous-taches/{sousTache}/toggle | E | canAccessTache, calcul de progression, 200 | Écriture |
| maj_progression | PATCH /taches/{tache}/progression | E | Accès à la tâche, progression seule, 200 | Écriture |
| session_start | POST /sessions/start | S | Session du compte courant, 201 | Écriture |
| session_end | POST /sessions/end | S | Session active de ce compte, 200 | Écriture |
| publier_rapport | POST /rapports-agents | P | mcp:write et auteur courant, 201 | Écriture |
| modifier_tache | PATCH /taches/{tache}, GET /agents si résolution de codes | E, A | Responsables antérieurs au changement, GardeCloture, 200 | Écriture |
| lister_ordres | GET /ordres-ia | L | Lecture des ordres sur tâches visibles, 200 | Lecture |
| prendre_ordre | POST /ordres-ia/{ordre}/prendre | O | Agent autorisé sur tâche et cible, 200 | Écriture |
| rendre_compte | POST /ordres-ia/{ordre}/rendre-compte | O | Prise par le même compte et la même session, 200 | Écriture |
| emettre_ordre | POST /ordres-ia | O | Orchestration dans contrôleur et service, 201 | Écriture |
| lister_commentaires | GET /taches/{tache}/commentaires | L | canAccessTache, 200 | Lecture |
| commenter_tache | POST /taches/{tache}/commentaires | E | canAccessTache et auteur courant, 201 | Écriture |
| analyse_taches | GET /analyse/synthese | L | Visibilité des responsables étendue au compte de service, 200 | Lecture |
| detail_tache | GET /taches/{tache} | L | Accès par TacheApiController, 200 | Lecture |
| rapport_projets | GET /projets | L | Portefeuille et revues visibles, 200 | Lecture |
| rapport_projet | GET /projets/{code} | L | Projet visible, accès aux revues, 200 | Lecture |
| publier_revue_doyen | POST /projets/{code}/revues | P | Rédacteur autorisé, auteur courant, 201 | Écriture |
| signaler_point_attention | POST /projets/{code}/points-attention | P | Rédacteur autorisé, auteur courant, 201 | Écriture |
| lever_point_attention | PATCH /points-attention/{point}/lever | P | Rédacteur et point ouvert, 200 | Écriture |
| ajouter_note_projet | POST /projets/{code}/notes | P | Rédacteur autorisé, épinglage manager conservé, 201 | Écriture |
| lister_projets | GET /projets/ouverts | L | Portée du projet et filtre de rattachement, 200 | Lecture |
| lister_sprints | GET /projets/{code}/sprints | L | Projet visible et évaluations autorisées, 200 | Lecture |
| lister_reajustements | GET /projets/{code}/reajustements | L | Projet visible, budget réservé au manager, 200 | Lecture |
| proposer_plan | POST /projets/{code}/plan | mcp:write | Compte agent ou manager, approbation web séparée, 201 | Écriture |
| proposer_reajustement | POST /projets/{code}/reajustements | O | Compte agent autorisé, budget de proposition réservé au manager, 201 | Écriture |
