"""Test the read-only sales query POST found in installed client bytecode."""
import json,os
from pathlib import Path
import probar_api as api

OUT=Path(__file__).resolve().parent/'analisis-instalacion'
api.OUT=OUT
payload={'tiposOperacionIds':[4],'tiposDocumentoIds':[],'monedasIds':[1,2,3],'estatus':['ACTIVO'],'desdeFecha':'2026-10-01T00:00:00','hastaFecha':'2026-10-03T23:59:59','comentario':'','folio':'MDP000000120421'}
suffix=''
if os.environ.get('MACRO_QUERY_FULL')=='1':
    payload.pop('folio')
    suffix='-rango'
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if api.request('/login',login,tenant='COLOMBIA')[0]==200:
    s,b=api.request('/consulta/ventas/articulos',payload,tenant='COLOMBIA')
    (OUT/('consulta-articulos-solicitud'+suffix+'.json')).write_text(json.dumps(payload,ensure_ascii=False,indent=2),encoding='utf-8')
    (OUT/('consulta-articulos-respuesta'+suffix+'.json')).write_text(json.dumps({'status':s,'body':b},ensure_ascii=False,indent=2),encoding='utf-8')
    if s==200 and isinstance(b,dict):
        print('ESTRUCTURA',json.dumps({k:(len(v) if isinstance(v,list) else v) for k,v in b.items() if k not in ('valores',)},ensure_ascii=True)[:9000],flush=True)
        print('FILAS',len(b.get('valores',[])),flush=True)
(OUT/('prueba-http-consulta'+suffix+'.json')).write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
