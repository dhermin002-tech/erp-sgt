# NOTIF-ORDRES-001 — Notifications Telegram/WhatsApp et exécution d'ordres à distance

**SGT** : tâche #389, sous-tâches #2072 à #2078
**Statut** : cadrage — en attente de la décision du manager
**Ouvert le** : 26/11/2026 · inscrit le 30/11/2026
**Coût** : 0 FCFA (Telegram, CallMeBot, SGT) ; les ordres exécutés consomment le quota de l'abonnement Claude existant

---

## 1. Besoin exprimé par le manager

1. Recevoir une confirmation, avec rapport, quand un agent termine une tâche, sur Telegram et WhatsApp.
2. Lancer ou faire exécuter une tâche à distance depuis le SGT, Telegram ou WhatsApp (Instagram aussi demandé).

## 2. Existant vérifié dans le code

| Élément | Fichier | Constat |
|---|---|---|
| Détection des changements de statut | `app/Observers/TacheObserver.php` | En place |
| Notification de statut | `app/Notifications/StatutTacheNotification.php` | Canal `database` seul |
| Rapports d'agents | `app/Http/Controllers/Api/RapportAgentApiController.php` | En place |
| File d'attente | `sgt-queue.service` (production) | En place |
| Ordres IA | `app/Http/Controllers/Api/OrdreIaController.php`, `app/Models/OrdreIa.php` | En production : statuts a_executer → pris → fait ou rejete ; cibles claude_code, codex, tout_agent ; liste blanche `config/ordres_ia.php` ; seul le manager émet ; un ordre n'est jamais un accord de mise en production |
| Rappel des ordres en attente | `sgt-mcp-server/hooks/sgt-ordres.mjs` | S'affiche à l'ouverture d'une session. **Manque : aucune prise en charge automatique** |

## 3. Plan proposé, en 3 lots

### Lot 1 — Notifications (sortantes)
- **Telegram** : bot créé avec @BotFather ; envoie un résumé, le rapport en pièce jointe (.md ou PDF) et un lien vers le SGT.
- **WhatsApp** : CallMeBot (gratuit, usage personnel), alerte courte avec lien vers le SGT ; texte seul, numéro du manager uniquement.
- Déclencheurs : tâche passée à « terminé » et rapport d'agent publié ; une sous-tâche cochée ne déclenche rien.
- Job en file, 3 essais, interrupteur par canal, heures de silence (22 h à 6 h), résumé groupé possible.
- Secrets dans `/etc/sgt/` sur le VPS, jamais dans le dépôt ; aucune donnée personnelle de client dans les messages.

### Lot 2 — Exécuteur d'ordres (entrées)
- Programme lancé par le Planificateur de tâches de Windows sur le PC du manager ; interroge le SGT toutes les 1 à 2 minutes.
- Demande une confirmation sur Telegram (boutons [Oui] [Non]), puis lance `claude -p` dans le dossier du projet.
- Travaille sur une branche `ordre/<n°>` et lance les tests. **Ne déploie jamais, ne pousse jamais sur `main`.**
- Un ordre à la fois, 45 minutes au maximum, arrêt d'urgence `/stop`.
- Commandes Telegram : `/ordre <projet> <texte>`, `/etat`, `/annuler <n°>`, `/stop` ; compte du manager seul, avec code PIN.
- Coupure SEEG ou PC éteint : l'ordre reste en attente et repart au retour. Une variante sur le VPS reste possible plus tard.

### Lot 3 — WhatsApp entrant (plus tard)
- API officielle Meta (WhatsApp Cloud) avec webhook : recevoir les messages du manager et y répondre dans les 24 h est gratuit. Demande un compte Meta Business et un numéro dédié.

### Écartés
- **Instagram** : compte professionnel et application Meta soumise à validation ; inadapté au pilotage d'un outil de travail.
- **Bibliothèques WhatsApp non officielles** (whatsapp-web.js, Baileys) : contraires aux conditions de WhatsApp, risque de blocage du numéro.

## 4. Risques et protections

| Risque | Protection |
|---|---|
| Ordre envoyé par un tiers | Compte Telegram du manager seul + PIN ; le SGT n'accepte que le manager comme émetteur |
| Un agent casse la production | Pas de déploiement, branche séparée, tests obligatoires, mise en ligne décidée par le manager |
| Ordre sans fin, quota vidé | Durée maximale, un ordre à la fois, `/stop` |
| Secrets dans les messages | Résumés seulement ; le détail reste dans le SGT, qui exige une connexion |

## 5. Gouvernance

Mode **A COMPLET recommandé** : du code modifié à distance, des secrets et des services extérieurs.
Revues prévues : Expert-KT, Le-Doyen-KT, G1 `expert-cybersecurite-kt`, tracées dans `REVIEW.md`.

## 6. En attente du manager

- [ ] Choix du mode (A ou B) et validation des 3 lots (#2072)
- [ ] Bot Telegram créé et clé CallMeBot obtenue (#2073)
