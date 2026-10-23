"""Store and reconcile the client's enriched query alongside the original data."""
import json,sqlite3
from pathlib import Path
from decimal import Decimal
from datetime import datetime
from collections import Counter

BASE=Path(__file__).resolve().parent
ANALYSIS=BASE/'analisis-instalacion'
DATA=BASE/'ventas-colombia-2026-10-01-al-03'
b=json.loads((ANALYSIS/'consulta-articulos-respuesta-rango.json').read_text(encoding='utf-8'))
assert b['status']==200
b=b['body'];cols=b['encabezados']
assert len(cols)==len(set(cols))==36
assert all(len(r)==len(cols) for r in b['valores'])
rows=[dict(zip(cols,r)) for r in b['valores']]
notes={r['id']:r for r in json.loads((DATA/'notas_venta_activas.json').read_text(encoding='utf-8'))}
parts={r['id']:r for r in json.loads((DATA/'partidas.json').read_text(encoding='utf-8'))}
D=lambda x: Decimal(str(x or 0))
assert len(rows)==len(parts)==2159
assert {r['ID'] for r in rows}==set(parts)
assert {r['IDVEN'] for r in rows}==set(notes)
assert all(r['IDVEN']==parts[r['ID']]['venta_id'] for r in rows)
assert all(r['Estatus']=='ACTIVO' and r['IDOPERACION']==4 for r in rows)
assert all(D(r['Unidades'])==D(parts[r['ID']]['cantidad']) for r in rows)
assert all(abs(D(r['Subtotal'])-D(parts[r['ID']]['importe_neto']))<=D('0.02') for r in rows)
assert abs(sum((D(r['Total']) for r in rows),D(0))-sum((D(r['total']) for r in notes.values()),D(0)))<=D('0.02')
offsets=Counter((datetime.fromisoformat(r['Fecha'])-datetime.fromisoformat(notes[r['IDVEN']]['fecha'])).total_seconds() for r in rows)
enriched=[{**r,'fecha_documento':notes[r['IDVEN']]['fecha']} for r in rows]
db=sqlite3.connect(DATA/'ventas.sqlite')
with db:
    db.execute('CREATE TABLE IF NOT EXISTS consulta_ventas_articulos (tenant TEXT NOT NULL,partida_id INTEGER NOT NULL,venta_id INTEGER NOT NULL,fecha_consulta TEXT NOT NULL,fecha_documento TEXT NOT NULL,raw_json TEXT NOT NULL,PRIMARY KEY(tenant,partida_id),FOREIGN KEY(tenant,partida_id) REFERENCES partidas(tenant,id),FOREIGN KEY(tenant,venta_id) REFERENCES documentos(tenant,id))')
    for r in rows:
        db.execute('INSERT OR REPLACE INTO consulta_ventas_articulos VALUES (?,?,?,?,?,?)',('COLOMBIA',r['ID'],r['IDVEN'],r['Fecha'],notes[r['IDVEN']]['fecha'],json.dumps(r,ensure_ascii=False)))
    db.execute('CREATE VIEW IF NOT EXISTS ventas_por_articulo_enriquecidas AS SELECT v.*,c.fecha_consulta,json_extract(c.raw_json,\'$.Vendedor\') AS vendedor_nombre,json_extract(c.raw_json,\'$."Vendedor Detalle"\') AS vendedor_detalle_nombre,json_extract(c.raw_json,\'$.Cliente\') AS cliente_nombre,json_extract(c.raw_json,\'$.Marca\') AS marca,json_extract(c.raw_json,\'$.Operacion\') AS operacion,json_extract(c.raw_json,\'$."Tipo Documento"\') AS tipo_documento,CAST(json_extract(c.raw_json,\'$.Total\') AS REAL) AS total_partida FROM ventas_por_articulo v JOIN consulta_ventas_articulos c ON c.tenant=v.tenant AND c.partida_id=v.partida_id')
assert db.execute('SELECT COUNT(*) FROM ventas_por_articulo_enriquecidas').fetchone()[0]==2159
assert db.execute('PRAGMA integrity_check').fetchone()[0]=='ok'
assert db.execute('PRAGMA foreign_key_check').fetchall()==[]
db.close()
(DATA/'ventas_por_articulo_enriquecidas.json').write_text(json.dumps(enriched,ensure_ascii=False,indent=2),encoding='utf-8')
control={'route':'POST /consulta/ventas/articulos','tenant':'COLOMBIA','rows':len(rows),'columns':cols,'sales':len(notes),'same_item_ids':True,'same_sale_ids':True,'matching_quantities':True,'matching_net_amounts':True,'total_usd':str(sum((D(r['Total']) for r in rows),D(0))),'date_delta_seconds_vs_document':dict(offsets),'date_handling':'Se conserva Fecha sin modificar y se agrega fecha_documento obtenida por ID del encabezado. No se aplica una conversion horaria inferida.'}
(ANALYSIS/'validacion-consulta-directa.json').write_text(json.dumps(control,ensure_ascii=False,indent=2),encoding='utf-8')
summary=json.loads((DATA/'resumen.json').read_text(encoding='utf-8'))
summary['consulta_directa']={'ruta':control['route'],'partidas':2159,'columnas':36,'archivo':'ventas_por_articulo_enriquecidas.json','fecha_consulta_preservada':True,'fecha_documento_agregada':True,'diferencia_horaria_observada_segundos':dict(offsets)}
(DATA/'resumen.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(control,ensure_ascii=True))
