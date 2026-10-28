import copy,io,json,sys,time,urllib.request,urllib.parse,zipfile
from pathlib import Path
from datetime import datetime,timezone,timedelta
ROOT=Path(__file__).resolve().parent
sys.path.insert(0,str(ROOT/'entrega-claude'))
from consultar_macronet import Macronet
OUT=ROOT/'inventario53'
cfg=json.loads((ROOT/'entrega-claude'/'credenciales.json').read_text(encoding='utf-8'))
cfg['reemplazar']=True
api=Macronet(cfg);api.login()
base=json.loads((OUT/'solicitud-generacion.json').read_text(encoding='utf-8'))
jobs={}
for code,wid in [('COLS1',3),('COLS2',4)]:
    payload=copy.deepcopy(base)
    payload['parametros_query']['valoresWhere'][3]=[wid]
    payload['parametros_query']['propiedades']['almacen']=code
    payload['parametros_reporte']['fecha']=datetime.now(timezone(timedelta(hours=-5))).replace(tzinfo=None,microsecond=0).isoformat()
    statefile=OUT/('tarea-'+code+'.json')
    if statefile.exists():
        job=json.loads(statefile.read_text(encoding='utf-8'))['id']
    else:
        job=api.request('/reportes/generar/async/491',payload)
        statefile.write_text(json.dumps({'id':job,'payload':payload},indent=2),encoding='utf-8')
    jobs[code]=job
    print('TAREA',code,job,flush=True)
pending=set(jobs);last={}
for attempt in range(240):
    for code in sorted(pending.copy()):
        job=jobs[code]
        state=api.request(f'/api/v1/tareas-asincronas/{job}?timeout-ms=1000&esperar-cambio=false')
        signature=(state.get('descripcion'),state.get('porcentaje'),state.get('finalizada'))
        if signature!=last.get(code): print('ESTADO',code,json.dumps(state,ensure_ascii=True),flush=True);last[code]=signature
        (OUT/('estado-'+code+'.json')).write_text(json.dumps(state,ensure_ascii=False,indent=2),encoding='utf-8')
        if not state.get('finalizada'): continue
        req=urllib.request.Request(api.base+f'/api/v1/tareas-asincronas/{job}/resultado',headers={'tenantId':cfg['tenantId']})
        with api.client.open(req,timeout=45) as response: name=response.read(1_000_000).decode('utf-8').strip()
        (OUT/('resultado-'+code+'.txt')).write_text(name,encoding='utf-8')
        try: name=json.loads(name)
        except ValueError: pass
        if not isinstance(name,str) or not name: raise RuntimeError('No hay descarga para '+code)
        req=urllib.request.Request(api.base+'/descargas/'+urllib.parse.quote(name,safe=''),headers={'tenantId':cfg['tenantId']})
        with api.client.open(req,timeout=60) as response: raw=response.read(512_000_001)
        if len(raw)>512_000_000: raise RuntimeError('Descarga demasiado grande')
        with zipfile.ZipFile(io.BytesIO(raw)) as archive:
            assert archive.testzip() is None
            if 'xl/workbook.xml' in archive.namelist(): content=raw
            else:
                files=[n for n in archive.namelist() if n.lower().endswith('.xlsx')]
                if len(files)!=1: raise RuntimeError('Cantidad de archivos inesperada: '+str(files))
                content=archive.read(files[0])
        with zipfile.ZipFile(io.BytesIO(content)) as workbook:
            assert workbook.testzip() is None and 'xl/workbook.xml' in workbook.namelist()
        target=OUT/f'Informe_53_{code}_2026-10-27.xlsx'
        target.write_bytes(content)
        print('DESCARGADO',str(target.resolve()),len(content),flush=True)
        pending.remove(code)
    if not pending: break
    time.sleep(3)
else: raise RuntimeError('Generacion pendiente: '+str(pending))
