#!/usr/bin/env bash
set -euo pipefail
APP=/var/www/skyfree
cd /root/skyfree-whatsapp-super-admin-20261022
mkdir package
tar -xzf frontend.tar.gz -C package
python3 - <<'PY'
import json, pathlib
p = pathlib.Path('package')
entry = json.loads((p / '.vite/manifest.json').read_text())['index.html']
for file in [entry['file'], *entry.get('css', []), *entry.get('assets', [])]:
    assert (p / file).is_file(), file
PY
test "$(sha256sum "$APP/public/react/assets/index-DkfO2Uas.js" | cut -d' ' -f1)" = 145909aeb8ac768e9dd779148b3ab94a27f3864c121ad067fc2cc469a26f7589
grep -q 'index-DkfO2Uas.js' "$APP/public/react/.vite/manifest.json"
tar -czf backup-before.tar.gz -C "$APP" routes/web.php public/react/.vite/manifest.json public/react/index.html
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
old = b"Route::post('visualizaciones/daily-whatsapp/send-to-recipients', [VisualizationController::class, 'sendWhatsappDailyNumberReport'])\r\n            ->middleware('permission:visualizations.view');"
if old not in data:
    old = old.replace(b'\r\n', b'\n')
assert data.count(old) == 1, 'Expected exactly one route match'
new = old.replace(b"->middleware('permission:visualizations.view');", b"->middleware(['permission:visualizations.view', 'ensure.role:super_admin']);")
st = p.stat()
tmp = p.with_name('web.php.codex-new')
tmp.write_bytes(data.replace(old, new, 1))
os.chmod(tmp, st.st_mode)
os.chown(tmp, st.st_uid, st.st_gid)
os.replace(tmp, p)
PY
php -l "$APP/routes/web.php"
for asset in package/assets/*; do
  install -o root -g www-data -m 644 "$asset" "$APP/public/react/assets/$(basename "$asset")"
done
for file in .vite/manifest.json index.html; do
  install -o root -g www-data -m 644 "package/$file" "$APP/public/react/$file.codex-new"
  mv -f "$APP/public/react/$file.codex-new" "$APP/public/react/$file"
done
(cd "$APP" && runuser -u www-data -- php artisan route:cache)
php verify.php
systemctl reload php8.3-fpm
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
python3 - <<'PY'
import json, subprocess
entry = json.load(open('package/.vite/manifest.json'))['index.html']
for file in [entry['file'], *entry.get('css', [])]:
    status = subprocess.check_output(['curl', '--max-time', '20', '-sS', '-o', '/dev/null', '-w', '%{http_code}', 'https://skyfreeshopdutyfree.com/react/' + file], text=True)
    assert status == '200', (file, status)
PY
trap - ERR
echo "DEPLOY_OK backup=$PWD/backup-before.tar.gz"
