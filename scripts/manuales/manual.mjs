/*
 * Manuales de OpForce en PDF, con capturas reales y señalados numerados.
 *
 *   cd scripts/manuales && npm install          (una vez: puppeteer-core)
 *   node manual.mjs compras                     (un manual: guias/compras.mjs)
 *   node manual.mjs todos                       (todos los de guias/)
 *
 * Cada guía (guias/<slug>.mjs) dice qué pantallas mostrar y qué resaltar. El motor:
 *   1) abre la COPIA de OpForce (https://localhost:8445, contenedor zafora-manuales sobre la base zafora_manuales; ver crear-copia.sh) con una sesión del usuario ZAFORA_USUARIO (304 por defecto; sesion.php);
 *   2) en cada paso hace las acciones (clic, escribir…), dibuja los recuadros numerados y atenúa el resto;
 *   3) arma el PDF (portada, para qué sirve, quién hace qué, mapa de pasos, un paso por hoja, recuerda) en
 *      docs/manuales/Manual - <Título>.pdf. Las capturas quedan en scripts/manuales/salida/<slug>/.
 * Nada se guarda en OpForce: las guías solo navegan, abren y escriben sin enviar formularios.
 */
import puppeteer from 'puppeteer-core';
import { execSync } from 'node:child_process';
import { existsSync, mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

process.env.NODE_TLS_REJECT_UNAUTHORIZED = '0'; // solo para leer los íconos de la copia local (certificado propio)
const AQUI = dirname(fileURLToPath(import.meta.url));
const RAIZ = resolve(AQUI, '../..');
const BASE = process.env.ZAFORA_URL || 'https://localhost:8445'; // copia aislada (crear-copia.sh), no la OpForce real
const CONTENEDOR = process.env.ZAFORA_CONTENEDOR || 'zafora-manuales';
const USUARIO = process.env.ZAFORA_USUARIO || '304';
const CHROME = [process.env.CHROME, 'C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'].find((c) => c && existsSync(c));
const SALIDA_PDF = join(RAIZ, 'docs', 'manuales');
const ACENTO = '#E8590C'; // naranja de señalado: contrasta con el azul/verde de OpForce

// ───────────────────────── sesión y navegador ─────────────────────────
const cookies = {};
function cookieSesion(usuario = USUARIO) {
    if (cookies[usuario]) return cookies[usuario];
    execSync(`docker cp "${join(AQUI, 'sesion.php')}" ${CONTENEDOR}:/tmp/sesion.php`, { env: { ...process.env, MSYS_NO_PATHCONV: '1' } });
    const out = execSync(`docker exec ${CONTENEDOR} php /tmp/sesion.php ${usuario}`, { env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).toString();
    const ck = JSON.parse(out.slice(out.indexOf('{')));
    return (cookies[usuario] = { name: ck.nombre, value: ck.valor, domain: new URL(BASE).hostname, path: '/', secure: true, httpOnly: true });
}

const CSS_CAPTURA = `
  .px-top__env{display:none!important}
  *,*::before,*::after{animation-duration:0s!important;animation-delay:0s!important;transition:none!important;caret-color:transparent!important}
  .toast,#toast-container{display:none!important}
`;

// Dibuja los recuadros numerados y la atenuación. Corre dentro de la página.
function dibujarMarcas(marcas, acento, atenuar) {
    document.getElementById('zm-capa')?.remove();
    const visibles = (el) => { const r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0; };
    const buscar = (m) => {
        let els = [...document.querySelectorAll(m.sel || '*')].filter(visibles);
        if (m.texto) {
            const t = m.texto.toLowerCase();
            els = els.filter((e) => (e.innerText || e.value || e.placeholder || '').toLowerCase().includes(t));
            // el más interno que contiene el texto
            els = els.filter((e) => !els.some((o) => o !== e && e.contains(o)));
        }
        return els[m.cual || 0] || null;
    };
    const encontrados = marcas.map((m) => ({ m, el: buscar(m) }));
    const faltan = encontrados.filter((x) => !x.el).map((x) => x.m.sel + (x.m.texto ? ` «${x.m.texto}»` : ''));
    const W = innerWidth, H = innerHeight;
    const capa = document.createElement('div');
    capa.id = 'zm-capa';
    capa.style.cssText = 'position:fixed;inset:0;z-index:2147483646;pointer-events:none;';
    const rects = encontrados.filter((x) => x.el).map(({ m, el }) => {
        const r = el.getBoundingClientRect(), p = m.margen ?? 6;
        return { n: m.n, x: Math.max(2, r.left - p), y: Math.max(2, r.top - p), w: Math.min(W - 4, r.width + 2 * p), h: Math.min(H - 4, r.height + 2 * p), lado: m.lado };
    });
    if (atenuar && rects.length) {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('width', W); svg.setAttribute('height', H);
        svg.style.cssText = 'position:absolute;inset:0';
        svg.innerHTML = `<defs><mask id="zm-m"><rect width="${W}" height="${H}" fill="#fff"/>${rects.map((r) => `<rect x="${r.x}" y="${r.y}" width="${r.w}" height="${r.h}" rx="10" fill="#000"/>`).join('')}</mask></defs>
            <rect width="${W}" height="${H}" fill="rgba(15,23,42,.42)" mask="url(#zm-m)"/>`;
        capa.appendChild(svg);
    }
    rects.forEach((r) => {
        const b = document.createElement('div');
        b.style.cssText = `position:absolute;left:${r.x}px;top:${r.y}px;width:${r.w}px;height:${r.h}px;border:3px solid ${acento};border-radius:10px;box-shadow:0 0 0 5px ${acento}33,0 6px 20px ${acento}55;`;
        capa.appendChild(b);
        if (r.n != null) {
            const n = document.createElement('div');
            const izq = r.lado === 'derecha' ? r.x + r.w - 16 : r.x - 16;
            n.textContent = r.n;
            n.style.cssText = `position:absolute;left:${Math.max(2, Math.min(W - 36, izq))}px;top:${Math.max(2, r.y - 16)}px;width:34px;height:34px;border-radius:50%;background:${acento};color:#fff;font:800 18px/34px 'Plus Jakarta Sans',system-ui,sans-serif;text-align:center;border:3px solid #fff;box-shadow:0 3px 10px rgba(0,0,0,.35);`;
            capa.appendChild(n);
        }
    });
    document.body.appendChild(capa);
    // zona que encierra todas las marcas (para recortar)
    const u = rects.reduce((a, r) => ({ x1: Math.min(a.x1, r.x), y1: Math.min(a.y1, r.y), x2: Math.max(a.x2, r.x + r.w), y2: Math.max(a.y2, r.y + r.h) }), { x1: W, y1: H, x2: 0, y2: 0 });
    return { faltan, union: rects.length ? u : null };
}

async function accion(p, a) {
    const sel = (s, texto) => p.evaluateHandle((s, texto) => {
        const els = [...document.querySelectorAll(s)].filter((e) => e.getClientRects().length);
        return texto ? els.find((e) => (e.innerText || e.value || '').toLowerCase().includes(texto.toLowerCase())) : els[0];
    }, s, texto || null);
    if (a.click) { const h = await sel(a.click, a.texto); if (h.asElement()) await h.asElement().click(); else console.warn('   ! no encontré para clic:', a.click, a.texto || ''); }
    if (a.escribir) { const [s, t] = a.escribir; const h = await sel(s); if (h.asElement()) { await h.asElement().click({ count: 3 }); await h.asElement().type(t, { delay: 15 }); } else console.warn('   ! no encontré para escribir:', s); }
    if (a.elegir) { const [s, v] = a.elegir; await p.select(s, v).catch(() => console.warn('   ! no pude elegir', s, v)); }
    if (a.abrir) await p.$$eval(a.abrir, (els) => els.forEach((e) => { if ('open' in e) e.open = true; else e.click(); }));
    if (a.scroll) await p.$eval(a.scroll, (e) => e.scrollIntoView({ block: 'center' })).catch(() => console.warn('   ! no encontré para scroll:', a.scroll));
    if (a.eval) await p.evaluate(a.eval);
    if (a.esperar) await new Promise((r) => setTimeout(r, a.esperar));
    if (a.tecla) await p.keyboard.press(a.tecla);
    await new Promise((r) => setTimeout(r, a.pausa ?? 350));
}

// El CSS compilado trae los íconos (Font Awesome) con la dirección fija de la OpForce real (localhost:8443):
// en la copia se sirven desde la copia, con permiso de origen cruzado, para que los íconos se vean.
// `bloquear` (opcional, regex): peticiones que se cancelan (p. ej. recursos que en la copia no existen y frenan la carga).
export async function redirigirRecursos(p, bloquear = null) {
    const real = 'https://localhost:8443/';
    if (BASE.startsWith(real) && !bloquear) return;
    await p.setRequestInterception(true);
    p.on('request', async (r) => {
        if (bloquear && bloquear.test(r.url())) return r.abort();
        if (!r.url().startsWith(real) || BASE.startsWith(real)) return r.continue();
        try {
            const res = await fetch(r.url().replace(real, BASE + '/'));
            const body = Buffer.from(await res.arrayBuffer());
            r.respond({ status: res.status, headers: { 'Access-Control-Allow-Origin': '*', 'Content-Type': res.headers.get('content-type') || 'application/octet-stream' }, body });
        } catch { r.continue(); }
    });
}

// En la url, {{sql: select …}} se reemplaza por el resultado de esa consulta en la copia (p. ej. el id de una solicitud de ejemplo).
function resolverUrl(url) {
    return url.replace(/\{\{sql:(.+?)\}\}/g, (_, q) => {
        const v = execSync(`docker exec -i app-db-1 psql -U postgres -d zafora_manuales -tA -v ON_ERROR_STOP=1`, { input: `set search_path to siamotools; ${q};`, env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).toString().trim().split(/\r?\n/).pop();
        if (!v) throw new Error(`La consulta de la url no devolvió nada: ${q}`);
        return v;
    });
}

async function capturarPaso(nav, ck, guia, paso, i, dir) {
    const movil = !!paso.movil;
    const p = await nav.newPage();
    await p.setViewport(movil ? { width: 390, height: 844, deviceScaleFactor: 2, isMobile: true, hasTouch: true } : { width: 1366, height: paso.alto || 860, deviceScaleFactor: 2 });
    await p.setCookie(paso.usuario || guia.usuario ? cookieSesion(paso.usuario || guia.usuario) : ck);
    await p.emulateMediaFeatures([{ name: 'prefers-color-scheme', value: 'light' }]);
    await redirigirRecursos(p, paso.bloquear ? new RegExp(paso.bloquear) : null);
    // Pantallas con sondeo/precarga continua (p. ej. monitores) pueden no llegar nunca a «red quieta»: si el documento ya
    // cargó, se sigue igual. Un goto sin respuesta (null) solo es error si terminó en /login.
    const r = await p.goto(BASE + resolverUrl(paso.url), { waitUntil: 'networkidle2', timeout: paso.espera || Number(process.env.ESPERA) || 90000 }).catch(async (e) => {
        if (e.name !== 'TimeoutError' || (await p.evaluate(() => document.readyState).catch(() => '')) === 'loading') throw e;
        console.warn(`   · paso ${i + 1}: la red no quedó quieta a tiempo; sigo con la página ya cargada`);
        return null;
    });
    if ((r && r.status() >= 400) || /\/login/.test(p.url()) || !/^https?:/.test(p.url())) throw new Error(`Paso ${i + 1} «${paso.titulo}»: ${paso.url} respondió ${r?.status()} → ${p.url()}`);
    await p.addStyleTag({ content: CSS_CAPTURA + (paso.css || '') });
    await p.evaluate(() => document.fonts.ready);
    for (const a of paso.acciones || []) await accion(p, a);
    const marcas = paso.marcas || [];
    // lleva la primera marca a la vista
    if (marcas.length && paso.centrar !== false) {
        await p.evaluate((m) => {
            const els = [...document.querySelectorAll(m.sel || '*')].filter((e) => e.getClientRects().length && (!m.texto || (e.innerText || e.value || '').toLowerCase().includes(m.texto.toLowerCase())));
            const el = els.filter((e) => !els.some((o) => o !== e && e.contains(o)))[m.cual || 0] || els[0];
            if (el) { const r = el.getBoundingClientRect(); if (r.top < 70 || r.bottom > innerHeight - 20) el.scrollIntoView({ block: 'center' }); }
        }, marcas[0]);
        await new Promise((r) => setTimeout(r, 250));
    }
    const { faltan, union } = await p.evaluate(dibujarMarcas, marcas, ACENTO, paso.atenuar !== false);
    if (faltan.length) console.warn(`   ! paso ${i + 1}: no encontré ${faltan.join(' | ')}`);
    let clip;
    if (paso.recorte === 'marcas' && union) {
        const vp = p.viewport(), pad = paso.relleno ?? 60;
        const x = Math.max(0, union.x1 - pad), y = Math.max(0, union.y1 - pad);
        clip = { x, y, width: Math.min(vp.width, union.x2 + pad) - x, height: Math.min(vp.height, union.y2 + pad) - y };
    } else if (!paso.recorte && !movil && union && paso.completa !== true) {
        // Por defecto: sin el menú lateral (si ninguna marca está en él) y sin el espacio vacío de abajo → la captura se ve más grande
        const vp = p.viewport();
        const izq = await p.evaluate(() => { const c = document.querySelector('.sui-content, #page-wrapper, main'); return c ? Math.max(0, c.getBoundingClientRect().left - 8) : 0; });
        const x = union.x1 - 20 > izq ? izq : 0;
        const alto = Math.min(vp.height, Math.max(union.y2 + 70, 520));
        clip = { x, y: 0, width: vp.width - x, height: alto };
    } else if (paso.recorte && paso.recorte !== 'marcas') {
        clip = await p.$eval(paso.recorte, (e) => { const r = e.getBoundingClientRect(); return { x: Math.max(0, r.left - 12), y: Math.max(0, r.top - 12), width: Math.min(innerWidth, r.width + 24), height: Math.min(innerHeight - Math.max(0, r.top - 12), r.height + 24) }; }).catch(() => undefined);
    }
    // `clip` de puppeteer va en coordenadas del documento; las de arriba son de la ventana: si la página quedó
    // desplazada (p. ej. al centrar una tabla larga), se suma el desplazamiento para no partir la captura.
    if (clip) { const [sx, sy] = await p.evaluate(() => [scrollX, scrollY]); clip = { ...clip, x: clip.x + sx, y: clip.y + sy }; }
    const archivo = join(dir, `${String(i + 1).padStart(2, '0')}.jpg`);
    await p.screenshot({ path: archivo, type: 'jpeg', quality: 86, clip });
    await p.close();
    return { archivo, movil, faltan };
}

// ───────────────────────── PDF ─────────────────────────
const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
// **negrita** dentro de los textos cortos
const txt = (s) => esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/«(.+?)»/g, '<span class="btn-ref">$1</span>');
const img64 = (f) => 'data:image/jpeg;base64,' + readFileSync(f).toString('base64');

function htmlManual(g, capturas) {
    const c = g.color || '#1b6aa8';
    const pasosMapa = g.pasos.map((s, i) => `<div class="mapa__p"><span class="num">${i + 1}</span><i class="${s.icono || 'fas fa-hand-pointer'}"></i><b>${esc(s.corto || s.titulo)}</b></div>`).join('<i class="fas fa-arrow-right mapa__fl"></i>');
    const hojaPaso = (s, i) => {
        const cap = capturas[i];
        const notas = (s.marcas || []).filter((m) => m.n != null && m.nota).map((m) => `<li><span class="num">${m.n}</span><span>${txt(m.nota)}</span></li>`).join('');
        const imagen = cap.movil
            ? `<div class="movil-wrap"><div class="tel"><img src="${img64(cap.archivo)}"></div>${notas ? `<ol class="notas notas--col">${notas}</ol>` : ''}</div>`
            : `<figure class="cap"><img src="${img64(cap.archivo)}"></figure>${notas ? `<ol class="notas">${notas}</ol>` : ''}`;
        return `<section class="hoja paso">
            <header class="paso__head"><span class="paso__n">${i + 1}</span><div><small>${esc(s.quien || '')}</small><h2>${esc(s.titulo)}</h2>${s.texto ? `<p>${txt(s.texto)}</p>` : ''}</div><i class="${s.icono || 'fas fa-hand-pointer'} paso__ico"></i></header>
            ${s.ruta ? `<div class="ruta"><i class="fas fa-location-dot"></i> ${s.ruta.split('>').map((x) => `<span>${esc(x.trim())}</span>`).join('<i class="fas fa-chevron-right"></i>')}</div>` : ''}
            ${imagen}
            ${s.tip ? `<div class="tip"><i class="fas fa-lightbulb"></i><span>${txt(s.tip)}</span></div>` : ''}
            ${s.ojo ? `<div class="tip tip--ojo"><i class="fas fa-triangle-exclamation"></i><span>${txt(s.ojo)}</span></div>` : ''}
            <footer class="pie">OpForce · Manual de ${esc(g.titulo)}<span>${i + 3}</span></footer>
        </section>`;
    };
    return `<!doctype html><html lang="es"><head><meta charset="utf-8">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
@page{size:A4;margin:0}
*{box-sizing:border-box}
:root{--c:${c};--a:${ACENTO};--t:#18252B;--s:#5b6b75}
body{margin:0;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:var(--t);-webkit-print-color-adjust:exact;print-color-adjust:exact}
.hoja{width:210mm;height:297mm;padding:16mm 15mm 18mm;position:relative;page-break-after:always;overflow:hidden;display:flex;flex-direction:column;gap:5mm}
.num{display:inline-grid;place-items:center;min-width:26px;height:26px;border-radius:50%;background:var(--a);color:#fff;font-weight:800;font-size:14px;flex:none}
.btn-ref{display:inline-block;padding:0 7px;border-radius:6px;background:#eef3f6;border:1px solid #cfdbe2;font-weight:700;white-space:nowrap}
/* portada */
.portada{padding:0;background:var(--t);color:#fff}
.portada__banda{background:var(--c);flex:1;padding:24mm 18mm;display:flex;flex-direction:column;justify-content:flex-end;position:relative;overflow:hidden}
.portada__banda::after{content:"";position:absolute;right:-60mm;top:-50mm;width:170mm;height:170mm;border-radius:50%;background:rgba(255,255,255,.08)}
.portada__ico{width:34mm;height:34mm;border-radius:9mm;background:#fff;color:var(--c);display:grid;place-items:center;font-size:17mm;box-shadow:0 10px 30px rgba(0,0,0,.25);margin-bottom:12mm;position:relative;z-index:1}
.portada small{font-size:15px;letter-spacing:.2em;text-transform:uppercase;opacity:.85;font-weight:700}
.portada h1{font-size:46px;line-height:1.05;margin:3mm 0 5mm;font-weight:800}
.portada p{font-size:18px;max-width:150mm;margin:0;opacity:.95;line-height:1.4}
.portada__pie{padding:9mm 18mm;display:flex;justify-content:space-between;align-items:center;font-size:13px;opacity:.85}
.portada__pie b{font-size:18px;letter-spacing:.02em}
/* intro */
h2.t{font-size:24px;margin:0;display:flex;align-items:center;gap:10px}
h2.t i{color:var(--c)}
.sirve{display:grid;grid-template-columns:repeat(3,1fr);gap:5mm}
.sirve div{border-radius:5mm;padding:6mm 5mm;background:#f5f8fa;border:1px solid #e3eaee;text-align:center}
.sirve i{font-size:30px;color:var(--c);margin-bottom:3mm;display:block}
.sirve>div>b{display:block;font-size:15px;margin-bottom:1.5mm}
.sirve span{font-size:12.5px;color:var(--s);line-height:1.4}
.roles{display:grid;grid-template-columns:repeat(2,1fr);gap:4mm}
.rol{display:flex;gap:4mm;align-items:flex-start;padding:4.5mm;border-radius:4mm;border:1px solid #e3eaee}
.rol i{width:12mm;height:12mm;border-radius:3mm;display:grid;place-items:center;background:var(--c);color:#fff;font-size:18px;flex:none}
.rol>div>b{display:block;font-size:14.5px}
.rol span{font-size:12.5px;color:var(--s);line-height:1.4}
.mapa{display:flex;flex-wrap:wrap;align-items:center;gap:3mm 2.5mm}
.mapa__p{display:flex;align-items:center;gap:2.5mm;padding:2.5mm 4mm 2.5mm 2.5mm;border-radius:20mm;background:#fff;border:1.5px solid var(--c);font-size:12.5px}
.mapa__p i{color:var(--c)}
.mapa__fl{color:#a9b7bf;font-size:13px}
.donde{display:flex;align-items:center;gap:4mm;padding:4mm 5mm;border-radius:4mm;background:#f5f8fa;font-size:13.5px}
.donde>i{font-size:22px;color:var(--c)}
/* pasos */
.paso__head{display:flex;gap:5mm;align-items:center;padding-bottom:4mm;border-bottom:3px solid var(--c)}
.paso__n{width:17mm;height:17mm;border-radius:50%;background:var(--c);color:#fff;font-size:30px;font-weight:800;display:grid;place-items:center;flex:none}
.paso__head small{font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--c)}
.paso__head h2{margin:.5mm 0 1mm;font-size:23px;line-height:1.15}
.paso__head p{margin:0;font-size:13.5px;color:var(--s);line-height:1.4}
.paso__head>div{flex:1}
.paso__ico{font-size:30px;color:var(--c);opacity:.25}
.ruta{display:flex;align-items:center;flex-wrap:wrap;gap:2mm;font-size:12px;color:var(--s)}
.ruta>i:first-child{color:var(--a)}
.ruta span{padding:1mm 3mm;border-radius:2mm;background:#eef3f6;font-weight:700;color:var(--t)}
.ruta .fa-chevron-right{font-size:9px}
.cap{margin:0;flex:0 1 auto;min-height:0;display:flex;justify-content:center}
.cap img{max-width:100%;max-height:172mm;object-fit:contain;border-radius:3mm;border:1px solid #d5dee4;box-shadow:0 6px 22px rgba(16,24,40,.14)}
.movil-wrap{display:flex;gap:8mm;align-items:center;justify-content:center;flex:0 1 auto;min-height:0}
.tel{width:70mm;padding:3mm;border-radius:9mm;background:#18252B;box-shadow:0 10px 30px rgba(16,24,40,.3);flex:none}
.tel img{width:100%;border-radius:6mm;display:block;max-height:140mm;object-fit:cover;object-position:top}
.notas{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:2.5mm 6mm}
.notas li{display:flex;gap:3mm;align-items:flex-start;font-size:13px;line-height:1.35;padding:2.5mm 3mm;border-radius:3mm;background:#fff7f2;border:1px solid #fbd9c4}
.notas--col{grid-template-columns:1fr;flex:1}
.tip{display:flex;gap:3.5mm;align-items:center;padding:3.5mm 4.5mm;border-radius:3.5mm;background:#eefaf3;border:1px solid #bfe8cf;font-size:13px;line-height:1.4}
.tip i{font-size:19px;color:#16a34a}
.tip--ojo{background:#fff8e6;border-color:#f6dc8f}
.tip--ojo i{color:#d97706}
.pie{position:absolute;left:15mm;right:15mm;bottom:8mm;display:flex;justify-content:space-between;font-size:10.5px;color:#8a99a2;border-top:1px solid #e3eaee;padding-top:2.5mm}
/* recuerda */
.recuerda{display:grid;gap:3.5mm}
.recuerda div{display:flex;gap:4mm;align-items:center;padding:4mm 5mm;border-radius:4mm;background:#f5f8fa;font-size:14px}
.recuerda i{font-size:20px;color:var(--c);width:8mm;text-align:center}
.ayuda{margin-top:auto;border-radius:5mm;padding:7mm;background:var(--t);color:#fff;display:flex;gap:6mm;align-items:center}
.ayuda i{font-size:34px;color:#7dd3fc}
.ayuda b{font-size:17px;display:block;margin-bottom:1mm}
.ayuda span{font-size:13px;opacity:.85}
</style></head><body>
<section class="hoja portada">
  <div class="portada__banda"><div class="portada__ico"><i class="${g.icono}"></i></div>
    <small>Manual de uso</small><h1>${esc(g.titulo)}</h1><p>${txt(g.subtitulo)}</p></div>
  <div class="portada__pie"><b>OpForce</b><span>${esc(g.fecha || new Date().toLocaleDateString('es-CO', { month: 'long', year: 'numeric' }))}</span></div>
</section>
<section class="hoja">
  <h2 class="t"><i class="fas fa-bullseye"></i> ¿Para qué sirve?</h2>
  <div class="sirve">${g.sirve.map((s) => `<div><i class="${s.icono}"></i><b>${esc(s.titulo)}</b><span>${txt(s.texto)}</span></div>`).join('')}</div>
  <h2 class="t"><i class="fas fa-users"></i> ¿Quién hace qué?</h2>
  <div class="roles">${g.roles.map((r) => `<div class="rol"><i class="${r.icono}"></i><div><b>${esc(r.quien)}</b><span>${txt(r.hace)}</span></div></div>`).join('')}</div>
  <h2 class="t"><i class="fas fa-route"></i> Los pasos de un vistazo</h2>
  <div class="mapa">${pasosMapa}</div>
  ${g.donde ? `<div class="donde"><i class="fas fa-compass"></i><span>${txt(g.donde)}</span></div>` : ''}
  <footer class="pie">OpForce · Manual de ${esc(g.titulo)}<span>2</span></footer>
</section>
${g.pasos.map(hojaPaso).join('\n')}
<section class="hoja">
  <h2 class="t"><i class="fas fa-circle-check"></i> Recuerda</h2>
  <div class="recuerda">${(g.recuerda || []).map((r) => `<div><i class="${r.icono}"></i><span>${txt(r.texto)}</span></div>`).join('')}</div>
  <div class="ayuda"><i class="fas fa-headset"></i><div><b>¿Algo no funciona o tienes dudas?</b><span>Entra a <b>Tecnología › Mesa de servicios › Pedir ayuda</b> y cuéntanos qué pasó. También puedes tocar <b>Guía</b> junto al título de cada pantalla.</span></div></div>
  <footer class="pie">OpForce · Manual de ${esc(g.titulo)}<span>${g.pasos.length + 3}</span></footer>
</section>
</body></html>`;
}

// ───────────────────────── principal ─────────────────────────
async function hacer(nav, ck, slug) {
    const g = (await import(pathToFileURL(join(AQUI, 'guias', `${slug}.mjs`)).href + `?t=${Date.now()}`)).default;
    const dir = join(AQUI, 'salida', slug);
    mkdirSync(dir, { recursive: true });
    console.log(`▶ ${g.titulo} (${g.pasos.length} pasos)`);
    const capturas = [];
    const solo = process.env.PASO ? Number(process.env.PASO) - 1 : null; // PASO=3 rehace solo esa captura
    for (const [i, paso] of g.pasos.entries()) {
        const archivo = join(dir, `${String(i + 1).padStart(2, '0')}.jpg`);
        if (solo != null && solo !== i && existsSync(archivo)) { capturas.push({ archivo, movil: !!paso.movil }); continue; }
        console.log(`  · ${i + 1}. ${paso.titulo}`);
        capturas.push(await capturarPaso(nav, ck, g, paso, i, dir));
    }
    const html = htmlManual(g, capturas);
    writeFileSync(join(dir, 'manual.html'), html);
    const p = await nav.newPage();
    await p.setContent(html, { waitUntil: 'networkidle0', timeout: 90000 });
    await p.evaluate(() => document.fonts.ready);
    mkdirSync(SALIDA_PDF, { recursive: true });
    const pdf = join(SALIDA_PDF, `Manual - ${g.titulo}.pdf`);
    await p.pdf({ path: pdf, format: 'A4', printBackground: true, preferCSSPageSize: true });
    // vista previa de cada hoja (para revisar sin abrir el PDF)
    if (process.env.VISTAS) {
        await p.setViewport({ width: 794, height: 1123, deviceScaleFactor: 1 });
        const n = await p.$$eval('.hoja', (h) => h.length);
        for (let k = 0; k < n; k++) {
            const box = await p.$$eval('.hoja', (h, k) => { const r = h[k].getBoundingClientRect(); return { x: r.left, y: r.top + scrollY, width: r.width, height: r.height }; }, k);
            await p.screenshot({ path: join(dir, `hoja-${k + 1}.png`), clip: box, captureBeyondViewport: true });
        }
    }
    await p.close();
    console.log(`  ✓ ${pdf}`);
    return pdf;
}

const pedidos = process.argv.slice(2);
if (!pedidos.length) { console.log('Uso: node manual.mjs <guía…> | todos'); process.exit(1); }
const slugs = pedidos[0] === 'todos' ? readdirSync(join(AQUI, 'guias')).filter((f) => f.endsWith('.mjs') && !f.startsWith('_')).map((f) => f.replace(/\.mjs$/, '')) : pedidos;
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true, acceptInsecureCerts: true, args: ['--ignore-certificate-errors', '--font-render-hinting=none'] });
let error = 0;
try {
    const ck = cookieSesion();
    for (const s of slugs) {
        try { await hacer(nav, ck, s); } catch (e) { error = 1; console.error(`✗ ${s}: ${e.message}`); }
    }
} finally { await nav.close(); }
process.exit(error);
