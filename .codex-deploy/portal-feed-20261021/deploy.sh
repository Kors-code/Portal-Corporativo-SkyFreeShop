#!/usr/bin/env bash
set -euo pipefail
APP=/var/www/skyfree
STAGE=/root/skyfree-deploy-20261021-portal-feed
cd "$STAGE"
echo '0cc429a402d0c0da60d114e0920b9026c39578b3ae35dfd116f2a13e77c08672  portal-feed.tar.gz' | sha256sum -c -
mkdir package
tar -xzf portal-feed.tar.gz -C package
php -l package/app/Http/Controllers/ShowInicioController.php
python3 - <<'PY'
import json, pathlib
root = pathlib.Path('package/public/react')
manifest = json.loads((root / '.vite/manifest.json').read_text())
entry = manifest['index.html']
for asset in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
    assert (root / asset).is_file(), asset
PY
test "$(sha256sum "$APP/app/Http/Controllers/ShowInicioController.php" | cut -d' ' -f1)" = 0f70e08219a666baf81d2434a10740b33cdbc35319213e8a179fc99dcc271338
test "$(sha256sum "$APP/resources/views/panel.blade.php" | cut -d' ' -f1)" = b8479a900c1dcd03d3ce723669223001ac9a78b63175e9feb47509b400821c62
tar -czf backup-before.tar.gz -C "$APP" app/Http/Controllers/ShowInicioController.php resources/views/panel.blade.php public/react
chmod 600 backup-before.tar.gz
rollback() {
  echo 'Deployment failed; restoring previous presentation files.'
  tar -xzf "$STAGE/backup-before.tar.gz" -C "$APP"
  (cd "$APP" && runuser -u www-data -- php artisan view:clear)
  systemctl reload php8.3-fpm
}
trap rollback ERR
# Keep previous hashed assets available to requests already in progress.
for asset in package/public/react/assets/*; do
  install -o root -g www-data -m 644 "$asset" "$APP/public/react/assets/$(basename "$asset")"
done
install -o root -g www-data -m 640 package/resources/views/panel.blade.php "$APP/resources/views/panel.blade.php.codex-new"
mv -f "$APP/resources/views/panel.blade.php.codex-new" "$APP/resources/views/panel.blade.php"
install -o root -g www-data -m 644 package/public/react/.vite/manifest.json "$APP/public/react/.vite/manifest.json.codex-new"
mv -f "$APP/public/react/.vite/manifest.json.codex-new" "$APP/public/react/.vite/manifest.json"
install -o root -g www-data -m 644 package/public/react/index.html "$APP/public/react/index.html.codex-new"
mv -f "$APP/public/react/index.html.codex-new" "$APP/public/react/index.html"
install -o root -g www-data -m 640 package/app/Http/Controllers/ShowInicioController.php "$APP/app/Http/Controllers/ShowInicioController.php.codex-new"
mv -f "$APP/app/Http/Controllers/ShowInicioController.php.codex-new" "$APP/app/Http/Controllers/ShowInicioController.php"
cd "$APP"
runuser -u www-data -- php artisan view:clear
systemctl reload php8.3-fpm
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/welcome)" = 302
for asset in assets/index-DkfO2Uas.js assets/index-CoV_7ltY.css assets/logo5-C3rztEjG.png assets/sky-puerto-de-manga-PivwtZqi.jpg; do
  test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' "https://skyfreeshopdutyfree.com/react/$asset")" = 200
done
trap - ERR
echo "DEPLOY_OK backup=$STAGE/backup-before.tar.gz"
