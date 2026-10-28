"""Standalone Macronet sales reader. Python 3.10+, standard library only."""
import argparse
from collections import Counter, defaultdict
from datetime import date, datetime, timezone
from decimal import Decimal
import http.cookiejar
import json
from pathlib import Path
import sqlite3
import sys
import urllib.error
import urllib.parse
import urllib.request


class Macronet:
    def __init__(self, config):
        self.config = config
        self.base = config['url'].rstrip('/')
        self.client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.calls = []

    def request(self, path, payload=None):
        headers = {'tenantId': self.config['tenantId'], 'Accept': 'application/json', 'Content-Type': 'application/json', 'tipoAcceso': 'ESCRITORIO', 'pcName': 'ClaudeIntegration', 'pid': '1'}
        req = urllib.request.Request(self.base + path, data=json.dumps(payload).encode('utf-8') if payload is not None else None, headers=headers)
        try:
            with self.client.open(req, timeout=45) as response:
                raw = response.read(64_000_001)
                if len(raw) > 64_000_000:
                    raise RuntimeError('Respuesta mayor de 64 MB; usar un intervalo mas corto.')
                result = json.loads(raw)
                self.calls.append({'method': req.get_method(), 'path': path, 'status': response.status, 'bytes': len(raw)})
                return result
        except urllib.error.HTTPError as error:
            raw = error.read(3000).decode('utf-8', errors='replace')
            message = raw.replace(self.config['contrasena'], '[OCULTO]')
            raise RuntimeError(f'HTTP {error.code} en {path}: {message}') from None
        except urllib.error.URLError as error:
            raise RuntimeError(f'No se pudo conectar con la API: {error.reason}') from None

    def login(self):
        body = {k: self.config[k] for k in ['usuario', 'contrasena', 'uuid', 'tipo_sesion', 'direccion_mac', 'reemplazar']}
        result = self.request('/login', body)
        if not isinstance(result, dict) or result.get('estatus') != 200:
            raise RuntimeError('El login no confirmo estatus 200.')
        print('Login correcto: ' + self.config['usuario'], flush=True)


def decimal(value):
    return Decimal(str(value or 0))


def flatten_table(body):
    if not isinstance(body, dict) or not isinstance(body.get('encabezados'), list) or not isinstance(body.get('valores'), list):
        raise RuntimeError('La respuesta no tiene encabezados/valores.')
    columns = body['encabezados']
    if len(columns) != len(set(columns)):
        raise RuntimeError('Encabezados repetidos; no convertir a objetos sin revisar.')
    if any(len(row) != len(columns) for row in body['valores']):
        raise RuntimeError('Hay filas con diferente numero de columnas.')
    return [dict(zip(columns, row)) for row in body['valores']]


def save_json(path, body):
    path.write_text(json.dumps(body, ensure_ascii=False, indent=2), encoding='utf-8')


def main():
    root = Path(__file__).resolve().parent
    parser = argparse.ArgumentParser(description='Consultar ventas Macronet sin generar Excel.')
    parser.add_argument('--config', type=Path, default=root / 'credenciales.json')
    parser.add_argument('--validar-acceso', action='store_true')
    parser.add_argument('--desde', help='AAAA-MM-DD')
    parser.add_argument('--hasta', help='AAAA-MM-DD, inclusive')
    parser.add_argument('--tiendas', nargs='+', help='Ejemplo: COLS1 COLS2. Sin este argumento trae todas.')
    parser.add_argument('--salida', type=Path)
    args = parser.parse_args()
    if not args.validar_acceso and (not args.desde or not args.hasta):
        parser.error('Indica --desde y --hasta, o --validar-acceso.')
    if args.desde or args.hasta:
        try:
            first, last = date.fromisoformat(args.desde), date.fromisoformat(args.hasta)
        except (TypeError, ValueError):
            parser.error('Fechas invalidas: usar --desde AAAA-MM-DD --hasta AAAA-MM-DD.')
        if first > last or (last - first).days > 30:
            parser.error('El rango debe ser creciente y de hasta 31 dias; dividir rangos mayores.')
    config = json.loads(args.config.read_text(encoding='utf-8-sig'))
    api = Macronet(config)
    api.login()
    warehouses = api.request('/api/v1/inventarios/almacenes')
    currencies = api.request('/api/v1/generales/monedas')
    if not isinstance(warehouses, list) or not isinstance(currencies, list):
        raise RuntimeError('Los catalogos no tienen el formato esperado.')
    warehouse_map = {row['id']: row for row in warehouses}
    currency_map = {row['id']: row['clave_moneda_sat'] for row in currencies}
    codes = {row['clave'].strip().upper(): row['id'] for row in warehouses}
    if args.validar_acceso:
        print(json.dumps({'usuario': config['usuario'], 'tenant': config['tenantId'], 'login': 'OK', 'almacenes': len(warehouses), 'monedas': currency_map, 'COLS1': codes.get('COLS1'), 'COLS2': codes.get('COLS2')}, ensure_ascii=False, indent=2))
        if not args.desde:
            return
    chosen_codes = {code.strip().upper() for code in args.tiendas} if args.tiendas else set(codes)
    if chosen_codes - set(codes):
        raise RuntimeError('Tiendas no encontradas: ' + ', '.join(sorted(chosen_codes - set(codes))))
    chosen_ids = {codes[code] for code in chosen_codes}
    start, end = first.isoformat() + 'T00:00:00', last.isoformat() + 'T23:59:59'
    payload = {'tiposOperacionIds': [4], 'tiposDocumentoIds': [], 'monedasIds': sorted(currency_map), 'estatus': ['ACTIVO'], 'desdeFecha': start, 'hastaFecha': end, 'comentario': ''}
    body = api.request('/consulta/ventas/articulos', payload)
    all_lines = flatten_table(body)
    documents = []
    seen = set()
    for offset in range(0, 200000, 200):
        path = '/api/v1/ventas/documentos?' + urllib.parse.urlencode({'limit': 200, 'offset': offset, 'fecha[gte]': start, 'fecha[lte]': end})
        page = api.request(path)
        if not isinstance(page, list):
            raise RuntimeError('La pagina de documentos no es una lista.')
        if not page:
            break
        for row in page:
            if row['id'] in seen or not start <= row['fecha'] <= end:
                raise RuntimeError('Documento duplicado o fuera del rango; no presentar totales incompletos.')
            seen.add(row['id'])
            documents.append(row)
    else:
        raise RuntimeError('Se alcanzo el limite de paginacion; descarga incompleta.')
    active = {row['id']: row for row in documents if row.get('tipo_operacion_id') == 4 and row.get('status_filtrado', row.get('estatus')) == 'ACTIVO'}
    if {row['IDVEN'] for row in all_lines} != set(active):
        raise RuntimeError('La consulta y los encabezados tienen diferentes ventas. No publicar totales.')
    if len({row['ID'] for row in all_lines}) != len(all_lines):
        raise RuntimeError('Partidas duplicadas; no publicar totales.')
    line_totals = defaultdict(lambda: Decimal(0))
    for row in all_lines:
        doc = active[row['IDVEN']]
        if row['Estatus'] != 'ACTIVO' or row['IDOPERACION'] != 4 or row['Moneda'] != currency_map[doc['moneda_id']]:
            raise RuntimeError('Partida con estatus, operacion o moneda incompatible.')
        line_totals[row['IDVEN']] += decimal(row['Total'])
        row['fecha_documento'] = doc['fecha']
        row['almacen_clave'] = warehouse_map[doc['almacen_id']]['clave']
    if any(abs(line_totals[key] - decimal(doc['total'])) > Decimal('0.02') for key, doc in active.items()):
        raise RuntimeError('Los totales de partidas y documentos no concilian. Revisar antes de informar.')
    selected = {key: row for key, row in active.items() if row['almacen_id'] in chosen_ids}
    lines = [row for row in all_lines if row['IDVEN'] in selected]
    summary_rows = []
    for code in sorted(chosen_codes):
        wid = codes[code]
        store_docs = [row for row in selected.values() if row['almacen_id'] == wid]
        store_currencies = sorted({row['moneda_id'] for row in store_docs})
        if not store_currencies:
            summary_rows.append({'tienda': code, 'nombre': warehouse_map[wid]['nombre'], 'moneda': None, 'ventas': 0, 'partidas': 0, 'unidades': '0', 'total': '0'})
        for cid in store_currencies:
            docs = [row for row in store_docs if row['moneda_id'] == cid]
            ids = {row['id'] for row in docs}
            details = [row for row in lines if row['IDVEN'] in ids]
            summary_rows.append({'tienda': code, 'nombre': warehouse_map[wid]['nombre'], 'moneda': currency_map[cid], 'ventas': len(docs), 'partidas': len(details), 'unidades': str(sum((decimal(row['Unidades']) for row in details), Decimal(0))), 'total': str(sum((decimal(row['total']) for row in docs), Decimal(0))), 'canceladas_excluidas': sum(row['almacen_id'] == wid and row.get('tipo_operacion_id') == 4 and row.get('status_filtrado', row.get('estatus')) == 'CANCELADO' and row['moneda_id'] == cid for row in documents)})
    offsets = Counter(str((datetime.fromisoformat(row['Fecha']) - datetime.fromisoformat(row['fecha_documento'])).total_seconds()) for row in lines)
    summary = {'tenant': config['tenantId'], 'usuario': config['usuario'], 'desde': start, 'hasta': end, 'consultado_utc': datetime.now(timezone.utc).isoformat(), 'criterio': 'Notas de venta activas, total del documento conciliado con partidas. Monedas separadas. Fecha de documento como referencia para el dia.', 'tiendas': summary_rows, 'validaciones': {'ventas_seleccionadas': len(selected), 'partidas_seleccionadas': len(lines), 'ids_y_totales_conciliados': True, 'diferencias_fecha_consulta_menos_documento_segundos': dict(offsets)}}
    out = args.salida or root / 'salidas' / (first.isoformat() + '_al_' + last.isoformat())
    out.mkdir(parents=True, exist_ok=True)
    save_json(out / 'resumen.json', summary)
    save_json(out / 'ventas_por_articulo.json', lines)
    save_json(out / 'documentos.json', [row for row in documents if row['almacen_id'] in chosen_ids])
    save_json(out / 'consulta_original.json', body)
    save_json(out / 'solicitud.json', payload)
    save_json(out / 'catalogos.json', {'almacenes': warehouses, 'monedas': currencies})
    save_json(out / 'consultas.json', api.calls)
    with sqlite3.connect(out / 'ventas.sqlite') as db:
        db.execute('CREATE TABLE IF NOT EXISTS documentos (tenant TEXT NOT NULL,id INTEGER NOT NULL,fecha TEXT NOT NULL,almacen_id INTEGER NOT NULL,moneda_id INTEGER,total TEXT,estatus TEXT,raw_json TEXT NOT NULL,PRIMARY KEY(tenant,id))')
        db.execute('CREATE TABLE IF NOT EXISTS partidas (tenant TEXT NOT NULL,id INTEGER NOT NULL,venta_id INTEGER NOT NULL,fecha_consulta TEXT,fecha_documento TEXT,raw_json TEXT NOT NULL,PRIMARY KEY(tenant,id))')
        for row in documents:
            if row['almacen_id'] in chosen_ids:
                db.execute('INSERT OR REPLACE INTO documentos VALUES (?,?,?,?,?,?,?,?)', (config['tenantId'], row['id'], row['fecha'], row['almacen_id'], row['moneda_id'], str(row['total']), row.get('status_filtrado', row.get('estatus')), json.dumps(row, ensure_ascii=False)))
        for row in lines:
            db.execute('INSERT OR REPLACE INTO partidas VALUES (?,?,?,?,?,?)', (config['tenantId'], row['ID'], row['IDVEN'], row['Fecha'], row['fecha_documento'], json.dumps(row, ensure_ascii=False)))
        db.execute("CREATE VIEW IF NOT EXISTS partidas_activas AS SELECT p.* FROM partidas p JOIN documentos d ON d.tenant=p.tenant AND d.id=p.venta_id WHERE d.estatus='ACTIVO' AND json_extract(d.raw_json,'$.tipo_operacion_id')=4")
        assert db.execute('PRAGMA integrity_check').fetchone()[0] == 'ok'
    print(json.dumps(summary, ensure_ascii=False, indent=2))
    print('Archivos guardados en: ' + str(out.resolve()))


if __name__ == '__main__':
    try:
        main()
    except (RuntimeError, ValueError, KeyError, OSError) as error:
        print('ERROR: ' + str(error), file=sys.stderr)
        sys.exit(1)
