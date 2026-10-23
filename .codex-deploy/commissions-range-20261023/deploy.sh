#!/usr/bin/env bash
set -Eeuo pipefail
APP=/var/www/skyfree
cd /root/skyfree-commissions-range-20261023
mkdir -p package
tar -xzf update.tar.gz -C package
php -l package/app/Http/Controllers/Api/CommissionReportController.php
test "$(sha256sum "$APP/app/Http/Controllers/Api/CommissionReportController.php" | cut -d' ' -f1)" = 8fdedb41226ccdd76ee16853cc81135453460295f9c48774167d7c7247d99f3f
grep -q 'index-olfDuO9W.js' "$APP/public/react/.vite/manifest.json"
python3 - <<'PYREMOTE'
import json,pathlib
p=pathlib.Path('package/public/react')
e=json.loads((p/'.vite/manifest.json').read_text())['index.html']
for asset in [e['file'],*e.get('css',[]),*e.get('assets',[])]:
 assert (p/asset).is_file(),asset
PYREMOTE
tar -czf backup-before.tar.gz -C "$APP" app/Http/Controllers/Api/CommissionReportController.php public/react/.vite/manifest.json public/react/index.html
chmod 600 backup-before.tar.gz
rollback() {
  trap - ERR
  tar -xzf backup-before.tar.gz -C "$APP"
  systemctl reload php8.3-fpm
  echo DEPLOY_ROLLED_BACK >&2
}
trap rollback ERR
install -o root -g www-data -m 640 package/app/Http/Controllers/Api/CommissionReportController.php "$APP/app/Http/Controllers/Api/CommissionReportController.php.codex-new"
mv -f "$APP/app/Http/Controllers/Api/CommissionReportController.php.codex-new" "$APP/app/Http/Controllers/Api/CommissionReportController.php"
for asset in package/public/react/assets/*; do
 install -o root -g www-data -m 644 "$asset" "$APP/public/react/assets/$(basename "$asset")"
done
for file in .vite/manifest.json index.html; do
 install -o root -g www-data -m 644 "package/public/react/$file" "$APP/public/react/$file.codex-new"
 mv -f "$APP/public/react/$file.codex-new" "$APP/public/react/$file"
done
systemctl reload php8.3-fpm
(cd "$APP" && runuser -u www-data -- php artisan view:clear)
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 20 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
python3 - <<'PYREMOTE'
import json,subprocess
e=json.load(open('package/public/react/.vite/manifest.json'))['index.html']
for asset in [e['file'],*e.get('css',[])]:
 code=subprocess.check_output(['curl','--max-time','20','-sS','-o','/dev/null','-w','%{http_code}','https://skyfreeshopdutyfree.com/react/'+asset],text=True)
 assert code=='200',(asset,code)
print('ASSETS_HTTP_OK')
PYREMOTE
php verify.php --live
php /root/skyfree-category-analytics-page-20261022/verify.php --live
trap - ERR
echo "DEPLOY_OK backup=$PWD/backup-before.tar.gz"
