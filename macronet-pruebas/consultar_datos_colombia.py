"""Read existing task metadata and a bounded sales sample; never generate a report."""
import os, json
from probar_api import request, results, OUT

login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if request('/login',login,tenant='COLOMBIA')[0]==200:
    for path in ['/api/v1/tareas-asincronas/477?timeout-ms=1000&esperar-cambio=false', '/api/v1/ventas/documentos?limit=1&offset=0']:
        status,body=request(path,tenant='COLOMBIA')
        if status==200:
            if isinstance(body,dict):
                print(json.dumps({'task_metadata':body},ensure_ascii=True)[:6000],flush=True)
            elif isinstance(body,list) and body:
                print(json.dumps({'sample_fields':list(body[0]),'sample_id':body[0].get('id'),'sample_date':body[0].get('fecha')},ensure_ascii=True),flush=True)
(OUT/'pruebas-datos-colombia.json').write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')
