"""Download bounded historical sales as JSON and SQLite; no report generation."""
import json, os, sqlite3
from pathlib import Path
from urllib.parse import urlencode
from datetime import datetime, timezone
from collections import Counter
import probar_api as api

ROOT=Path(__file__).resolve().parent/'ventas-colombia-2026-10-01-al-03'
ROOT.mkdir(exist_ok=True)
api.OUT=ROOT/'respuestas'
api.OUT.mkdir(exist_ok=True)
START='2026-10-01T00:00:00'
END='2026-10-03T23:59:59'
login={'usuario':os.environ['MACRO_USER'],'contrasena':os.environ['MACRO_PASSWORD'],'uuid':'9999-9999-99HG-SACC-UUID','tipo_sesion':'ESCRITORIO','direccion_mac':'FA:16:3E:49:A9:BF','reemplazar':True}
if api.request('/login',login,tenant='COLOMBIA')[0]!=200: raise RuntimeError('Login fallido')

# A contradictory date range must return no rows, proving the operators apply.
reverse={'limit':1,'offset':0,'fecha[gte]':END,'fecha[lte]':START}
s,b=api.request('/api/v1/ventas/documentos?'+urlencode(reverse),tenant='COLOMBIA')
if s!=200 or b!=[]: raise RuntimeError('No se pudieron validar los filtros de fecha')

rows=[]
seen=set()
for offset in range(0,20000,200):
    q={'limit':200,'offset':offset,'fecha[gte]':START,'fecha[lte]':END}
    s,page=api.request('/api/v1/ventas/documentos?'+urlencode(q),tenant='COLOMBIA')
    if s!=200 or not isinstance(page,list): raise RuntimeError('Pagina incompleta: '+str(offset))
    if not page: break
    for row in page:
        if not START<=row['fecha']<=END: raise RuntimeError('Fecha fuera del rango')
        if row['id'] in seen: raise RuntimeError('ID duplicado entre paginas')
        seen.add(row['id']); rows.append(row)
else: raise RuntimeError('Limite de seguridad: descarga incompleta')

notes=[r for r in rows if r.get('tipo_operacion_id')==4 and r.get('status_filtrado',r.get('estatus'))=='ACTIVO']
fetched=datetime.now(timezone.utc).isoformat()
db=sqlite3.connect(ROOT/'ventas.sqlite')
with db:
    db.execute('CREATE TABLE IF NOT EXISTS documentos (tenant TEXT NOT NULL,id INTEGER NOT NULL,fecha TEXT NOT NULL,folio TEXT,tipo_operacion_id INTEGER,estatus TEXT,moneda_id INTEGER,sucursal_id INTEGER,total TEXT,raw_json TEXT NOT NULL,consultado_utc TEXT NOT NULL,PRIMARY KEY(tenant,id))')
    db.execute('CREATE TABLE IF NOT EXISTS importaciones (fecha_inicio TEXT,fecha_fin TEXT,consultado_utc TEXT,total_documentos INTEGER,total_notas_activas INTEGER)')
    for r in rows:
        db.execute('INSERT OR REPLACE INTO documentos VALUES (?,?,?,?,?,?,?,?,?,?,?)',('COLOMBIA',r['id'],r['fecha'],r.get('folio'),r.get('tipo_operacion_id'),r.get('status_filtrado',r.get('estatus')),r.get('moneda_id'),r.get('sucursal_id'),str(r.get('total')),json.dumps(r,ensure_ascii=False),fetched))
    db.execute('CREATE VIEW IF NOT EXISTS notas_venta_activas AS SELECT * FROM documentos WHERE tipo_operacion_id=4 AND estatus=\'ACTIVO\'')
    db.execute('INSERT INTO importaciones VALUES (?,?,?,?,?)',(START,END,fetched,len(rows),len(notes)))
assert db.execute('PRAGMA integrity_check').fetchone()[0]=='ok'
assert db.execute('SELECT COUNT(*) FROM documentos').fetchone()[0]==len(rows)
db.close()
for name,data in [('documentos_rango.json',rows),('notas_venta_activas.json',notes)]:
    (ROOT/name).write_text(json.dumps(data,ensure_ascii=False,indent=2),encoding='utf-8')
manifest={'tenant':'COLOMBIA','fecha_inicio':START,'fecha_fin':END,'consultado_utc':fetched,'documentos':len(rows),'notas_venta_activas':len(notes),'por_dia':dict(Counter(r['fecha'][:10] for r in notes)),'operaciones':dict(Counter(str(r.get('tipo_operacion_id')) for r in rows)),'estatus':dict(Counter(r.get('status_filtrado',r.get('estatus')) for r in rows)),'monedas_notas_activas':dict(Counter(str(r.get('moneda_id')) for r in notes)),'partidas_obtenidas':False,'validaciones':['rango inverso sin filas','todas las fechas dentro del rango','sin ids duplicados','paginacion hasta pagina vacia','integridad SQLite ok']}
(ROOT/'resumen.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2),encoding='utf-8')
print('ALMACENADO',json.dumps(manifest,ensure_ascii=True),flush=True)

if notes:
    i=notes[0]['id']
    for path in [f'/api/v1/ventas/documentos/{i}',f'/api/v1/ventas/documentos/{i}/partidas',f'/api/v1/ventas/partidas?venta={i}&limit=2&offset=0',f'/api/v1/ventas/detalles?venta={i}&limit=2&offset=0']:
        s,b=api.request(path,tenant='COLOMBIA')
        if s==200:
            print('DETALLE_ESTRUCTURA',json.dumps({'path':path,'keys':list(b) if isinstance(b,dict) else list(b[0]) if isinstance(b,list) and b else [],'count':len(b) if isinstance(b,list) else None},ensure_ascii=True),flush=True)
(ROOT/'resultados-consultas.json').write_text(json.dumps(api.results,ensure_ascii=False,indent=2),encoding='utf-8')
