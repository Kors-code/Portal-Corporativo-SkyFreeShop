#!/usr/bin/env bash
set -Eeuo pipefail
APP=/var/www/skyfree
cd /root/skyfree-commissions-range-menu-20261023
mkdir -p package
tar -xzf update.tar.gz -C package
grep -q 'index-ClWzXmXq.js' "$APP/public/react/.vite/manifest.json"
test "$(sha256sum "$APP/app/Http/Controllers/Api/CommissionReportController.php" | cut -d' ' -f1)" = 86b77fa6cf568fbf5c3b203da9909e6ca7beda5ba4c9b890b6fdb2a0fcf469bf
python3 - <<'PYREMOTE'
import json,pathlib
p=pathlib.Path('package/public/react')
e=json.loads((p/'.vite/manifest.json').read_text())['index.html']
for asset in [e['file'],*e.get('css',[]),*e.get('assets',[])]:
 assert (p/asset).is_file(),asset
assert 'Selecciona de este día a este día' in (p/e['file']).read_text()
PYREMOTE
test ! -e backup-before.tar.gz
tar -czf backup-before.tar.gz -C "$APP" public/react/.vite/manifest.json public/react/index.html
chmod 600 backup-before.tar.gz
rollback() {
 trap - ERR
 tar -xzf backup-before.tar.gz -C "$APP"
 (cd "$APP" && runuser -u www-data -- php artisan view:clear)
 echo DEPLOY_ROLLED_BACK >&2
}
trap rollback ERR
for asset in package/public/react/assets/*; do
 install -o root -g www-data -m 644 "$asset" "$APP/public/react/assets/$(basename "$asset")"
done
for file in .vite/manifest.json index.html; do
 install -o root -g www-data -m 644 "package/public/react/$file" "$APP/public/react/$file.codex-new"
 mv -f "$APP/public/react/$file.codex-new" "$APP/public/react/$file"
done
(cd "$APP" && runuser -u www-data -- php artisan view:clear)
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
python3 - <<'PYREMOTE'
import json,subprocess
from pathlib import Path
p=Path('package/public/react')
e=json.loads((p/'.vite/manifest.json').read_text())['index.html']
for asset in [e['file'],*e.get('css',[])]:
 data=subprocess.check_output(['curl','--fail','--max-time','30','-sS','https://skyfreeshopdutyfree.com/react/'+asset])
 assert data==(p/asset).read_bytes(),asset
print('PUBLIC_ASSETS_MATCH')
PYREMOTE
php /root/skyfree-category-analytics-page-20261022/verify.php --live
test "$(sha256sum "$APP/app/Http/Controllers/Api/CommissionReportController.php" | cut -d' ' -f1)" = 86b77fa6cf568fbf5c3b203da9909e6ca7beda5ba4c9b890b6fdb2a0fcf469bf
trap - ERR
echo "DEPLOY_OK backup=$PWD/backup-before.tar.gz"
