"""Local verification and a flat JSON for importing the downloaded item sales."""
import json,sqlite3
from pathlib import Path
from decimal import Decimal
ROOT=Path(__file__).resolve().parent/'ventas-colombia-2026-10-01-al-03'
db=sqlite3.connect(ROOT/'ventas.sqlite')
db.row_factory=sqlite3.Row
with db:
    db.execute("UPDATE articulos SET descripcion=COALESCE(json_extract(raw_json,'$.descripcion'),json_extract(raw_json,'$.nombre'))")
rows=[dict(r) for r in db.execute('SELECT * FROM ventas_por_articulo ORDER BY fecha,venta_id,partida_id')]
catalogs=json.loads((ROOT/'catalogos.json').read_text(encoding='utf-8'))
currencies={r['id']:r['clave_moneda_sat'] for r in catalogs['monedas']}
branches={r['id']:r.get('nombre') for r in catalogs['sucursales']}
for r in rows:
    r['articulo_nombre']=r.pop('descripcion')
    r['moneda']=currencies[r['moneda_id']]
    r['sucursal_nombre']=branches[r['sucursal_id']]
assert len(rows)==2159
assert all(r['clave'] and r['articulo_nombre'] for r in rows)
assert len({r['partida_id'] for r in rows})==len(rows)
assert len({r['venta_id'] for r in rows})==908
assert db.execute('PRAGMA integrity_check').fetchone()[0]=='ok'
assert db.execute('PRAGMA foreign_key_check').fetchall()==[]
(ROOT/'ventas_por_articulo.json').write_text(json.dumps(rows,ensure_ascii=False,indent=2),encoding='utf-8')
summary=json.loads((ROOT/'resumen.json').read_text(encoding='utf-8'))
summary['monedas']={str(k):v for k,v in currencies.items()}
summary['json_consolidado']='ventas_por_articulo.json'
summary['validaciones']+=['2159 filas consolidadas con codigo y nombre del producto','908 ventas distintas en el JSON consolidado']
(ROOT/'resumen.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps({'sales':908,'lines':len(rows),'articles':295,'currencies':currencies,'null_branch_names':sum(r['sucursal_nombre'] is None for r in rows),'db_tables':[r[0] for r in db.execute("SELECT name FROM sqlite_master WHERE type IN ('table','view')")],'files':[{ 'name':p.name,'bytes':p.stat().st_size} for p in ROOT.iterdir() if p.is_file()]},ensure_ascii=True))
db.close()
