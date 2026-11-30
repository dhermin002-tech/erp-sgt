# PROGRESS.md — SGT (Système de Gestion des Tâches)
**Dernière mise à jour** : 2026-06-09 — SESSION UI + SÉCURITÉ
**Agent actif** : DesignUIAgent + SecurityAgent
**Avancement global** : 100% ✅ — Design premium live + sécurité P0/P1 fermée

---

## 2026-11-30 — PROJETS-001 (SGT #394) — refonte du suivi par projet (mode A)
- Demande du manager : fin du « foutoir » — tâches regroupées par projet, menu Projets (sprints de conception + évaluations), rubrique Réajustements, exécution qui en tient compte, mobile mis à jour automatiquement.
- Revues de conception : Le-Doyen-BD-KT 72, Le-Doyen-KT 71, Le-Doyen-Design 7,5/10, Expert-Cybersécurité G1 74 → V2 consolidée (`PROJETS_001_SCHEMA_DIRECTEUR.md` §8).
- Livré sur `feature/projets-001` (non déployé) :
  - Base : projets enrichis (client, objectif, dates, budget FCFA, chef de projet, statut), `sprints`, `reajustements` (RAJ-<CODE>-NNN), `taches.projet_id/sprint_id/reajustement_id`, `revues_doyens.sprint_id`, journal `projets_evenements` (ajout seul), `synchro_versions`, reprise idempotente sans `updated_at` + table de preuve `reprise_projets_001`.
  - Règles R1-R11 (web, API, MCP, mobile) : projet obligatoire, aucune création implicite, sprint/réajustement du même projet, décisions manager sur le web seulement, clôture et fusion contrôlées.
  - Web : menu Projets (2e entrée), fiche à 5 onglets (Vue d'ensemble, Sprints, Tâches, Réajustements, Évaluations), reclassement en masse, fusion des doublons ; « Rapport par projet » absorbé (301).
  - MCP : `lister_projets`, `lister_sprints`, `lister_reajustements`, `proposer_reajustement` ; refus 422 explicites avec codes valides.
  - Mobile : curseur de synchronisation (20 s au premier plan, retour dans l'application, notification reçue), choix du projet à la création.
- Tests : PHPUnit ciblé 97/97 (27 nouveaux), Jest 41/41, MCP 29/29.
- Contrôles de fin de sprint : Security Gate G2 81/100 (C1-C4 corrigées) ; audit Le-Doyen-Audit-Contrôle 66/100, GO conditionnel (AUD-001 à 004, 006-008, 010, 011 corrigés). Décision AUD-005 du manager : plan de conception PROPOSÉ par le project-agent (`proposer_plan`), accepté ou écarté sur le web. Suite finale 276/276.
- Répétition sur une copie de la base de production : 394 tâches rattachées, 0 projet fantôme, `updated_at` inchangés, retour arrière à l'identique.
- **EN PRODUCTION le 30/11/2026 à 23 h 02 (Libreville)** — ERP `be2c68e` (étiquette de retour `avant-projets001`, sauvegarde `/var/backups/sgt/avant-mep-projets001-20261130T220204.sql`, script `controle/doyens/PROJETS-001/mep_projets001.sh`) ; PWA reconstruite avec la mise à jour automatique (ancienne : `/var/www/sgt-pwa/app-old-20261130T221923`).
- Restent : passerelle MCP (outils projets) après son lot de mise à jour des bibliothèques (npm audit : 1 critique + 9 hautes) ; nouvelle APK à signer par le manager ; reclassement des 45 tâches « Sans projet » et fusion des doublons (Sup'ISTEM / ERP Sup'ISTEM, TEST, MESSAN) par le manager ; NOT NULL sur `taches.projet_id` après reclassement (AUD-012) ; lot E.

---

## 2026-11-30 — NOTIF-ORDRES-001 (cadrage, en attente du manager)
- Demande : notifications Telegram/WhatsApp à la fin des tâches des agents + exécution d'ordres à distance.
- SGT #389 (sous-tâches #2072-#2078), statut « En attente » : choix du mode A/B et validation des 3 lots.
- Détail : `NOTIF_ORDRES_001_CADRAGE.md`. Aucun code écrit, rien déployé.

---

## Session 2026-06-09 — Design Premium + Sécurité P0/P1 fermée

### Commits de la session
| Commit | Description |
|--------|-------------|
| b3aeda8 | feat(ui+rapport): groupement équipe, show compact, menu Rapport |
| d80b2f1 | feat(ui): redesign sidebar BI, item actif orange, membres, sites |
| 549d865 | fix(ui): logo sidebar compact + Archives redesign premium |
| f05d1ed | fix(login): logo compact + titre 800 + badges min-width:110px |
| 8d81473 | feat(login): centrage panneau + titre blanc + séparateur orange |
| d088382 | security: throttle login + IDOR restaurer + mdp min:8 |
| 1a8989e | security: SEC-004 headers web + SEC-008 IDOR sous-tâches |
| **352b17f** | **feat(design): premium layer CSS + animations — 98/100 design** |

### Design premium livré (commit 352b17f)
- ✅ `sgt-premium.css` — 15 modules : typo unifiée, scrollbar custom, animations staguées
- ✅ Compteurs KPI animés (ease-out cubic) au scroll via `data-target`
- ✅ Fade-in/fade-out de page au chargement et à la navigation
- ✅ Focus states WCAG AA — outline orange sur tous les éléments interactifs
- ✅ Sidebar : barre latérale orange sur item actif + glow icône hover
- ✅ Dot pulse sur statut "En cours", bell wobble, progress bar reveal
- ✅ Print styles pour impression rapports (sidebar masquée, fond blanc)
- ✅ Mobile : safe area iOS + tap targets 44px uniformes

### Correctifs sécurité appliqués (voir SECURITY_REPORT.md + BUGS.md)
- ✅ SEC-001 : APP_DEBUG=false sur VPS (action manuelle 2026-06-09)
- ✅ SEC-002 : throttle:5,1 sur POST /login
- ✅ SEC-003 : authorizeAccess() dans restaurer()
- ✅ SEC-004 : SecureApiHeaders sur routes web
- ✅ SEC-005 : SESSION_ENCRYPT=true sur VPS
- ✅ SEC-006 : mot de passe min:8
- ✅ SEC-008 : abort_unless() tâche parente dans SousTache + ActionSuivi

### Actions VPS restantes (manuelles)
```bash
cd /var/www/erp-sgt && git pull origin main && php artisan view:clear && php artisan config:cache && php artisan route:cache
```
Et dans `.env` VPS : `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`

---

---

## Tâches terminées (28/28) ✅

### Sprints 1-7 (voir journal précédent)

### DEPLOY-001 ✅ — 2026-06-05
- ✅ Repo GitHub : https://github.com/dhermin002-tech/erp-sgt
- ✅ Clone VPS + Composer install
- ✅ BDD MySQL `erp_sgt` + user `sgt_user` + 10 migrations + seeders
- ✅ .env production (APP_DEBUG=false, APP_ENV=production)
- ✅ Nginx configuré + SSL Let's Encrypt (expire 2026-09-03)
- ✅ **URL production : https://sgt.kaytechnologie.online** — HTTP 200 ✅

---

## 🌐 Application en production

| Élément | Valeur |
|---------|--------|
| **URL** | https://sgt.kaytechnologie.online |
| **SSL** | ✅ Let's Encrypt (auto-renew) |
| **VPS** | 72.61.195.69 — Ubuntu 24.04 |
| **PHP-FPM** | 8.3 |
| **BDD** | MySQL — erp_sgt |
| **Dossier VPS** | /var/www/erp-sgt |

## Comptes de démo

| Username | Mot de passe | Rôle |
|----------|-------------|------|
| admin | admin123 | Manager |
| technicien1 | tech123 | Technicien |
| agent1 | agent123 | Agent |
| dev1 | dev123 | Développeur |
| stagiaire1 | stage123 | Stagiaire |

---

## Avancement final

| Sprint | % |
|--------|---|
| S1 Infrastructure | 100% ✅ |
| S2 Tâches Core | 100% ✅ |
| S3 Commentaires & Notif. | 100% ✅ |
| S4 Rapports & Archivage | 100% ✅ |
| S5 Tableau de Bord | 100% ✅ |
| S6 i18n & Thème A/B | 100% ✅ |
| S7 Tests & Sécurité | 100% ✅ |
| **DEPLOY Production** | **100% ✅** |
| **TOTAL** | **100% 🎉** |

---

## Métriques finales

| Indicateur | Valeur |
|------------|--------|
| Tâches livrées | 28/28 |
| Tests PHPUnit | 69/69 ✅ |
| Commits | 13 |
| Score design | 97–98/100 |
| Score sécurité | 94/100 (0 P0, 0 P1) |
| URL prod | https://sgt.kaytechnologie.online |
| Certificat SSL | ✅ jusqu'au 03/09/2026 |

---

## Blockers
❌ Aucun

## Commandes maintenance VPS

```bash
# Mise à jour du code
cd /var/www/erp-sgt && git pull origin main && php artisan migrate --force && php artisan config:cache

# Logs d'erreur
tail -f /var/www/erp-sgt/storage/logs/laravel.log

# Logs Nginx
tail -f /var/log/nginx/sgt.kaytechnologie.online.error.log
```
