"""Read sales for October 19 and reconcile COLS1/COLS2 totals."""
import json,os
from pathlib import Path
from urllib.parse import urlencode
from collections import defaultdict
from decimal import Decimal
import probar_api as api

OUT=Path(__file__).resolve().parent/'ventas-colombia-2026-10-19'
OUT.mkdir(exist_ok=True)
api.OUT=OUT
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if api.request('/login',login,tenant='COLOMBIA')[0]!=200: raise RuntimeError('Login fallido')
catalogs={}
for name,path in [('almacenes','/api/v1/inventarios/almacenes'),('monedas','/api/v1/generales/monedas')]:
    s,b=api.request(path,tenant='COLOMBIA')
    if s!=200 or not isinstance(b,list): raise RuntimeError('Fallo catalogo '+name)
    catalogs[name]=b
    if name=='almacenes': print('ALMACENES',json.dumps([{k:r.get(k) for k in ['id','clave','nombre','sucursal_id']} for r in b],ensure_ascii=True),flush=True)

payload={'tiposOperacionIds':[4],'tiposDocumentoIds':[],'monedasIds':[r['id'] for r in catalogs['monedas']],'estatus':['ACTIVO'],'desdeFecha':'2026-10-19T00:00:00','hastaFecha':'2026-10-19T23:59:59','comentario':''}
s,b=api.request('/consulta/ventas/articulos',payload,tenant='COLOMBIA')
if s!=200 or not isinstance(b,dict) or 'valores' not in b: raise RuntimeError('Fallo consulta directa')
(OUT/'consulta-original.json').write_text(json.dumps(b,ensure_ascii=False,indent=2),encoding='utf-8')
(OUT/'solicitud.json').write_text(json.dumps(payload,ensure_ascii=False,indent=2),encoding='utf-8')
columns=b['encabezados']
if len(columns)!=len(set(columns)) or not all(len(r)==len(columns) for r in b['valores']): raise RuntimeError('Columnas invalidas')
lines=[dict(zip(columns,r)) for r in b['valores']]
docs=[];seen=set()
for offset in range(0,10000,200):
    q={'limit':200,'offset':offset,'fecha[gte]':payload['desdeFecha'],'fecha[lte]':payload['hastaFecha']}
    s,page=api.request('/api/v1/ventas/documentos?'+urlencode(q),tenant='COLOMBIA')
    if s!=200 or not isinstance(page,list): raise RuntimeError('Fallo documentos')
    if not page: break
    for r in page:
        if r['id'] in seen or not r['fecha'].startswith('2026-10-19'): raise RuntimeError('ID o fecha incorrecto')
        seen.add(r['id']);docs.append(r)
else: raise RuntimeError('Limite de seguridad')
(OUT/'documentos.json').write_text(json.dumps(docs,ensure_ascii=False,indent=2),encoding='utf-8')
active={r['id']:r for r in docs if r.get('tipo_operacion_id')==4 and r.get('status_filtrado',r.get('estatus'))=='ACTIVO'}
if {r['IDVEN'] for r in lines}!=set(active): raise RuntimeError('Diferentes IDs de ventas entre rutas')
if len({r['ID'] for r in lines})!=len(lines): raise RuntimeError('Partidas duplicadas')
cur={r['id']:r['clave_moneda_sat'] for r in catalogs['monedas']}
warehouses={r['id']:r for r in catalogs['almacenes']}
by_sale=defaultdict(lambda:Decimal(0))
for r in lines:
    by_sale[r['IDVEN']]+=Decimal(str(r['Total']))
    r['fecha_documento']=active[r['IDVEN']]['fecha']
    r['almacen_clave']=warehouses[active[r['IDVEN']]['almacen_id']]['clave']
    if r['Moneda']!=cur[active[r['IDVEN']]['moneda_id']]: raise RuntimeError('Moneda incompatible')
diff=[i for i in active if abs(by_sale[i]-Decimal(str(active[i]['total'])))>Decimal('0.02')]
if diff: raise RuntimeError('Importes sin conciliar: '+str(diff))
summary=[]
for code in ['COLS1','COLS2']:
    ids={i for i,r in warehouses.items() if r.get('clave','').strip().upper()==code}
    if not ids: raise RuntimeError('Codigo de almacen no encontrado: '+code)
    selected=[r for r in active.values() if r['almacen_id'] in ids]
    for currency in sorted({cur[r['moneda_id']] for r in selected}):
        ss=[r for r in selected if cur[r['moneda_id']]==currency]
        saleids={r['id'] for r in ss}
        ls=[r for r in lines if r['IDVEN'] in saleids]
        total=sum((Decimal(str(r['total'])) for r in ss),Decimal(0))
        summary.append({'tienda':code,'almacenes':[{k:warehouses[i].get(k) for k in ['id','clave','nombre']} for i in sorted(ids)],'moneda':currency,'ventas':len(ss),'partidas':len(ls),'unidades':str(sum((Decimal(str(r['Unidades'])) for r in ls),Decimal(0))),'total':str(total),'subtotal_partidas':str(sum((Decimal(str(r['Subtotal'])) for r in ls),Decimal(0))),'fecha_primera_venta':min(r['fecha'] for r in ss),'fecha_ultima_venta':max(r['fecha'] for r in ss),'canceladas_excluidas':sum(r['almacen_id'] in ids and r.get('tipo_operacion_id')==4 and r.get('status_filtrado',r.get('estatus'))=='CANCELADO' for r in docs)})
    if not selected: summary.append({'tienda':code,'ventas':0,'total':'0','moneda':None})
result={'fecha':'2026-10-19','tenant':'COLOMBIA','criterio':'NOTA DE VENTA ACTIVA; total del documento, conciliado con partidas. Sin conversion monetaria. Fecha de documentos como referencia para el dia.','tiendas':summary,'validacion':{'ventas_activas_toda_empresa':len(active),'partidas_toda_empresa':len(lines),'importes_conciliados':True,'ventas_de_las_mismas_fechas_en_ambas_rutas':True}}
(OUT/'ventas_por_articulo.json').write_text(json.dumps(lines,ensure_ascii=False,indent=2),encoding='utf-8')
(OUT/'resumen_COLS1_COLS2.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
(OUT/'consultas.json').write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
print('RESULTADO',json.dumps(result,ensure_ascii=True),flush=True)
