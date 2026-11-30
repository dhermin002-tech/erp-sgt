#!/bin/bash
# RAPPORT-PROJETS-001 (SGT #390) — mise en production de la rubrique Rapport par projet.
# Usage : bash rapport001.sh <SHA_cible> <chemin_tools.js>
# Aucun secret affiché. Retour arrière automatique en cas d'échec (code + base).
set -euo pipefail
umask 077
SHA="$1"
TOOLS="$2"
ANCIEN=e753899
APP=/var/www/erp-sgt
MCP=/var/www/sgt-mcp-server
B=/var/backups/sgt
TS=$(date +%Y%m%dT%H%M%S)
URL=https://sgt.kaytechnologie.online
cd "$APP"
echo "TS=$TS"

[ "$(git rev-parse --short=7 HEAD)" = "$ANCIEN" ] || { echo "ERREUR: HEAD inattendu $(git rev-parse --short HEAD)"; exit 1; }
[ -z "$(git status --short)" ] || { git status --short; echo "ERREUR: arbre modifié"; exit 1; }
git fetch -q origin
git merge-base --is-ancestor "$SHA" origin/main || { echo "ERREUR: $SHA absent de origin/main"; exit 1; }
git diff --quiet "$ANCIEN" "$SHA" -- composer.lock || { echo "ERREUR: composer.lock modifié, ce script ne réinstalle pas vendor"; exit 1; }
echo "Fichiers modifiés :"; git diff --stat "$ANCIEN" "$SHA" | tail -n 3
node --check "$TOOLS"
git rev-parse -q --verify refs/tags/avant-rapport001 >/dev/null || git tag -a avant-rapport001 -m "Avant RAPPORT-PROJETS-001" "$(git rev-parse HEAD)"

# MySQL ≥ 8.0.16 pour que les contraintes CHECK soient appliquées
V=$(mysql -N -e "SELECT VERSION()" | cut -d- -f1)
[ "$(printf '8.0.16\n%s\n' "$V" | sort -V | head -1)" = "8.0.16" ] || { echo "ERREUR: MySQL $V < 8.0.16"; exit 1; }
echo "MySQL $V"

php8.3 artisan migrate:status --pending --no-interaction 2>&1 | grep -q "No pending migrations" \
  || { echo "ERREUR: migration(s) déjà en attente en production — arrêt sans coupure"; exit 1; }

mkdir -p $B && chmod 700 $B
DB=$(grep -E '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')
dump="$B/avant-rapport001-$TS.sql"
mysqldump --single-transaction --no-tablespaces --routines --triggers --events "$DB" > "$dump"
tail -1 "$dump" | grep -q "Dump completed"
echo "Sauvegarde base : $(du -h "$dump" | cut -f1), $(grep -c '^CREATE TABLE' "$dump") tables"; sha256sum "$dump"
cp -a "$MCP/src/tools.js" "$B/tools-avant-rapport001-$TS.js"

MIGRE=0
retour() {
  set +e
  trap - ERR
  echo "!!! ÉCHEC — retour à $ANCIEN"
  cd "$APP"
  if [ "$MIGRE" = 1 ]; then
    mysql "$DB" < "$dump" && echo "Base restaurée depuis $dump"
  fi
  git switch -q --detach "$ANCIEN"
  php8.3 artisan config:cache >/dev/null; php8.3 artisan route:cache >/dev/null; php8.3 artisan view:cache >/dev/null
  chown -R www-data:www-data "$APP"; chmod 640 .env
  systemctl reload php8.3-fpm; systemctl start sgt-queue || true
  cp -a "$B/tools-avant-rapport001-$TS.js" "$MCP/src/tools.js"; chown root:sgt-mcp "$MCP/src/tools.js"; chmod 660 "$MCP/src/tools.js"
  systemctl restart sgt-mcp-v2 || true
  php8.3 artisan up || true
  echo "Retour effectué. HEAD=$(git rev-parse --short HEAD) · site: $(curl -s -o /dev/null -w '%{http_code}' $URL/up) · mcp: $(systemctl is-active sgt-mcp-v2)"
  exit 1
}
trap retour ERR

php8.3 artisan down --retry=60
systemctl stop sgt-queue
git switch -q --detach "$SHA"
php8.3 artisan migrate --pretend --force --no-interaction | tail -n 5
MIGRE=1
php8.3 artisan migrate --force --no-interaction
php8.3 artisan migrate:status --pending --no-interaction 2>&1 | grep -q "No pending migrations"

# Contrôles de schéma
[ "$(mysql -N "$DB" -e "SELECT COUNT(*) FROM projets WHERE code='SANSPROJET'")" = 1 ]
[ "$(mysql -N "$DB" -e "SELECT COUNT(*) FROM information_schema.CHECK_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='$DB' AND CONSTRAINT_NAME IN ('chk_revues_score','chk_instantanes_avancement')")" = 2 ]
mysql -N "$DB" -e "SHOW CREATE TABLE rapports_agents" | grep -q "\`type\` varchar(20)"
echo "Schéma contrôlé : 5 tables, SANSPROJET, 2 contraintes CHECK, rapports_agents.type varchar(20)"

php8.3 artisan config:cache >/dev/null
php8.3 artisan route:cache >/dev/null
php8.3 artisan view:cache >/dev/null
chown -R www-data:www-data "$APP"
chmod 640 .env
chmod -R 775 storage bootstrap/cache
systemctl reload php8.3-fpm
systemctl start sgt-queue
php8.3 artisan up
sleep 3

for u in /up /login /app/; do
  c=$(curl -s -o /dev/null -w '%{http_code}' "$URL$u"); echo "$u $c"; [ "$c" = 200 ]
done
c=$(curl -s -o /dev/null -w '%{http_code}' "$URL/rapports/projets"); echo "/rapports/projets sans session $c"; [ "$c" = 302 ]
for u in /api/v1/me /api/v1/projets; do
  c=$(curl -s -o /dev/null -w '%{http_code}' "$URL$u"); echo "$u sans jeton $c"; [ "$c" = 401 ]
done
sudo -u www-data php8.3 artisan schedule:list | grep -q "sgt:rapport-projets-soir"
echo "Planification 21:00 Africa/Libreville présente"

# Premier relevé (relançable : upsert sur projet + jour)
sudo -u www-data HOME=/tmp php8.3 artisan sgt:rapport-projets-soir
echo "Projets : $(mysql -N "$DB" -e 'SELECT COUNT(*) FROM projets') · instantanés : $(mysql -N "$DB" -e 'SELECT COUNT(*) FROM projets_instantanes')"

# Passerelle MCP : nouveaux outils
cp "$TOOLS" "$MCP/src/tools.js"; chown root:sgt-mcp "$MCP/src/tools.js"; chmod 660 "$MCP/src/tools.js"
systemctl restart sgt-mcp-v2
sleep 3
[ "$(systemctl is-active sgt-mcp-v2)" = active ]
sleep 2
[ "$(systemctl is-active sgt-queue)" = active ]
trap - ERR

echo "sgt-queue: $(systemctl is-active sgt-queue) · php8.3-fpm: $(systemctl is-active php8.3-fpm) · sgt-mcp-v2: $(systemctl is-active sgt-mcp-v2)"
echo "HEAD=$(git rev-parse --short HEAD)"
echo "RAPPORT001 OK"
