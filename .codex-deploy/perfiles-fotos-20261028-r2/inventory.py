import hashlib, json, pathlib, tarfile
folder = pathlib.Path('/root/skyfree-perfiles-fotos-20261028-r2')
app = pathlib.Path('/var/www/skyfree')
manifest = json.loads((folder/'manifest.json').read_text())
result = []
with tarfile.open(folder/'remote-before-source.tar.gz', 'w:gz') as archive:
    for item in manifest:
        path = app/item['path']
        if not path.is_file():
            status = 'absent'
        else:
            archive.add(path, arcname=item['path'])
            sha = hashlib.sha256(path.read_bytes().replace(b'\r\n', b'\n')).hexdigest()
            status = 'same' if sha == item['normalized_sha'] else 'base' if sha == item['base_sha'] else 'different'
        result.append({'path': item['path'], 'status': status})
(folder/'inventory.json').write_text(json.dumps(result, indent=2))
(folder/'remote-before-source.tar.gz').chmod(0o600)
print(json.dumps(result, indent=2))
