"""Complete the previously saved sales with item lines and referenced catalogs."""
import json,os,sqlite3
from pathlib import Path
from urllib.parse import urlencode
from collections import Counter,defaultdict
from decimal import Decimal
import probar_api as api

ROOT=Path(__file__).resolve().parent/'ventas-colombia-2026-10-01-al-03'
api.OUT=ROOT/'respuestas'
notes=json.loads((ROOT/'notas_venta_activas.json').read_text(encoding='utf-8'))
saleids={r['id'] for r in notes}
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if api.request('/login',login,tenant='COLOMBIA')[0]!=200: raise RuntimeError('Login fallido')

def fetch_ids(path, key, ids, validate_key):
    output=[]; seen=set()
    ids=sorted(ids)
    for start in range(0,len(ids),100):
        subset=set(ids[start:start+100])
        for offset in range(0,20000,200):
            q={'limit':200,'offset':offset,key+'[in]':','.join(map(str,sorted(subset)))}
            s,page=api.request(path+'?'+urlencode(q),tenant='COLOMBIA')
            if s!=200 or not isinstance(page,list): raise RuntimeError('Consulta incompleta: '+path)
            if not page: break
            for r in page:
                if r[validate_key] not in subset: raise RuntimeError('Filtro de IDs no respetado: '+path)
                if r['id'] in seen: raise RuntimeError('ID duplicado: '+path)
                seen.add(r['id']); output.append(r)
        else: raise RuntimeError('Limite de seguridad: '+path)
    return output

parts=fetch_ids('/api/v1/ventas/partidas','venta-id',saleids,'venta_id')
by_sale=defaultdict(list)
for r in parts: by_sale[r['venta_id']].append(r)
missing=sorted(saleids-set(by_sale))
if missing: raise RuntimeError('Ventas sin partidas: '+str(missing))
articleids={r['articulo_id'] for r in parts}
articles=fetch_ids('/api/v1/inventarios/articulos','id',articleids,'id')
if {r['id'] for r in articles}!=articleids: raise RuntimeError('Faltan articulos en el catalogo')
catalogs={}
for name,path in [('monedas','/api/v1/generales/monedas'),('sucursales','/api/v1/generales/sucursales')]:
    s,b=api.request(path,tenant='COLOMBIA')
    if s!=200 or not isinstance(b,list): raise RuntimeError('Catalogo incompleto: '+name)
    catalogs[name]=b

db=sqlite3.connect(ROOT/'ventas.sqlite')
with db:
    db.execute('CREATE TABLE IF NOT EXISTS partidas (tenant TEXT NOT NULL,id INTEGER NOT NULL,venta_id INTEGER NOT NULL,articulo_id INTEGER NOT NULL,cantidad TEXT,precio TEXT,importe_neto TEXT,total_iva TEXT,total_ieps TEXT,raw_json TEXT NOT NULL,PRIMARY KEY(tenant,id),FOREIGN KEY(tenant,venta_id) REFERENCES documentos(tenant,id))')
    db.execute('CREATE TABLE IF NOT EXISTS articulos (tenant TEXT NOT NULL,id INTEGER NOT NULL,clave TEXT,descripcion TEXT,raw_json TEXT NOT NULL,PRIMARY KEY(tenant,id))')
    db.execute('CREATE TABLE IF NOT EXISTS catalogos (tenant TEXT NOT NULL,tipo TEXT NOT NULL,id INTEGER NOT NULL,raw_json TEXT NOT NULL,PRIMARY KEY(tenant,tipo,id))')
    for r in parts:
        db.execute('INSERT OR REPLACE INTO partidas VALUES (?,?,?,?,?,?,?,?,?,?)',('COLOMBIA',r['id'],r['venta_id'],r['articulo_id'],str(r.get('cantidad')),str(r.get('precio')),str(r.get('importe_neto')),str(r.get('total_iva')),str(r.get('total_ieps')),json.dumps(r,ensure_ascii=False)))
    for r in articles:
        db.execute('INSERT OR REPLACE INTO articulos VALUES (?,?,?,?,?)',('COLOMBIA',r['id'],r.get('clave'),r.get('descripcion',r.get('nombre')),json.dumps(r,ensure_ascii=False)))
    for name,items in catalogs.items():
        for r in items: db.execute('INSERT OR REPLACE INTO catalogos VALUES (?,?,?,?)',('COLOMBIA',name,r['id'],json.dumps(r,ensure_ascii=False)))
    db.execute('CREATE VIEW IF NOT EXISTS ventas_por_articulo AS SELECT d.tenant,d.id AS venta_id,d.fecha,d.folio,d.moneda_id,d.sucursal_id,json_extract(d.raw_json,\'$.cliente_id\') AS cliente_id,json_extract(d.raw_json,\'$.vendedor_id\') AS vendedor_id,p.id AS partida_id,p.articulo_id,a.clave,a.descripcion,CAST(p.cantidad AS REAL) AS cantidad,CAST(p.precio AS REAL) AS precio,CAST(p.importe_neto AS REAL) AS importe_neto,CAST(p.total_iva AS REAL) AS iva,CAST(p.total_ieps AS REAL) AS ieps FROM documentos d JOIN partidas p ON p.tenant=d.tenant AND p.venta_id=d.id LEFT JOIN articulos a ON a.tenant=p.tenant AND a.id=p.articulo_id WHERE d.tipo_operacion_id=4 AND d.estatus=\'ACTIVO\'')
assert db.execute('PRAGMA integrity_check').fetchone()[0]=='ok'
assert db.execute('PRAGMA foreign_key_check').fetchall()==[]
assert db.execute('SELECT COUNT(*) FROM partidas').fetchone()[0]==len(parts)
assert db.execute('SELECT COUNT(*) FROM ventas_por_articulo').fetchone()[0]==len(parts)
db.close()

def dec(x): return Decimal(str(x or 0))
differences=[]
quantities=[]
for r in notes:
    net=sum((dec(p.get('importe_neto')) for p in by_sale[r['id']]),Decimal(0))
    qty=sum((dec(p.get('cantidad')) for p in by_sale[r['id']]),Decimal(0))
    if abs(net-dec(r.get('importe'))) > Decimal('0.02'):
        differences.append({'venta_id':r['id'],'folio':r['folio'],'importe_documento':str(r.get('importe')),'suma_importe_neto_partidas':str(net),'diferencia':str(net-dec(r.get('importe')))})
    if abs(qty-dec(r.get('cantidades'))) > Decimal('0.00001'):
        quantities.append({'venta_id':r['id'],'cantidad_documento':r.get('cantidades'),'suma_cantidad_partidas':str(qty)})
for name,data in [('partidas.json',parts),('articulos.json',articles),('catalogos.json',catalogs),('ventas_con_partidas.json',[{**r,'partidas':by_sale[r['id']]} for r in notes]),('conciliacion.json',{'diferencias_importe':differences,'diferencias_cantidad':quantities,'comparacion':'Suma de importe_neto de partidas contra importe del documento; tolerancia 0.02. Se preservan valores originales.'})]:
    (ROOT/name).write_text(json.dumps(data,ensure_ascii=False,indent=2),encoding='utf-8')
m=json.loads((ROOT/'resumen.json').read_text(encoding='utf-8'))
m.update({'partidas_obtenidas':True,'partidas':len(parts),'articulos_distintos':len(articles),'ventas_sin_partidas':missing,'diferencias_importe':len(differences),'diferencias_cantidad':len(quantities),'total_cantidades_partidas':str(sum((dec(p.get('cantidad')) for p in parts),Decimal(0))),'totales_documentos_por_moneda':{str(currency):str(sum((dec(r.get('total')) for r in notes if r['moneda_id']==currency),Decimal(0))) for currency in {r['moneda_id'] for r in notes}},'alcance':'Datos base de notas de venta activas y sus partidas; no se afirma igualdad de columnas o formulas con la plantilla 75.'})
m['validaciones']+=['partidas de las 908 ventas activas','IDs de ventas respetados en cada lote','catalogo de todos los articulos referenciados','sin partidas duplicadas','sin referencias huerfanas','vista ventas_por_articulo con igual numero de filas que partidas']
(ROOT/'resumen.json').write_text(json.dumps(m,ensure_ascii=False,indent=2),encoding='utf-8')
(ROOT/'resultados-partidas.json').write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
print('COMPLETADO',json.dumps(m,ensure_ascii=True),flush=True)
print('ARTICULO_CAMPOS',list(articles[0]) if articles else [],flush=True)
print('MONEDAS',json.dumps([{k:r.get(k) for k in ['id','nombre','clave','clave_moneda_sat','simbolo']} for r in catalogs['monedas']],ensure_ascii=True),flush=True)
