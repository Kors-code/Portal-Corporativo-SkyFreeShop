"""Inspect the inventory report catalog using the authorized account."""
import json,sys
from pathlib import Path
ROOT=Path(__file__).resolve().parent
sys.path.insert(0,str(ROOT/'entrega-claude'))
from consultar_macronet import Macronet
OUT=ROOT/'inventario53'
OUT.mkdir(exist_ok=True)
config=json.loads((ROOT/'entrega-claude'/'credenciales.json').read_text(encoding='utf-8'))
api=Macronet(config)
api.login()
user=api.request('/api/v1/app/usuarios/propio')
print('USUARIO_ID',user.get('id'),flush=True)
catalog=api.request('/api/v1/reportes/plantillas/accesos?modulo=INVENTARIO&usuario-id='+str(user['id'])+'&activo=true')
(OUT/'catalogo.json').write_text(json.dumps(catalog,ensure_ascii=False,indent=2),encoding='utf-8')
print('INFORME53',json.dumps([r for r in catalog if str(r.get('codigo','')).strip()=='53'],ensure_ascii=True),flush=True)
print('CATALOGO',json.dumps([{'id':r.get('id'),'codigo':r.get('codigo'),'nombre':r.get('nombre'),'tipo':r.get('tipo')} for r in catalog],ensure_ascii=True),flush=True)
