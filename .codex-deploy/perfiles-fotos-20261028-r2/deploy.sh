#!/usr/bin/env bash
set -Eeuo pipefail
APP=/var/www/skyfree
DEPLOY=/root/skyfree-perfiles-fotos-20261028-r2
cd "$DEPLOY"
python3 - <<'PY'
import hashlib,json,pathlib,tarfile
folder=pathlib.Path('/root/skyfree-perfiles-fotos-20261028-r2'); app=pathlib.Path('/var/www/skyfree')
manifest=json.loads((folder/'manifest.json').read_text()); expected={r['path']:r for r in manifest}
with tarfile.open(folder/'remote-before-source.tar.gz') as old:
    for member in old.getmembers():
        if (app/member.name).read_bytes()!=old.extractfile(member).read(): raise RuntimeError('Live source changed: '+member.name)
with tarfile.open(folder/'update.tar.gz') as archive:
    for member in archive.getmembers():
        if not member.isfile() or member.name not in expected: raise RuntimeError('Unexpected package entry')
        data=archive.extractfile(member).read()
        if hashlib.sha256(data).hexdigest()!=expected[member.name]['sha']: raise RuntimeError('Package checksum failed')
        target=folder/'package'/member.name; target.parent.mkdir(parents=True,exist_ok=True); target.write_bytes(data)
print('PACKAGE_AND_LIVE_SOURCE_VERIFIED')
PY
php "$DEPLOY/backup-access.php"
cd "$APP"
php artisan down --retry=20
rollback() {
  trap - ERR
  php "$DEPLOY/restore-access.php" || true
  tar -xzf "$DEPLOY/remote-before-source.tar.gz" -C "$APP"
  php artisan optimize:clear || true
  php artisan config:cache || true
  php artisan up || true
  echo DEPLOY_ROLLED_BACK >&2
}
trap rollback ERR
python3 - <<'PY'
import json,pathlib,os,shutil
folder=pathlib.Path('/root/skyfree-perfiles-fotos-20261028-r2'); app=pathlib.Path('/var/www/skyfree')
for item in json.loads((folder/'manifest.json').read_text()):
    target=app/item['path']; target.parent.mkdir(parents=True,exist_ok=True)
    staging=target.with_name(target.name+'.codex-new'); shutil.copyfile(folder/'package'/item['path'],staging)
    staging.chmod(0o644); shutil.chown(staging,user='root',group='www-data'); os.replace(staging,target)
print('CODE_INSTALLED')
PY
php artisan optimize:clear
for migration in 2026_10_28_000001_restructure_budget_access 2026_10_28_000002_split_discipline_access 2026_10_28_000003_add_profile_photo_path_to_users 2026_10_28_000004_allow_current_user_roles; do
  php artisan migrate --force --path="database/migrations/$migration.php"
done
php artisan access:reset-role-bases --legacy=administrativo --budget-admins --assignment-map="$DEPLOY/role-map.json"
php artisan access:reset-role-bases --apply --legacy=administrativo --budget-admins --assignment-map="$DEPLOY/role-map.json"
install -d -o www-data -g www-data -m 750 "$APP/storage/app/private/profile-photos"
php artisan config:cache
php artisan route:cache
php artisan view:clear
php "$DEPLOY/verify.php"
php artisan up
test "$(curl --max-time 25 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
test "$(curl --max-time 25 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/login)" = 200
python3 - <<'PY'
import json,pathlib,subprocess
root=pathlib.Path('/var/www/skyfree/public/react'); entry=json.loads((root/'.vite/manifest.json').read_text())['index.html']
for name in [entry['file'],*entry.get('css',[])]:
    data=subprocess.check_output(['curl','--fail','--max-time','30','-sS','https://skyfreeshopdutyfree.com/react/'+name])
    if data!=(root/name).read_bytes(): raise RuntimeError('Public asset mismatch: '+name)
print('PUBLIC_ASSETS_MATCH')
PY
trap - ERR
echo DEPLOY_OK
