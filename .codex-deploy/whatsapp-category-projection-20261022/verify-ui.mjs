import { build } from '../../Front-React/node_modules/esbuild/lib/main.js';
import { writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
const result = await build({
  stdin: {
    contents: `import React from 'react';
      import { renderToStaticMarkup } from 'react-dom/server';
      import Cash from './src/modules/visualizaciones/pages/CashClosureDashboard';
      import Stores from './src/modules/visualizaciones/pages/StoreSalesDashboard';
      import Advisors from './src/modules/visualizaciones/pages/AdvisorSalesDashboard';
      import Categories from './src/modules/visualizaciones/components/CategoryProjectionTable';
      let role = 'lider';
      globalThis.document = { querySelector: (selector) => ({ getAttribute: () => selector.includes('laravel-user') ? JSON.stringify({ role }) : '[]' }) };
      for (const component of [Cash, Stores, Advisors]) {
        for (const testRole of ['super_admin', 'lider', 'admin', 'asesor']) {
          role = testRole;
          const html = renderToStaticMarkup(React.createElement(component));
          const showsSend = html.includes('Send to WhatsApp') || html.includes('Enviar a WhatsApp');
          if (showsSend !== (role === 'super_admin')) throw new Error(component.name + ': wrong button visibility for ' + role);
        }
      }
      const fixture = { start_date:'2026-10-01', as_of:'2026-10-22', end_date:'2026-10-31', elapsed_days:22, period_days:31, uses_default_split:true,
        rows:[{pdv:'COLS1',store:'Salidas',category_code:'18',category:'LICOR & WINE',sales_usd:181084,target_usd:189200,projected_sales_usd:255164,projected_compliance_pct:134.9},
          {pdv:'COLS2',store:'Llegadas',category_code:'13',category:'COSMETICS',sales_usd:15000,target_usd:null,projected_sales_usd:21000,projected_compliance_pct:null}] };
      const table = renderToStaticMarkup(React.createElement(Categories, {projection:fixture,loading:false}));
      for (const text of ['134,9%', 'Sin meta', 'COLS1', 'COLS2', '22 de 31', 'Salidas 40%']) if (!table.includes(text)) throw new Error('Missing category content: ' + text);
      console.log('UI_VERIFY_OK: button visibility for 4 roles across 3 dashboards; forecast, stores and missing-target rendering');
      export default table;`,
    resolveDir: fileURLToPath(new URL('../../Front-React', import.meta.url)),
    loader: 'tsx',
  },
  bundle: true, write: false, platform: 'node', format: 'cjs', jsx: 'automatic',
  define: { 'import.meta.env': '{"DEV":false,"PROD":true,"VITE_API_URL":"http://localhost/api/v1"}' },
});
const output = new URL('./verify-ui.bundle.cjs', import.meta.url);
await writeFile(output, result.outputFiles[0].text);
await import(output.href);
