// Gera o PDF da apresentacao institucional a partir do HTML (slides 1280x720).
// Uso: node docs/apresentacao/pdf.mjs
import { chromium } from 'playwright';
import path from 'node:path';
import { pathToFileURL } from 'node:url';

const html = path.resolve('docs/apresentacao/institucional-declass.html');
const out = path.resolve('docs/apresentacao/Institucional-DeClass.pdf');

const browser = await chromium.launch({ headless: true });
const ctx = await browser.newContext({ viewport: { width: 1280, height: 720 } });
const page = await ctx.newPage();
await page.goto(pathToFileURL(html).href, { waitUntil: 'networkidle', timeout: 60000 });
await page.evaluate(() => document.fonts.ready);
await page.waitForTimeout(2500);
await page.pdf({
  path: out,
  width: '1280px',
  height: '720px',
  printBackground: true,
  margin: { top: 0, bottom: 0, left: 0, right: 0 },
});
await browser.close();
console.log('PDF gerado:', out);
