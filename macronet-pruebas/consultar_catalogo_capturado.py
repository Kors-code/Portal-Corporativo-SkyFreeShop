"""Consult only catalog GET routes observed in the user's capture."""
import json, os
from pathlib import Path
import probar_api as api

api.OUT=Path(__file__).resolve().parent/'catalogo-captura-2026-10-22'
api.OUT.mkdir(exist_ok=True)
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if api.request('/login',login,tenant='COLOMBIA')[0]==200:
    for path in ['/api/v1/reportes/plantillas/411']:
        code,body=api.request(path,tenant='COLOMBIA')
        if code==200:
            if isinstance(body,list):
                print('CATALOGO', json.dumps(body,ensure_ascii=True)[:18000],flush=True)
            elif isinstance(body,dict): print('CAMPOS',list(body),flush=True)
(api.OUT/'resultados-plantilla.json').write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
