/*
 * Manuales · sube los PDF de docs/manuales a TIC › Manuales y guías (un artículo «manual» por módulo, con el PDF adjunto).
 *   node publicar.mjs                 → en la OpForce real (contenedor app-web-1)
 *   node publicar.mjs --copia         → en la copia (zafora-manuales), para revisar primero
 *   node publicar.mjs compras ...     → solo esas guías
 * El PDF se copia a storage/app/tic/conocimiento/manuales/<slug>.pdf (carpeta compartida con el contenedor).
 */
import { execSync } from 'node:child_process';
import { copyFileSync, existsSync, mkdirSync, readdirSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const AQUI = dirname(fileURLToPath(import.meta.url));
const RAIZ = resolve(AQUI, '../..');
const args = process.argv.slice(2);
const copia = args.includes('--copia');
const contenedor = copia ? 'zafora-manuales' : 'app-web-1';
const pedidos = args.filter((a) => !a.startsWith('--'));
const slugs = pedidos.length ? pedidos : readdirSync(join(AQUI, 'guias')).filter((f) => f.endsWith('.mjs') && !f.startsWith('_')).map((f) => f.replace(/\.mjs$/, ''));

const destino = join(RAIZ, 'storage', 'app', 'tic', 'conocimiento', 'manuales');
mkdirSync(destino, { recursive: true });
const lista = [];
for (const slug of slugs) {
    const g = (await import(pathToFileURL(join(AQUI, 'guias', `${slug}.mjs`)).href)).default;
    const pdf = join(RAIZ, 'docs', 'manuales', `Manual - ${g.titulo}.pdf`);
    if (!existsSync(pdf)) { console.log(`· ${g.titulo}: aún no tiene PDF, lo salto`); continue; }
    copyFileSync(pdf, join(destino, `${slug}.pdf`));
    const limpio = (s) => String(s).replace(/\*\*/g, '');
    const contenido = [
        `**${limpio(g.subtitulo)}**`, '',
        '📄 **Descarga el manual en PDF** (adjunto abajo): tiene cada pantalla con lo que debes tocar señalado.', '',
        '## ¿Para qué sirve?', ...g.sirve.map((s) => `- **${s.titulo}:** ${limpio(s.texto)}`), '',
        '## ¿Quién hace qué?', ...g.roles.map((r) => `- **${r.quien}:** ${limpio(r.hace)}`), '',
        '## Pasos', ...g.pasos.map((p, i) => `${i + 1}. **${p.titulo}**${p.texto ? ` — ${limpio(p.texto)}` : ''}`), '',
        ...(g.donde ? ['## ¿Dónde está?', limpio(g.donde), ''] : []),
        ...(g.recuerda?.length ? ['## Recuerda', ...g.recuerda.map((r) => `- ${limpio(r.texto)}`)] : []),
    ].join('\n');
    lista.push({ slug, titulo: g.titulo, resumen: limpio(g.subtitulo), proceso: g.proceso, contenido });
}
const env = { ...process.env, MSYS_NO_PATHCONV: '1' };
execSync(`docker cp "${join(AQUI, 'publicar.php')}" ${contenedor}:/tmp/publicar.php`, { env });
process.stdout.write(execSync(`docker exec -i ${contenedor} php /tmp/publicar.php`, { input: JSON.stringify(lista), env }).toString());
