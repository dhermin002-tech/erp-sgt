#!/bin/bash
# DESIGN-3011 (SGT #391) — publication d'une APK SIGNÉE PAR LE MANAGER et de son fichier de version.
# Les applications 1.1.0+ lisent /telechargement/version-android.json et proposent la mise à jour.
# Usage (sur le VPS, depuis /tmp) : bash publier-apk.sh <apk_signee> <version> <versionCode> "<notes>"
# Exemple : bash publier-apk.sh /tmp/sgt-kaytech-1.1.0.apk 1.1.0 2 "Logo KayTech et mise à jour automatique"
set -euo pipefail
umask 022
APK="$1"; VERSION="$2"; CODE="$3"; NOTES="${4:-}"
DEST=/var/www/erp-sgt/public/telechargement
URL=https://sgt.kaytechnologie.online

[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "ERREUR: version invalide"; exit 1; }
[[ "$CODE" =~ ^[0-9]+$ ]] || { echo "ERREUR: versionCode invalide"; exit 1; }
[ -s "$APK" ] || { echo "ERREUR: APK absente"; exit 1; }
# L'APK doit être signée (schéma v2/v3) : apksigner si présent, sinon présence du bloc de signature META-INF
if command -v apksigner >/dev/null; then
  apksigner verify "$APK" >/dev/null || { echo "ERREUR: signature APK invalide"; exit 1; }
else
  LISTE=$(unzip -l "$APK"); grep -qE "META-INF/.*\.(RSA|EC|DSA)$" <<<"$LISTE" || echo "AVERTISSEMENT: apksigner absent ; signature v1 non trouvée (v2/v3 possible) — vérifiée par le manager avant envoi"
fi

SHA=$(sha256sum "$APK" | cut -d' ' -f1)
mkdir -p "$DEST"
# Ancienne APK conservée pour retour arrière
[ -f "$DEST/sgt-kaytech.apk" ] && cp -p "$DEST/sgt-kaytech.apk" "$DEST/sgt-kaytech-precedente.apk"
install -m 644 -o www-data -g www-data "$APK" "$DEST/sgt-kaytech.apk.nouveau"
mv -f "$DEST/sgt-kaytech.apk.nouveau" "$DEST/sgt-kaytech.apk"

# Fichier de version écrit de façon atomique (JSON construit par php pour un échappement correct des notes)
TMP=$(mktemp "$DEST/.version.XXXXXX")
php8.3 -r 'echo json_encode(["version"=>$argv[1],"code"=>(int)$argv[2],"url"=>"/telechargement/sgt-kaytech.apk","sha256"=>$argv[3],"notes"=>$argv[4],"publie_le"=>date("c")], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT), PHP_EOL;' "$VERSION" "$CODE" "$SHA" "$NOTES" > "$TMP"
chmod 644 "$TMP"; chown www-data:www-data "$TMP"
mv -f "$TMP" "$DEST/version-android.json"

# Contrôles
[ "$(curl -s -o /dev/null -w '%{http_code}' "$URL/telechargement/version-android.json")" = 200 ]
DISTANT=$(curl -s "$URL/telechargement/sgt-kaytech.apk" | sha256sum | cut -d' ' -f1)
[ "$DISTANT" = "$SHA" ] || { echo "ERREUR: empreinte servie différente"; exit 1; }
echo "APK $VERSION (code $CODE) publiée · SHA-256 ${SHA:0:12}…${SHA: -12}"
echo "PUBLICATION OK"
