#!/usr/bin/env bash
set -euo pipefail
APP=/var/www/skyfree
cd /root/skyfree-whatsapp-category-projection-20261022
mkdir package
tar -xzf update.tar.gz -C package
php -l package/app/Services/CategorySalesProjectionService.php
php -l package/app/Http/Controllers/Api/VisualizationController.php
python3 - <<'PY'
import json, pathlib
p = pathlib.Path('package/public/react')
entry = json.loads((p / '.vite/manifest.json').read_text())['index.html']
for file in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
    assert (p / file).is_file(), file
PY
test "$(sha256sum "$APP/app/Http/Controllers/Api/VisualizationController.php" | cut -d' ' -f1)" = 2e8b3a2b9cfc1d665821abb4de33c8d20387d5fc769644ffa26b02b26a44a4d2
grep -q 'index-DtS22d79.js' "$APP/public/react/.vite/manifest.json"
test ! -e "$APP/app/Services/CategorySalesProjectionService.php"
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
for route, method in [
    ('ventas-tiendas/whatsapp/send', 'sendStoreSalesWhatsappReport'),
    ('ventas-tiendas/whatsapp/queue', 'queueStoreSalesWhatsappReport'),
    ('ventas-asesores/whatsapp/send', 'sendAdvisorSalesWhatsappReport'),
    ('ventas-asesores/whatsapp/queue', 'queueAdvisorSalesWhatsappReport'),
    ('daily-whatsapp/send', 'sendWhatsappDailyReport'),
    ('daily-whatsapp/queue', 'queueWhatsappDailyReport'),
]:
    old = ("Route::post('visualizaciones/" + route + "', [VisualizationController::class, '" + method + "'])\r\n            ->middleware('permission:visualizations.view');").encode()
    if old not in data: old = old.replace(b'\r\n', b'\n')
    assert data.count(old) == 1, route
    new = old.replace(b"->middleware('permission:visualizations.view');", b"->middleware(['permission:visualizations.view', 'ensure.role:super_admin']);")
    data = data.replace(old, new, 1)
st = p.stat()
tmp = p.with_name('web.php.codex-new')
tmp.write_bytes(data)
os.chmod(tmp, st.st_mode)
os.chown(tmp, st.st_uid, st.st_gid)
os.replace(tmp, p)
PY
php -l "$APP/routes/web.php"
for file in app/Services/CategorySalesProjectionService.php app/Http/Controllers/Api/VisualizationController.php; do
  install -o root -g www-data -m 640 "package/$file" "$APP/$file.codex-new"
  mv -f "$APP/$file.codex-new" "$APP/$file"
done
for asset in package/public/react/assets/*; do
  install -o root -g www-data -m 644 "$asset" "$APP/public/react/assets/$(basename "$asset")"
done
for file in .vite/manifest.json index.html; do
  install -o root -g www-data -m 644 "package/public/react/$file" "$APP/public/react/$file.codex-new"
  mv -f "$APP/public/react/$file.codex-new" "$APP/public/react/$file"
done
(cd "$APP" && runuser -u www-data -- php artisan route:cache)
php verify-roles.php
php verify-data.php --live
systemctl reload php8.3-fpm
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
python3 - <<'PY'
import json, subprocess
entry = json.load(open('package/public/react/.vite/manifest.json'))['index.html']
for file in [entry['file'], *entry.get('css', [])]:
    result = subprocess.check_output(['curl', '--max-time', '20', '-sS', '-o', '/dev/null', '-w', '%{http_code}', 'https://skyfreeshopdutyfree.com/react/' + file], text=True)
    assert result == '200', (file, result)
PY
trap - ERR
echo "DEPLOY_OK backup=$PWD/backup-before.tar.gz"
