import json,pathlib,tarfile
root=pathlib.Path(__file__).resolve().parents[2]; folder=pathlib.Path(__file__).parent; backend=root/'Backend'
files=['routes/web.php','resources/views/portal.blade.php','resources/views/vacantes/inicio.blade.php','resources/views/usuarios/ver_perfil.blade.php']
files += [p.relative_to(backend).as_posix() for p in (backend/'public/react').rglob('*') if p.is_file()]
with tarfile.open(folder/'update.tar.gz','w:gz') as archive:
    for name in files: archive.add(backend/name,arcname=name)
(folder/'files.json').write_text(json.dumps(files),encoding='utf-8')
print('Packaged files:',len(files))
