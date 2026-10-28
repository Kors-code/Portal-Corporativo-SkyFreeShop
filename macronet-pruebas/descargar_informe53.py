"""Generate and download the native inventory report, without changing inventory."""
import io,json,sys,urllib.request,urllib.parse,zipfile,time
from pathlib import Path
from datetime import datetime,timezone,timedelta
ROOT=Path(__file__).resolve().parent
sys.path.insert(0,str(ROOT/'entrega-claude'))
from consultar_macronet import Macronet
OUT=ROOT/'inventario53'
OUT.mkdir(exist_ok=True)
config=json.loads((ROOT/'entrega-claude'/'credenciales.json').read_text(encoding='utf-8'))
# Resume the integration's own device session after a process restart.
if (OUT/'tarea-generacion.json').exists(): config['reemplazar']=True
api=Macronet(config);api.login()
user=api.request('/api/v1/app/usuarios/propio')
warehouses=api.request('/api/v1/inventarios/almacenes')
selected=[r for r in warehouses if r['clave'] in ['COLS1','COLS2']]
assert {r['clave'] for r in selected}=={'COLS1','COLS2'}
ids=sorted(r['id'] for r in selected)
start='2026-10-01T00:00:00';end='2026-10-27T23:59:59'
entity='com.macnt.inv.domain.InvKardex'
query={'camposMostrar':[],'camposOrden':[],
 'camposWhere':['|'+entity+'.fecha|>=','|'+entity+'.fecha|<=','|'+entity+'.genStatus|=','|'+entity+'.invAlmacen.id|IN'],
 'valoresWhere':[start,end,'ACTIVO',ids],
 'filtrosCalculados':[],'camposWhereExtras':[],'camposAgrupar':[],'filtros':[],'filtrosVisibles':[],'entidadesDinamicas':[],'camposSubquery':[],'consecutivoAscendente':True,'camposSubwhere':[],'valoresSubwhere':[],'mapFuncionesParametros':{},'usaDistinct':False,'agruparSelect':False,'camposHaving':[],
 'propiedades':{'filtro-por-codigos':[],'tipoFiltrado':'TODOS','fechaInicial':start,'fechaFinal':end},'maxResultados':0,'filtrosExpresion':[]}
payload={'parametros_reporte':{'fecha':datetime.now(timezone(timedelta(hours=-5))).replace(tzinfo=None,microsecond=0).isoformat(),'reimpreso':True,'usuarioId':user['id'],'configuracionAgrupacionAutomatica':{'respetarPlantilla':False,'resumidas':False,'agrupaciones':[]},'filtros_integrados':[],'orden_integrados':[],'leyenda':'','numero_copias':1},'parametros_query':query,'tipo_archivo':'EXCEL','configuracion_zpl':{},'propiedades':{},'numero_registros_por_archivo':0}
(OUT/'solicitud-generacion.json').write_text(json.dumps(payload,ensure_ascii=False,indent=2),encoding='utf-8')
statefile=OUT/'tarea-generacion-v2.json'
if statefile.exists():
    saved=json.loads(statefile.read_text(encoding='utf-8'))
    if saved.get('solicitud')!=payload['parametros_query']: raise RuntimeError('Existe una tarea para otros filtros; revisar antes de generar otra.')
    job=saved['id']
else:
    job=api.request('/reportes/generar/async/491',payload)
    if not isinstance(job,int): raise RuntimeError('ID de tarea no reconocido: '+str(job))
    statefile.write_text(json.dumps({'id':job,'solicitud':query},indent=2),encoding='utf-8')
print('TAREA',job,flush=True)
last=None
for attempt in range(180):
    state=api.request(f'/api/v1/tareas-asincronas/{job}?timeout-ms=1000&esperar-cambio=false')
    current=(state.get('estado'),state.get('porcentaje'),state.get('descripcion'))
    if current!=last: print('ESTADO',json.dumps(state,ensure_ascii=True),flush=True);last=current
    (OUT/'estado.json').write_text(json.dumps(state,ensure_ascii=False,indent=2),encoding='utf-8')
    if state.get('finalizada'): break
    time.sleep(3)
else: raise RuntimeError('La tarea sigue pendiente; volver a ejecutar para continuar sin regenerar.')
result_req=urllib.request.Request(api.base+f'/api/v1/tareas-asincronas/{job}/resultado',headers={'tenantId':config['tenantId'],'Accept':'*/*'})
with api.client.open(result_req,timeout=45) as response:
    result_text=response.read(1_000_000).decode('utf-8').strip()
    (OUT/'resultado-texto.txt').write_text(result_text,encoding='utf-8')
    try: result=json.loads(result_text)
    except ValueError: result=result_text
(OUT/'resultado.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
if not isinstance(result,str) or not result: raise RuntimeError('Resultado de tarea sin nombre de descarga: '+str(result))
path='/descargas/'+urllib.parse.quote(result,safe='')
req=urllib.request.Request(api.base+path,headers={'tenantId':config['tenantId'],'Accept':'application/octet-stream'})
with api.client.open(req,timeout=60) as response:
    raw=response.read(512_000_001)
    if len(raw)>512_000_000: raise RuntimeError('Archivo mayor de 512 MB')
    print('DESCARGA',response.status,len(raw),response.headers.get('Content-Type'),flush=True)
z=zipfile.ZipFile(io.BytesIO(raw))
if z.testzip() is not None: raise RuntimeError('ZIP corrupto')
if 'xl/workbook.xml' in z.namelist():
    files=[('Informe_53_COLS1_COLS2_2026-10-27.xlsx',raw)]
else:
    print('CONTENIDO_ZIP',z.namelist(),flush=True)
    files=[(f'Informe_53_COLS1_COLS2_2026-10-27'+('' if i==0 else '_'+str(i+1))+'.xlsx',z.read(name)) for i,name in enumerate(n for n in z.namelist() if n.lower().endswith('.xlsx'))]
if not files: raise RuntimeError('La descarga no contiene un Excel XLSX: '+str(z.namelist()))
for name,content in files:
    with zipfile.ZipFile(io.BytesIO(content)) as check:
        if check.testzip() is not None or 'xl/workbook.xml' not in check.namelist(): raise RuntimeError('Excel invalido')
    output=OUT/name;output.write_bytes(content)
    print('EXCEL_GUARDADO',str(output.resolve()),len(content),flush=True)
