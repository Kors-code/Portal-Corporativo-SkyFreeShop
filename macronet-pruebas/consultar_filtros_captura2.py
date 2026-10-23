import json, os
from pathlib import Path
from urllib.parse import urlencode
import probar_api as api
api.OUT=Path(__file__).resolve().parent/'captura2-2026-10-22'
api.OUT.mkdir(exist_ok=True)
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
q={'limit':2,'offset':0,'fecha[gte]':'2026-10-01T00:00:00','fecha[lte]':'2026-10-03T23:59:59'}
if api.request('/login',login,tenant='COLOMBIA')[0]==200:
    for path in ['/api/v1/recursos/fuentes-datos?fuente=REPORTES_VEN_ARTICULOS','/api/v1/ventas/documentos?'+urlencode(q)]:
        s,b=api.request(path,tenant='COLOMBIA')
        if s==200 and isinstance(b,list) and b:
            print('SAMPLE',json.dumps(b[:2],ensure_ascii=True)[:7000],flush=True)
        elif s==200 and isinstance(b,dict): print('FIELDS',list(b),flush=True)
(api.OUT/'resultados.json').write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
