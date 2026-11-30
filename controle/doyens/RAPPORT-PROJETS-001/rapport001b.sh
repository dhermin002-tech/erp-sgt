#!/bin/bash
# RAPPORT-PROJETS-001 — correctif : projet déduit du titre, fusions et libellés (aucune migration).
# Usage : bash rapport001b.sh <SHA_cible>
set -euo pipefail
umask 077
SHA="$1"
ANCIEN=8b079ea
APP=/var/www/erp-sgt
B=/var/backups/sgt
TS=$(date +%Y%m%dT%H%M%S)
URL=https://sgt.kaytechnologie.online
cd "$APP"

[ "$(git rev-parse --short=7 HEAD)" = "$ANCIEN" ] || { echo "ERREUR: HEAD inattendu $(git rev-parse --short HEAD)"; exit 1; }
[ -z "$(git status --short)" ] || { git status --short; echo "ERREUR: arbre modifié"; exit 1; }
git fetch -q origin
git merge-base --is-ancestor "$SHA" origin/main || { echo "ERREUR: $SHA absent de origin/main"; exit 1; }
git diff --quiet "$ANCIEN" "$SHA" -- composer.lock database/migrations || { echo "ERREUR: dépendances ou migrations modifiées"; exit 1; }
git diff --stat "$ANCIEN" "$SHA" | tail -n 1

DB=$(grep -E '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')
dump="$B/avant-rapport001b-$TS.sql"
mysqldump --single-transaction --no-tablespaces "$DB" projets projets_instantanes rapports_agents > "$dump"
tail -1 "$dump" | grep -q "Dump completed"; echo "Sauvegarde : $dump"

retour() {
  set +e; trap - ERR
  echo "!!! ÉCHEC — retour à $ANCIEN"
  cd "$APP"; git switch -q --detach "$ANCIEN"
  mysql "$DB" < "$dump"
  php8.3 artisan config:cache >/dev/null; php8.3 artisan route:cache >/dev/null; php8.3 artisan view:cache >/dev/null
  chown -R www-data:www-data "$APP"; chmod 640 .env; systemctl reload php8.3-fpm
  echo "Retour effectué : $(curl -s -o /dev/null -w '%{http_code}' $URL/up)"; exit 1
}
trap retour ERR

git switch -q --detach "$SHA"
php8.3 artisan config:cache >/dev/null
php8.3 artisan route:cache >/dev/null
php8.3 artisan view:cache >/dev/null
chown -R www-data:www-data "$APP"; chmod 640 .env
systemctl reload php8.3-fpm
sleep 2

# Fiches devenues vides après les fusions (aucune revue, point ni note rattachés)
mysql "$DB" -e "DELETE p FROM projets p WHERE p.code IN ('CHATXRAY','SGGRAPPORTSDEGARDECUMCCO','MULUNDUGA','PORTAILSUP') AND NOT EXISTS (SELECT 1 FROM revues_doyens r WHERE r.projet_id=p.id) AND NOT EXISTS (SELECT 1 FROM points_attention a WHERE a.projet_id=p.id) AND NOT EXISTS (SELECT 1 FROM notes_projet n WHERE n.projet_id=p.id)"
sudo -u www-data HOME=/tmp php8.3 artisan sgt:rapport-projets-soir

for u in /up /login; do c=$(curl -s -o /dev/null -w '%{http_code}' "$URL$u"); echo "$u $c"; [ "$c" = 200 ]; done
c=$(curl -s -o /dev/null -w '%{http_code}' "$URL/rapports/projets"); echo "/rapports/projets sans session $c"; [ "$c" = 302 ]
c=$(curl -s -o /dev/null -w '%{http_code}' "$URL/api/v1/projets"); echo "/api/v1/projets sans jeton $c"; [ "$c" = 401 ]
trap - ERR
mysql -t "$DB" -e "SELECT p.code, p.libelle, i.avancement, i.nb_taches, i.nb_en_retard FROM projets p JOIN projets_instantanes i ON i.projet_id=p.id AND i.jour=(SELECT MAX(jour) FROM projets_instantanes) ORDER BY i.nb_taches DESC"
echo "HEAD=$(git rev-parse --short HEAD) · php8.3-fpm: $(systemctl is-active php8.3-fpm)"
echo "RAPPORT001B OK"
