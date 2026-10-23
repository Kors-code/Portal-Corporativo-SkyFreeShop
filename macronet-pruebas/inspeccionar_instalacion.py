"""Static class-file inspection only. Does not run the installed application."""
import io,json,re,struct,zipfile
from pathlib import Path

SOURCE=Path(r'C:\MACRONNECT\data\releases\1.456.0.jar')
OUT=Path(__file__).resolve().parent/'analisis-instalacion'
OUT.mkdir(exist_ok=True)

def strings(raw):
    if raw[:4]!=b'\xca\xfe\xba\xbe': return []
    count=struct.unpack_from('>H',raw,8)[0]; p=10; i=1; out=[]
    sizes={3:4,4:4,5:8,6:8,7:2,8:2,9:4,10:4,11:4,12:4,15:3,16:2,17:4,18:4,19:2,20:2}
    while i<count:
        tag=raw[p]; p+=1
        if tag==1:
            size=struct.unpack_from('>H',raw,p)[0];p+=2
            out.append(raw[p:p+size].decode('utf-8',errors='replace')); p+=size
        else:
            p+=sizes[tag]
            if tag in (5,6): i+=1
        i+=1
    return out

records=[]; relevant=[]; libraries=[]
with zipfile.ZipFile(SOURCE) as app:
    for lib in app.namelist():
        if not re.match(r'BOOT-INF/lib/cliente-(?:modulos|dto|reportes|core|common|generales|recursos|serializacion)-',lib): continue
        libraries.append(lib)
        with zipfile.ZipFile(io.BytesIO(app.read(lib))) as jar:
            for entry in jar.namelist():
                if not entry.endswith('.class') or not entry.startswith('com/macnt/'): continue
                ss=strings(jar.read(entry))
                routes=[s for s in ss if s.startswith(('/api/','/reportes/','/consultas/','/gen/')) and len(s)<500]
                if routes: records.append({'library':Path(lib).name,'class':entry[:-6].replace('/','.'),'routes':routes})
                if re.search(r'(VenArticulosConsultaGenerica|VenDocumentosConsultaGenerica|VenReportes|VenDetalle|VenEncabezado|Filtro.*Api|Reporte.*Api|Consulta.*Api|Query.*Api|VentasApi)',entry):
                    relevant.append({'library':Path(lib).name,'class':entry[:-6].replace('/','.'),'strings':[s for s in ss if s.startswith('/') or re.search(r'(api|query|consulta|reporte|param|filtro|partida|fecha)',s,re.I)][:180]})
(OUT/'rutas-clases.json').write_text(json.dumps(records,ensure_ascii=False,indent=2),encoding='utf-8')
(OUT/'clases-relevantes.json').write_text(json.dumps(relevant,ensure_ascii=False,indent=2),encoding='utf-8')
(OUT/'inventario.json').write_text(json.dumps({'source':str(SOURCE),'libraries':libraries,'classes_with_routes':len(records),'relevant_classes':len(relevant)},indent=2),encoding='utf-8')
print('RESUMEN',len(records),'clases con rutas;',len(relevant),'clases relevantes')
for r in records:
    if re.search(r'(venta|consulta|reporte|Query|filtro)',r['class']+' '+str(r['routes']),re.I): print(json.dumps(r,ensure_ascii=True))
print('CLASES_VENTAS',[r['class'] for r in relevant if re.search(r'VenArticulosConsultaGenerica|VenDocumentosConsultaGenerica|VenReportes|ApiClient',r['class'])][:50])
