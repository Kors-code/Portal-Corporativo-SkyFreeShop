import os,json
from urllib.parse import urlencode
from pathlib import Path
import probar_api as api
api.OUT=Path(__file__).resolve().parent/'captura2-2026-10-22'
data={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if api.request('/login',data,tenant='COLOMBIA')[0]==200:
    for q in [{'venta-id':513902},{'venta-id[in]':'513902,513901'}]:
        path='/api/v1/ventas/partidas?'+urlencode({'limit':20,'offset':0,**q})
        s,b=api.request(path,tenant='COLOMBIA')
        if s==200 and isinstance(b,list): print('MATCH',json.dumps([{'id':r.get('id'),'venta_id':r.get('venta_id'),'articulo_id':r.get('articulo_id'),'cantidad':r.get('cantidad'),'importe_neto':r.get('importe_neto')} for r in b]),flush=True)
(api.OUT/'resultados-filtro-partidas.json').write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
