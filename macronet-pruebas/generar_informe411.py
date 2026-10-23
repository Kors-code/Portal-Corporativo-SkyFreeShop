"""Reproduce the captured report request for October 1–3; no secrets on disk."""
import json, os, urllib.request, urllib.error, http.cookiejar
from pathlib import Path

OUT = Path(__file__).resolve().parent / 'informe-411-octubre-01-03'
OUT.mkdir(exist_ok=True)
base = 'http://74.208.89.166:8080'
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
headers = {'tenantId':'COLOMBIA','pid':'1','pcName':'Desktop','tipoAcceso':'ESCRITORIO','Content-Type':'application/json'}
def call(path, body=None):
    req=urllib.request.Request(base+path,data=json.dumps(body).encode() if body is not None else None,headers=headers)
    try: r=client.open(req,timeout=45)
    except urllib.error.HTTPError as e: r=e
    raw=r.read(20_000_000)
    safe_headers={k:v for k,v in r.headers.items() if k.lower() not in ('set-cookie','session','authorization')}
    print(json.dumps({'method':req.get_method(),'path':path,'status':r.code,'headers':safe_headers,'bytes':len(raw),'preview':raw[:1000].decode(errors='replace') if not raw.startswith(b'PK') else '[XLSX/ZIP]'},ensure_ascii=True),flush=True)
    return r.code,raw,safe_headers

root='com.macnt.ven.domain.VenDetalle.venEncabezado.'
operation=root+'venTipoOperacion.id'
statusfield=root+'statusFiltrado'
def value(v,field=False): return {'@type':'WhereNodoValor','valor':v,'esCampo':field}
where={'nodos':[{'@type':'WhereNodoRamaje','and':True,'ramas':[{'@type':'WhereNodoRamaje','and':False,'ramas':[
 {'@type':'WhereNodoComparacion','and':True,'nodoA':value(operation,True),'operador':'IGUAL','nodoB':value(4)},
 {'@type':'WhereNodoComparacion','and':True,'nodoA':value(statusfield,True),'operador':'IN','nodoB':value(['ACTIVO'])}]}]}],
 'nodosCampo':[value(operation,True),value(statusfield,True)],'valorNodosCampo':[operation,statusfield],
 'fragmentoWhereQuery':f"((({operation} = 4) AND ({statusfield} IN ('ACTIVO'))))"}
payload={'parametros_reporte':{'fecha':'2026-10-21T16:04:18','reimpreso':True,'usuarioId':123,'configuracionAgrupacionAutomatica':{'respetarPlantilla':False,'resumidas':False,'agrupaciones':[]},'filtros_integrados':[],'orden_integrados':[],'leyenda':'','numero_copias':1},
 'parametros_query':{'camposMostrar':[],'camposOrden':[],
 'camposWhere':['|'+root+'genMoneda.claveMonedaSat|IN','|'+root+'fecha|>=','|'+root+'fecha|<='],
 'valoresWhere':[['COP','USD','EUR'],'2026-10-01T00:00:00','2026-10-03T23:59:59'],
 'filtrosCalculados':[],'camposWhereExtras':[],'whereRaiz':where,'camposAgrupar':[],'filtros':[],'filtrosVisibles':[],'entidadesDinamicas':[],'camposSubquery':[],'consecutivoAscendente':True,'camposSubwhere':[],'valoresSubwhere':[],'mapFuncionesParametros':{},'usaDistinct':False,'agruparSelect':False,'camposHaving':[],
 'propiedades':{'tipos-documentos':[],'estatus':['ACTIVO'],'isAnalisisClienteEntrega':False,'tipos-operaciones':['NOTA DE VENTA']},'maxResultados':0,'filtrosExpresion':[]},
 'tipo_archivo':'EXCEL','configuracion_zpl':{},'propiedades':{},'numero_registros_por_archivo':0}
(OUT/'solicitud.json').write_text(json.dumps(payload,ensure_ascii=False,indent=2),encoding='utf-8')
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
login_status=call('/login',login)[0]
if login_status==200 and os.environ.get('REPORT_JOB'):
    job=os.environ['REPORT_JOB']
    checks=[]
    for path in [f'/reportes/estado/{job}',f'/reportes/descargar/{job}',f'/reportes/async/{job}',f'/reportes/generar/async/{job}',f'/reportes/generados/{job}',f'/reportes/archivos/{job}']:
        code,raw,h=call(path)
        checks.append({'path':path,'status':code,'headers':h,'body':raw.decode(errors='replace') if not raw.startswith(b'PK') else '[ZIP]'})
        if raw.startswith(b'PK'):
            (OUT/'informe-411-2026-10-01-al-03.xlsx').write_bytes(raw)
            break
    (OUT/'comprobaciones-descarga.json').write_text(json.dumps(checks,ensure_ascii=False,indent=2),encoding='utf-8')
elif login_status==200 and not os.environ.get('REPORT_JOB'):
    code,raw,h=call('/reportes/generar/async/411',payload)
    (OUT/'respuesta-generacion.json').write_text(json.dumps({'status':code,'headers':h,'body':raw.decode(errors='replace') if not raw.startswith(b'PK') else '[ZIP]'},indent=2,ensure_ascii=False),encoding='utf-8')
    if raw.startswith(b'PK'): (OUT/'informe-411-2026-10-01-al-03.xlsx').write_bytes(raw)
