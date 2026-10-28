import json
from pathlib import Path
from collections import Counter
from openpyxl import load_workbook

root=Path(__file__).resolve().parent
files=list(root.glob('Informe_53_COLS1_COLS2_2026-10-27*.xlsx'))
if not files: raise RuntimeError('No hay Excel descargado')
for file in files:
    wb=load_workbook(file,read_only=True,data_only=True)
    result={'archivo':str(file.resolve()),'bytes':file.stat().st_size,'hojas':[]}
    for sheet in wb:
        rows=0;nonempty=0;sample=[];codes=Counter();errors=[]
        for values in sheet.iter_rows(values_only=True):
            rows+=1
            useful=[v for v in values if v is not None]
            if useful:
                nonempty+=1
                if len(sample)<8: sample.append(useful[:20])
            for value in useful:
                if isinstance(value,str):
                    text=value.strip()
                    if text.startswith('COL') and len(text)<20: codes[text]+=1
                    if text in ('#REF!','#DIV/0!','#VALUE!','#NAME?','#N/A','#NUM!','#NULL!'): errors.append(text)
        result['hojas'].append({'nombre':sheet.title,'filas':rows,'filas_no_vacias':nonempty,'columnas':sheet.max_column,'codigos_COL':dict(codes),'errores_excel':errors,'muestra':sample})
    wb.close()
    (root/'verificacion-excel.json').write_text(json.dumps(result,ensure_ascii=False,indent=2,default=str),encoding='utf-8')
    print(json.dumps(result,ensure_ascii=True,default=str))
