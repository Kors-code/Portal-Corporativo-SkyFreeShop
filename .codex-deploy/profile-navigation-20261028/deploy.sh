#!/usr/bin/env bash
set -Eeuo pipefail
APP=/var/www/skyfree
DEPLOY=/root/skyfree-profile-navigation-20261028
cd "$DEPLOY"
python3 - <<'PY'
import json,pathlib,tarfile
folder=pathlib.Path('/root/skyfree-profile-navigation-20261028'); app=pathlib.Path('/var/www/skyfree'); files=json.loads((folder/'files.json').read_text())
assert not (folder/'backup-before.tar.gz').exists()
with tarfile.open(folder/'backup-before.tar.gz','w:gz') as backup:
    for name in files:
        if (app/name).is_file(): backup.add(app/name,arcname=name)
(folder/'backup-before.tar.gz').chmod(0o600)
with tarfile.open(folder/'update.tar.gz') as archive:
    for member in archive.getmembers():
        assert member.isfile() and member.name in files
        target=folder/'package'/member.name; target.parent.mkdir(parents=True,exist_ok=True); target.write_bytes(archive.extractfile(member).read())
PY
cd "$APP"
php artisan down --retry=15
rollback() {
  trap - ERR
  tar -xzf "$DEPLOY/backup-before.tar.gz" -C "$APP"
  php artisan route:cache || true
  php artisan view:clear || true
  php artisan up || true
  echo NAVIGATION_ROLLED_BACK >&2
}
trap rollback ERR
python3 - <<'PY'
import json,os,pathlib,shutil
folder=pathlib.Path('/root/skyfree-profile-navigation-20261028'); app=pathlib.Path('/var/www/skyfree')
for name in json.loads((folder/'files.json').read_text()):
    target=app/name; target.parent.mkdir(parents=True,exist_ok=True)
    staging=target.with_name(target.name+'.codex-new'); shutil.copyfile(folder/'package'/name,staging)
    staging.chmod(0o644); shutil.chown(staging,user='root',group='www-data'); os.replace(staging,target)
PY
php artisan route:cache
php artisan view:clear
php artisan up
test "$(curl --max-time 25 -sS -o /dev/null -w '%{http_code}' https://skyfreeshopdutyfree.com/up)" = 200
python3 - <<'PY'
import pathlib,json,subprocess
root=pathlib.Path('/var/www/skyfree/public/react'); entry=json.loads((root/'.vite/manifest.json').read_text())['index.html']
for name in [entry['file'],*entry.get('css',[])]:
    data=subprocess.check_output(['curl','--fail','--max-time','30','-sS','https://skyfreeshopdutyfree.com/react/'+name])
    assert data==(root/name).read_bytes()
print('PUBLIC_NAVIGATION_ASSETS_MATCH')
PY
trap - ERR
echo NAVIGATION_DEPLOY_OK
