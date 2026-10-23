#!/usr/bin/env bash
set -euo pipefail
APP=/var/www/skyfree
cd /root/skyfree-category-analytics-page-20261022
mkdir package
tar -xzf update.tar.gz -C package
php -l package/app/Http/Controllers/Api/VisualizationController.php
python3 - <<'PY'
import json, pathlib
p = pathlib.Path('package/public/react')
entry = json.loads((p / '.vite/manifest.json').read_text())['index.html']
for file in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
    assert (p / file).is_file(), file
PY
test "$(sha256sum "$APP/app/Http/Controllers/Api/VisualizationController.php" | cut -d' ' -f1)" = 794e4924c0795f5369b1facf1bd2acac2d9f8e53185968506c50c4eed6773283
test "$(sha256sum "$APP/routes/web.php" | cut -d' ' -f1)" = 61a46f6201ef49bc5f7991c8fa42af73aa252de2793f92c552c68546c3f442ff
grep -q 'index-B_SKGmMX.js' "$APP/public/react/.vite/manifest.json"
tar -czf backup-before.tar.gz -C "$APP" routes/web.php app/Http/Controllers/Api/VisualizationController.php public/react/.vite/manifest.json public/react/index.html
chmod 600 backup-before.tar.gz
rollback() {
  tar -xzf backup-before.tar.gz -C "$APP"
  (cd "$APP" && runuser -u www-data -- php artisan route:cache)
  systemctl reload php8.3-fpm
}
trap rollback ERR
python3 - <<'PY'
from pathlib import Path
import os
p = Path('/var/www/skyfree/routes/web.php')
data = p.read_bytes()
for old, new in [
    ("        Route::get('visualizaciones/asesores-analytics', [VisualizationController::class, 'advisorAnalytics'])\n            ->middleware('permission:visualizations.view');",
     "        Route::get('visualizaciones/categorias-analytics', [VisualizationController::class, 'categoryAnalytics'])\n            ->middleware('permission:visualizations.view');"),
    ("    Route::get('/panel/visualizaciones/asesores-analytics', fn () => view('panel'))\n        ->middleware(['permission:visualizations.view']);",
     "    Route::get('/panel/visualizaciones/categorias-analytics', fn () => view('panel'))\n        ->middleware(['permission:visualizations.view']);"),
]:
    newline = '\r\n' if old.replace('\n','\r\n').encode() in data else '\n'
    old = old.replace('\n', newline).encode()
    new = new.replace('\n', newline).encode()
    assert data.count(old) == 1, old
    data = data.replace(old, old + newline.encode()*2 + new, 1)
st = p.stat()
tmp = p.with_name('web.php.codex-new')
tmp.write_bytes(data)
os.chmod(tmp, st.st_mode)
os.chown(tmp, st.st_uid, st.st_gid)
os.replace(tmp, p)
PY
php -l "$APP/routes/web.php"
install -o root -g www-data -m 640 package/app/Http/Controllers/Api/VisualizationController.php "$APP/app/Http/Controllers/Api/VisualizationController.php.codex-new"
mv -f "$APP/app/Http/Controllers/Api/VisualizationController.php.codex-new" "$APP/app/Http/Controllers/Api/VisualizationController.php"
for asset in package/public/react/assets/*; do
  install -o root -g www-data -m 644 "$asset" "$APP/public/react/assets/$(basename "$asset")"
done
for file in .vite/manifest.json index.html; do
  install -o root -g www-data -m 644 "package/public/react/$file" "$APP/public/react/$file.codex-new"
  mv -f "$APP/public/react/$file.codex-new" "$APP/public/react/$file"
done
(cd "$APP" && runuser -u www-data -- php artisan route:cache && runuser -u www-data -- php artisan view:clear)
php verify.php --live
php /root/skyfree-whatsapp-category-projection-20261022/verify-roles.php
systemctl reload php8.3-fpm
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/panel/visualizaciones/categorias-analytics)" = 302
python3 - <<'PY'
import json, subprocess
entry = json.load(open('package/public/react/.vite/manifest.json'))['index.html']
for file in [entry['file'], *entry.get('css', [])]:
    result = subprocess.check_output(['curl', '--max-time', '20', '-sS', '-o', '/dev/null', '-w', '%{http_code}', 'https://skyfreeshopdutyfree.com/react/' + file], text=True)
    assert result == '200', (file, result)
PY
trap - ERR
echo "DEPLOY_OK backup=$PWD/backup-before.tar.gz"
