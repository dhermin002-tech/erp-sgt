#!/bin/bash
# PROJETS-001 (SGT #394) — mise en production web + API, sur GO du manager du 30/11/2026.
# Retour automatique à l'ancienne version en cas d'échec (migrations annulées, code restauré).
# Aucun secret affiché. Usage : bash mep_projets001.sh <SHA_cible>
set -euo pipefail
umask 077
SHA="$1"
ANCIEN=6353a62
APP=/var/www/erp-sgt
B=/var/backups/sgt
cd "$APP"
TS=$(date +%Y%m%dT%H%M%S)
echo "TS=$TS"
[ "$(git rev-parse --short=7 HEAD)" = "$ANCIEN" ] || { echo "ERREUR: HEAD inattendu $(git rev-parse --short HEAD)"; exit 1; }
[ -z "$(git status --short)" ] || { git status --short; echo "ERREUR: arbre modifié"; exit 1; }
git fetch -q origin
git merge-base --is-ancestor "$SHA" origin/main || { echo "ERREUR: $SHA absent de origin/main"; exit 1; }
git diff --stat "$ANCIEN" "$SHA" | tail -1
git rev-parse -q --verify refs/tags/avant-projets001 >/dev/null || git tag -a avant-projets001 -m "Avant PROJETS-001" "$(git rev-parse HEAD)"

mkdir -p "$B" && chmod 700 "$B"
DB=$(grep -E '^DB_DATABASE=' .env | cut -d= -f2- | tr -d '"')
dump="$B/avant-mep-projets001-$TS.sql"
mysqldump --single-transaction --no-tablespaces --routines --triggers --events "$DB" > "$dump"
tail -1 "$dump" | grep -q "Dump completed"
echo "Sauvegarde : $dump ($(du -h "$dump" | cut -f1))"; sha256sum "$dump"

# Migrations par le compte root local (socket) : contraintes CHECK et clés étrangères.
migrer() { DB_USERNAME=root DB_PASSWORD= DB_HOST=localhost DB_SOCKET=/var/run/mysqld/mysqld.sock php8.3 artisan "$@" --force --no-interaction; }

MIGRE=0
retour() {
  set +e
  trap - ERR
  echo "!!! ÉCHEC — retour à $ANCIEN"
  cd "$APP"
  php8.3 artisan config:clear >/dev/null
  [ "$MIGRE" = 1 ] && migrer migrate:rollback --step=4
  git switch -q --detach "$ANCIEN"
  php8.3 artisan config:cache >/dev/null; php8.3 artisan route:cache >/dev/null; php8.3 artisan view:cache >/dev/null
  chown -R www-data:www-data "$APP"; chmod 640 .env
  systemctl reload php8.3-fpm; systemctl start sgt-queue || true
  php8.3 artisan up || true
  echo "Retour effectué. HEAD=$(git rev-parse --short HEAD) · site: $(curl -s -o /dev/null -w '%{http_code}' https://sgt.kaytechnologie.online/up)"
  exit 1
}
trap retour ERR

php8.3 artisan down --retry=60
systemctl stop sgt-queue
git switch -q --detach "$SHA"
export COMPOSER_ALLOW_SUPERUSER=1
php8.3 "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction 2>&1 | tail -2
php8.3 artisan config:clear >/dev/null
MIGRE=1
migrer migrate | tail -6
SANS=$(php8.3 artisan tinker --execute='echo App\Models\Tache::withTrashed()->whereNull("projet_id")->count();' 2>/dev/null | tail -1)
echo "Tâches sans projet_id : $SANS"; [ "$SANS" = 0 ]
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
  c=$(curl -s -o /dev/null -w '%{http_code}' "https://sgt.kaytechnologie.online$u"); echo "$u $c"; [ "$c" = 200 ]
done
c=$(curl -s -o /dev/null -w '%{http_code}' https://sgt.kaytechnologie.online/projets); echo "/projets sans session $c"; [ "$c" = 302 ]
c=$(curl -s -o /dev/null -w '%{http_code}' https://sgt.kaytechnologie.online/rapports/projets); echo "/rapports/projets sans session $c"; [ "$c" = 302 ]
c=$(curl -s -o /dev/null -w '%{http_code}' https://sgt.kaytechnologie.online/api/v1/me); echo "/api/v1/me sans jeton $c"; [ "$c" = 401 ]
c=$(curl -s -o /dev/null -w '%{http_code}' -H 'Accept: application/json' https://sgt.kaytechnologie.online/api/v1/synchro/curseur); echo "/api/v1/synchro/curseur sans jeton $c"; [ "$c" = 401 ]
# Rendu des pages Projets côté serveur, compte manager (aucune donnée affichée).
php8.3 artisan tinker --execute='
$m = App\Models\User::where("role","manager")->where("type_compte","humain")->orderBy("id")->first(); auth()->login($m);
foreach (["/projets","/projets/SGT","/projets/SGT/sprints","/projets/SGT/taches","/projets/SGT/reajustements","/projets/SGT/evaluations","/projets/reclasser"] as $u) {
  $r = app()->handle(Illuminate\Http\Request::create($u)); echo $u," ",$r->getStatusCode(),PHP_EOL; if ($r->getStatusCode() !== 200) { exit(1); } }' 2>/dev/null | tail -8
chown -R www-data:www-data "$APP/storage" "$APP/bootstrap/cache" # fichiers écrits par le contrôle tinker (root)
sleep 3
[ "$(systemctl is-active sgt-queue)" = active ]
trap - ERR
echo "sgt-queue: $(systemctl is-active sgt-queue) · php8.3-fpm: $(systemctl is-active php8.3-fpm)"
echo "HEAD=$(git rev-parse --short HEAD)"
echo "MEP PROJETS001 OK"
