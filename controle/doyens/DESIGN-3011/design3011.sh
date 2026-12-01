#!/bin/bash
# DESIGN-3011 (SGT #391) — mise en production du design système, du logo et de la PWA 1.1.0.
# Usage : bash design3011.sh <SHA_cible> <archive_pwa.tgz>
# Une migration de données (couleur des agents). Retour arrière automatique (code + PWA) en cas d'échec.
set -euo pipefail
umask 027
SHA="$1"
PWA_TGZ="$2"
ANCIEN=be2c68e
APP=/var/www/erp-sgt
PWA=/var/www/sgt-pwa
TS=$(date +%Y%m%dT%H%M%S)
URL=https://sgt.kaytechnologie.online
case "$(pwd)/" in "$APP"/*) echo "ERREUR: lancer ce script depuis /tmp, pas depuis $APP"; exit 1;; esac
cd "$APP"

[ "$(git rev-parse --short=7 HEAD)" = "$ANCIEN" ] || { echo "ERREUR: HEAD inattendu $(git rev-parse --short HEAD)"; exit 1; }
[ -z "$(git status --short)" ] || { git status --short; echo "ERREUR: arbre modifié"; exit 1; }
git fetch -q origin
git merge-base --is-ancestor "$SHA" origin/main || { echo "ERREUR: $SHA absent de origin/main"; exit 1; }
git diff --quiet "$ANCIEN" "$SHA" -- composer.lock || { echo "ERREUR: dépendances modifiées"; exit 1; }
# Seule migration attendue : couleur des comptes agents (données, sans changement de schéma)
[ "$(git diff --name-only "$ANCIEN" "$SHA" -- database/migrations)" = "database/migrations/2026_11_30_000003_remplacer_violet_agents.php" ] || { echo "ERREUR: migrations inattendues"; git diff --name-only "$ANCIEN" "$SHA" -- database/migrations; exit 1; }
git diff --stat "$ANCIEN" "$SHA" | tail -n 1
LISTE_PWA=$(tar tzf "$PWA_TGZ")
grep -qx "app/service-worker.js" <<<"$LISTE_PWA" || { echo "ERREUR: archive PWA invalide"; exit 1; }
git rev-parse -q --verify refs/tags/avant-design3011 >/dev/null || git tag -a avant-design3011 -m "Avant DESIGN-3011" "$(git rev-parse HEAD)"

NOUVELLE=$(mktemp -d)
tar xzf "$PWA_TGZ" -C "$NOUVELLE"
grep -q '"name":"SGT KayTech"' "$NOUVELLE/app/manifest.webmanifest"

retour() {
  set +e; trap - ERR
  echo "!!! ÉCHEC — retour à $ANCIEN"
  cd "$APP"; git switch -q --detach "$ANCIEN"
  php8.3 artisan config:cache >/dev/null; php8.3 artisan route:cache >/dev/null; php8.3 artisan view:cache >/dev/null
  chown -R www-data:www-data "$APP"; chmod 640 .env; systemctl reload php8.3-fpm; systemctl restart sgt-queue
  if [ -d "$PWA/app-avant-design3011-$TS" ]; then
    rm -rf "$PWA/app"; mv "$PWA/app-avant-design3011-$TS" "$PWA/app"
  fi
  echo "Retour effectué : site $(curl -s -o /dev/null -w '%{http_code}' $URL/up) · PWA $(curl -s -o /dev/null -w '%{http_code}' $URL/app/)"
  exit 1
}
trap retour ERR

# Code web
git switch -q --detach "$SHA"
php8.3 artisan migrate --force --no-interaction
php8.3 artisan config:cache >/dev/null
php8.3 artisan route:cache >/dev/null
php8.3 artisan view:cache >/dev/null
chown -R www-data:www-data "$APP"; chmod 640 .env
chmod -R 775 storage bootstrap/cache
systemctl reload php8.3-fpm
systemctl restart sgt-queue

# PWA : l'ancienne version est conservée à côté pour le retour arrière
mv "$PWA/app" "$PWA/app-avant-design3011-$TS"
mv "$NOUVELLE/app" "$PWA/app"
chown -R root:www-data "$PWA/app"; find "$PWA/app" -type d -exec chmod 755 {} +; find "$PWA/app" -type f -exec chmod 644 {} +
rmdir "$NOUVELLE"
sleep 3

for u in /up /login /app/ /app/manifest.webmanifest /app/service-worker.js /images/logo-kaytech-480.webp /favicon-32.png /sgt-systeme.css; do
  c=$(curl -s -o /dev/null -w '%{http_code}' "$URL$u"); echo "$u $c"; [ "$c" = 200 ]
done
c=$(curl -s -o /dev/null -w "%{http_code}" "$URL/projets"); echo "/projets sans session $c"; [ "$c" = 302 ]
c=$(curl -s -o /dev/null -w '%{http_code}' "$URL/api/v1/projets"); echo "/api/v1/projets sans jeton $c"; [ "$c" = 401 ]
PAGE_LOGIN=$(curl -s "$URL/login"); grep -q "logo-kaytech-480" <<<"$PAGE_LOGIN"
PAGE_SW=$(curl -s "$URL/app/service-worker.js"); grep -q "skipWaiting" <<<"$PAGE_SW"
# Pages internes rendues pour le manager (aucune erreur 500)
sudo -u www-data HOME=/tmp php8.3 artisan tinker --execute='$u=App\Models\User::where("role","manager")->orderBy("id")->first(); auth()->login($u); foreach (["/dashboard","/taches","/taches/archives","/rapports","/projets","/projets/SGT","/projets/SGT/sprints","/projets/SGT/taches","/projets/ERPSUPISTEM","/ordres-ia","/agents/taches","/agents/rapports","/agents/sessions","/membres","/sites","/profil","/notifications","/taches/create"] as $p) { $r=app()->handle(Illuminate\Http\Request::create($p)); echo $p." ".$r->getStatusCode().PHP_EOL; if ($r->getStatusCode() !== 200) exit(1); }'
[ "$(systemctl is-active sgt-queue)" = active ]
[ "$(sudo -u www-data HOME=/tmp php8.3 artisan tinker --execute='echo App\Models\User::where("agent_couleur","#7C3FBF")->count();' | tr -dc 0-9)" = 0 ]
trap - ERR
rm -f "$PWA_TGZ"
echo "HEAD=$(git rev-parse --short HEAD) · php8.3-fpm: $(systemctl is-active php8.3-fpm) · PWA conservée : $PWA/app-avant-design3011-$TS"
echo "DESIGN3011 OK"
