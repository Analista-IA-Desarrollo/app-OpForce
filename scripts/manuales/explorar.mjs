// Ayuda para escribir guías: abre una pantalla de la copia, guarda una captura y lista los elementos visibles
// (botones, enlaces, campos, títulos, tarjetas) con un selector sugerido y su texto.
//   node explorar.mjs /compras/tablero [salida.png] [ancho]
import puppeteer from 'puppeteer-core';
import { execSync } from 'node:child_process';
import { existsSync } from 'node:fs';

const BASE = process.env.ZAFORA_URL || 'https://localhost:8445';
const CONT = process.env.ZAFORA_CONTENEDOR || 'zafora-manuales';
const CHROME = ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].find(existsSync);
const env = { ...process.env, MSYS_NO_PATHCONV: '1' };
execSync(`docker cp sesion.php ${CONT}:/tmp/sesion.php`, { env, cwd: new URL('.', import.meta.url) });
const out = execSync(`docker exec ${CONT} php /tmp/sesion.php ${process.env.ZAFORA_USUARIO || 304}`, { env }).toString();
const ck = JSON.parse(out.slice(out.indexOf('{')));
const ancho = Number(process.argv[4] || 1366);
const b = await puppeteer.launch({ executablePath: CHROME, headless: true, acceptInsecureCerts: true, args: ['--ignore-certificate-errors'] });
const p = await b.newPage();
await p.setViewport({ width: ancho, height: ancho < 600 ? 844 : 860, isMobile: ancho < 600 });
await p.setCookie({ name: ck.nombre, value: ck.valor, domain: new URL(BASE).hostname, path: '/', secure: true, httpOnly: true });
const r = await p.goto(BASE + process.argv[2], { waitUntil: 'networkidle2', timeout: 90000 });
console.log(r.status(), p.url(), await p.title());
if (process.argv[3]) await p.screenshot({ path: process.argv[3], fullPage: true });
const filas = await p.evaluate(() => {
    const sel = (e) => {
        if (e.id) return '#' + e.id;
        const c = [...e.classList].filter((x) => !/^(is-|active|show|open|hover)/.test(x)).slice(0, 2);
        const attrs = [...e.attributes].filter((a) => a.name.startsWith('data-') && a.value.length < 30).slice(0, 1).map((a) => `[${a.name}${a.value ? `="${a.value}"` : ''}]`);
        const nm = e.getAttribute('name') ? `[name="${e.getAttribute('name')}"]` : '';
        return e.tagName.toLowerCase() + (c.length ? '.' + c.join('.') : '') + nm + (attrs[0] || '');
    };
    const q = 'main a, main button, main input, main select, main textarea, main h1, main h2, main h3, main summary, main [class*="card"], main [class*="col"], main th, .sui-content a, .sui-content button, .sui-content input, .sui-content select, .sui-content textarea, .sui-content h1, .sui-content h2, .sui-content h3, .sui-content summary, .sui-content [class*="__"]';
    const vistos = new Set();
    return [...document.querySelectorAll(q)].filter((e) => { const r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0 && !vistos.has(e) && vistos.add(e); })
        .slice(0, 260).map((e) => { const r = e.getBoundingClientRect(); return `${sel(e)}  @${Math.round(r.left)},${Math.round(r.top + scrollY)} ${Math.round(r.width)}x${Math.round(r.height)}  «${(e.innerText || e.value || e.placeholder || '').trim().replace(/\s+/g, ' ').slice(0, 70)}»`; });
});
console.log(filas.join('\n'));
await b.close();
