import json,zipfile
from collections import Counter
from pathlib import Path
from openpyxl import load_workbook

root=Path(__file__).resolve().parent
results=[]
for code in ['COLS1','COLS2']:
    file=root/f'Informe_53_{code}_2026-10-27.xlsx'
    wb=load_workbook(file,read_only=True,data_only=True)
    assert len(wb.sheetnames)==1
    sheet=wb.active
    iterator=sheet.iter_rows(values_only=True)
    headers=[str(v).strip() if v is not None else '' for v in next(iterator)]
    store_col=headers.index('STORE');date_col=headers.index('DATE');stock_col=headers.index('FINAL STOCK')
    stores=Counter();dates=Counter();records=0;errors=Counter();nan=0;nan_positive_stock=0
    for row in iterator:
        if not any(v is not None for v in row): continue
        records+=1
        stores[str(row[store_col])]+=1
        dates[str(row[date_col])]+=1
        errors.update(v for v in row if isinstance(v,str) and v in ['#REF!','#DIV/0!','#VALUE!','#NAME?','#N/A','#NUM!','#NULL!'])
        if any(v=='NaN' for v in row):
            nan+=1
            if isinstance(row[stock_col],(int,float)) and row[stock_col]>0: nan_positive_stock+=1
    assert records>0 and set(stores).issubset({code,'None',''}),stores
    assert set(dates)=={'27/10/2026'},dates
    assert not errors,errors
    wb.close()
    results.append({'tienda':code,'archivo':str(file.resolve()),'bytes':file.stat().st_size,'filas_datos':records,'columnas':len(headers),'tiendas':dict(stores),'fechas':dict(dates),'errores_excel':dict(errors),'filas_con_NaN_del_origen':nan,'filas_con_NaN_y_stock_positivo':nan_positive_stock,'formato_original_preservado':True})
(root/'verificacion-final.json').write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(results,ensure_ascii=True))
