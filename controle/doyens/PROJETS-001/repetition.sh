#!/bin/bash
# PROJETS-001 (SGT #394) — répétition de la reprise sur une COPIE de la base de production.
# Ne modifie pas la production : sauvegarde, copie dans erp_sgt_repetition, migrations dans un
# worktree séparé (/root/sgt-repetition), contrôles, essai de retour arrière, puis nettoyage.
# Aucun secret affiché. Usage : bash repetition.sh <SHA_feature>
set -euo pipefail
umask 077
SHA="$1"
TS=$(date +%Y%m%dT%H%M%S)
B=/var/backups/sgt
R=erp_sgt_repetition
W=/root/sgt-repetition
mkdir -p "$B" && chmod 700 "$B"
cd /var/www/erp-sgt
PROD=$(grep -E '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')

echo "=== 1. Sauvegarde de la base de production ==="
dump="$B/avant-projets001-$TS.sql"
mysqldump --single-transaction --no-tablespaces --routines --triggers --events "$PROD" > "$dump"
tail -1 "$dump" | grep -q "Dump completed"
echo "Sauvegarde : $dump ($(du -h "$dump" | cut -f1), $(grep -c '^CREATE TABLE' "$dump") tables)"; sha256sum "$dump"

echo "=== 2. Copie dans $R (restauration testée) ==="
mysql -e "DROP DATABASE IF EXISTS $R; CREATE DATABASE $R CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql "$R" < "$dump"
q() { mysql -N -B "$1" -e "$2"; }
EMPREINTE_AVANT=$(q "$R" "SELECT MD5(GROUP_CONCAT(id,':',IFNULL(projet,''),':',IFNULL(updated_at,'') ORDER BY id SEPARATOR '|')) FROM taches")
echo "Tâches : $(q "$R" 'SELECT COUNT(*) FROM taches') (dont supprimées : $(q "$R" 'SELECT COUNT(*) FROM taches WHERE deleted_at IS NOT NULL')) · projets avant : $(q "$R" 'SELECT COUNT(*) FROM projets')"

echo "=== 3. Code $SHA dans un worktree séparé ==="
git fetch -q origin feature/projets-001
git merge-base --is-ancestor "$SHA" FETCH_HEAD || { echo "ERREUR : $SHA absent de feature/projets-001"; exit 1; }
git worktree remove --force "$W" 2>/dev/null || rm -rf "$W"
git worktree prune
git worktree add -q --detach "$W" "$SHA"
cd "$W"
cp -a /var/www/erp-sgt/vendor vendor
cp /var/www/erp-sgt/.env .env
sed -i "s/^DB_DATABASE=.*/DB_DATABASE=$R/; s/^DB_USERNAME=.*/DB_USERNAME=root/; s/^DB_PASSWORD=.*/DB_PASSWORD=/; s/^DB_HOST=.*/DB_HOST=localhost/" .env
grep -q '^DB_SOCKET=' .env && sed -i 's|^DB_SOCKET=.*|DB_SOCKET=/var/run/mysqld/mysqld.sock|' .env || echo 'DB_SOCKET=/var/run/mysqld/mysqld.sock' >> .env
php8.3 artisan config:clear >/dev/null
[ "$(php8.3 artisan tinker --execute='echo DB::connection()->getDatabaseName();' 2>/dev/null | tail -1)" = "$R" ] || { echo "ERREUR : la répétition ne vise pas $R"; exit 1; }

echo "=== 4. Migrations : aperçu puis exécution ==="
php8.3 artisan migrate:status --pending --no-interaction | grep -c '2026_12_01' | sed 's/^/Migrations PROJETS-001 en attente : /'
php8.3 artisan migrate --pretend --force --no-interaction > "$B/projets001-pretend-$TS.log"
echo "Aperçu SQL : $(grep -c . "$B/projets001-pretend-$TS.log") lignes ($B/projets001-pretend-$TS.log)"
php8.3 artisan migrate --force --no-interaction | tail -6

echo "=== 5. Contrôles ==="
echo "Tâches sans projet_id : $(q "$R" 'SELECT COUNT(*) FROM taches WHERE projet_id IS NULL')"
echo "Lignes de preuve : $(q "$R" 'SELECT COUNT(*) FROM reprise_projets_001')"
echo "updated_at des tâches inchangés : $(q "$R" "SELECT COUNT(*) FROM taches t JOIN reprise_projets_001 r ON r.tache_id = t.id WHERE t.updated_at > r.repris_le")  (0 attendu)"
echo "--- Projets après reprise (code | libellé | technique | créé par la reprise | tâches | non terminées) ---"
q "$R" "SELECT p.code, p.libelle, p.technique,
          IF(EXISTS(SELECT 1 FROM reprise_projets_001 r WHERE r.code_calcule = p.code AND r.projet_cree = 1), 'oui', 'non'),
          COUNT(t.id), SUM(t.statut <> 'termine' AND t.archived_at IS NULL)
        FROM projets p LEFT JOIN taches t ON t.projet_id = p.id AND t.deleted_at IS NULL
        GROUP BY p.id ORDER BY COUNT(t.id) DESC" | column -t -s $'\t'

echo "=== 6. Essai de retour arrière puis nouvelle migration ==="
php8.3 artisan migrate:rollback --step=4 --force --no-interaction | tail -5
EMPREINTE_RETOUR=$(q "$R" "SELECT MD5(GROUP_CONCAT(id,':',IFNULL(projet,''),':',IFNULL(updated_at,'') ORDER BY id SEPARATOR '|')) FROM taches")
[ "$EMPREINTE_RETOUR" = "$EMPREINTE_AVANT" ] && echo "Retour arrière : tâches identiques à l'avant (empreinte égale)" || { echo "ERREUR : le retour arrière ne restitue pas les tâches"; exit 1; }
echo "Projets après retour arrière : $(q "$R" 'SELECT COUNT(*) FROM projets')"
php8.3 artisan migrate --force --no-interaction | tail -3
echo "Après nouvelle migration : sans projet_id = $(q "$R" 'SELECT COUNT(*) FROM taches WHERE projet_id IS NULL') · projets = $(q "$R" 'SELECT COUNT(*) FROM projets')"

echo "=== 7. Nettoyage (la sauvegarde est conservée) ==="
cd /root
git -C /var/www/erp-sgt worktree remove --force "$W"
mysql -e "DROP DATABASE $R;"
echo "REPETITION OK — sauvegarde : $dump"
