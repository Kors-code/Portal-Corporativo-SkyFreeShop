import hashlib, json, pathlib, subprocess, tarfile

root = pathlib.Path(__file__).resolve().parents[2]
folder = pathlib.Path(__file__).parent
changed = subprocess.check_output(['git', 'diff', '--name-only', '--', 'Backend'], cwd=root, text=True).splitlines()
new = subprocess.check_output(['git', 'ls-files', '--others', '--exclude-standard', 'Backend'], cwd=root, text=True).splitlines()
paths = sorted({p for p in changed + new if p.startswith(('Backend/app/', 'Backend/bootstrap/', 'Backend/config/', 'Backend/database/migrations/', 'Backend/routes/', 'Backend/resources/views/')) and (root/p).is_file()})
paths += ['Backend/' + p.relative_to(root/'Backend').as_posix() for p in (root/'Backend/public/react').rglob('*') if p.is_file()]
paths = sorted(set(paths))
sha = lambda data: hashlib.sha256(data).hexdigest()
manifest = []
with tarfile.open(folder/'update.tar.gz', 'w:gz') as archive:
    for path in paths:
        data = (root/path).read_bytes()
        old = subprocess.run(['git', 'show', 'HEAD:'+path], cwd=root, capture_output=True)
        manifest.append({'path': path.removeprefix('Backend/'), 'sha': sha(data), 'normalized_sha': sha(data.replace(b'\r\n', b'\n')), 'base_sha': sha(old.stdout.replace(b'\r\n', b'\n')) if old.returncode == 0 else None})
        archive.add(root/path, arcname=path.removeprefix('Backend/'))
(folder/'manifest.json').write_text(json.dumps(manifest, indent=2), encoding='utf-8')
print(json.dumps({'files': len(paths), 'package_bytes': (folder/'update.tar.gz').stat().st_size}))
