// Manual de Dotación e inventario. Formato de guía: ver guias/_formato.md
// Usa los datos reales de la copia. El bodeguero de ejemplo (manual.bodega, rol «salidas») está asignado a la bodega
// PALERMO (semillas/dotacion-inventario.php).
import { execSync } from 'node:child_process';

const bodega = 'manual.bodega';
const porConfirmar = `{{sql: select i."INVE_ID" from "INVENTARIOS" i join "BODEGAS" b using ("BODE_ID") where b."BODE_NOMBRE" = 'PALERMO' and i."INVE_ESTADO" = 'POR CONFIRMAR' and i."INVE_FECHAELIMINADO" is null order by i."INVE_ID" desc limit 1}}`;

// Código (INVE_ID) de esa misma entrada, para escribirlo en el buscador de la tabla
const idPorConfirmar = execSync('docker exec -i app-db-1 psql -U postgres -d zafora_manuales -tA', { input: `set search_path to siamotools; ${porConfirmar.slice(7, -2)};`, env: { ...process.env, MSYS_NO_PATHCONV: '1' } }).toString().trim().split(String.fromCharCode(10)).pop().trim();

// Espera a que la tabla (datatable por ajax) tenga filas y desaparezca «Procesando…» (la copia puede ir lenta)
const esperarTabla = { eval: `new Promise((r) => { const t = Date.now(); const f = () => ((document.querySelector('#tabla tbody td:not(.dataTables_empty)') && !document.body.innerText.includes('Procesando')) || Date.now() - t > 85000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 800 };
const esperarListo = { eval: `new Promise((r) => { const t = Date.now(); const f = () => (!document.body.innerText.includes('Procesando') || Date.now() - t > 60000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 500 };

const guia = {
    slug: 'dotacion-inventario',
    titulo: 'Dotación e inventario',
    proceso: 'compras',
    color: '#8C6A3F',
    icono: 'fas fa-boxes-stacked',
    subtitulo: 'Lo que entra a cada bodega y la dotación que se entrega a cada empleado, con su talla.',
    sirve: [
        { icono: 'fas fa-truck-ramp-box', titulo: 'Entradas', texto: 'Lo que llega del proveedor a **cada bodega**.' },
        { icono: 'fas fa-clipboard-check', titulo: 'Confirmar', texto: 'El bodeguero confirma que **sí llegó**.' },
        { icono: 'fas fa-shirt', titulo: 'Entregar', texto: 'Dotación a cada empleado, **con soporte en PDF**.' },
    ],
    roles: [
        { icono: 'fas fa-user-tie', quien: 'Compras / Administración', hace: 'Registra las **entradas** y mantiene productos, bodegas y tallas.' },
        { icono: 'fas fa-warehouse', quien: 'Bodeguero', hace: 'Confirma las entradas **POR CONFIRMAR** de su bodega y entrega la dotación.' },
    ],
    donde: 'Menú superior › **Compras** › Dotación › Entradas / Entregas de dotación / Productos / Bodegas.',
    pasos: [
        {
            quien: 'Compras', titulo: 'Revisa las entradas', corto: 'Entradas', icono: 'fas fa-truck-ramp-box',
            url: '/cnfg-dotacion/inventarios', ruta: 'Dotación > Entradas',
            texto: 'Cada fila es un producto que entró a una bodega.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input.form-control.input-sm', nota: 'Busca por **bodega, producto o estado**.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'La flecha de la fila muestra **estado**, cantidad y proveedor.' },
                { n: 3, sel: 'button[data-target^="#pregModalImport"]', nota: 'Carga muchas entradas desde **Excel**.' },
                { n: 4, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** para una entrada.' },
            ],
        },
        {
            quien: 'Compras', titulo: 'Registra una entrada', corto: 'Registrar', icono: 'fas fa-file-circle-plus',
            url: '/cnfg-dotacion/inventarios/create', ruta: 'Entradas > Crear Nuevo',
            texto: 'Qué llegó, de qué proveedor, a qué bodega y en qué talla.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has([name="BODE_ID"])', nota: 'La **bodega** que lo recibe.' },
                { n: 2, sel: 'div[class^="input-"]:has([name="PROD_ID"])', nota: 'El **producto**, la **cantidad** y el **valor total**.' },
                { n: 3, sel: 'div[class^="input-"]:has([name="TADO_ID"])', nota: 'La **talla** (o «única»).' },
                { n: 4, sel: 'div[class^="input-"]:has([name="INVE_ESTADO"])', nota: 'Déjala **POR CONFIRMAR**: el bodeguero la confirma.' },
                { n: 5, sel: 'button[name="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
            tip: 'Al guardar, el bodeguero y compras reciben un **correo** para confirmar.',
        },
        {
            quien: 'Bodeguero', titulo: 'Tus entradas por confirmar', corto: 'Pendientes', icono: 'fas fa-hourglass-half', usuario: bodega,
            url: '/cnfg-dotacion/inventarios', ruta: 'Dotación > Entradas',
            acciones: [
                // Busca por su código la última entrada POR CONFIRMAR de la bodega y abre su detalle
                { escribir: ['.dataTables_filter input, input.form-control.input-sm', idPorConfirmar], pausa: 1500 },
                { eval: `new Promise((r) => { const t = Date.now(); const f = () => (!document.body.innerText.includes('Procesando') || Date.now() - t > 60000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 600 },
                { click: '#tabla tbody tr:first-child td.dtr-control, #tabla tbody tr:first-child td:first-child' }, { esperar: 600 },
            ],
            texto: 'Solo ves las entradas de **tu bodega**.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input.form-control.input-sm', nota: 'Busca por **producto o código**.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'La flecha muestra el **estado** (POR CONFIRMAR) y la **cantidad**.' },
                { n: 3, sel: '#tabla tbody a[name="edit"]', nota: 'El lápiz abre la entrada para **confirmarla**.' },
            ],
        },
        {
            quien: 'Bodeguero', titulo: 'Confirma que llegó', corto: 'Confirmar', icono: 'fas fa-clipboard-check', usuario: bodega,
            url: '/cnfg-dotacion/inventarios/' + porConfirmar + '/edit', ruta: 'Entradas > Editar',
            acciones: [{ eval: `window.jQuery && jQuery('#INVE_ESTADO').val('CONFIRMADA').trigger('change')` }],
            texto: 'Cambia el estado y guarda.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has([name="INVE_CANTIDAD"])', nota: 'Verifica la **cantidad** recibida.' },
                { n: 2, sel: 'div[class^="input-"]:has([name="INVE_ESTADO"])', nota: 'Elige **CONFIRMADA** (o **RECHAZADA** si no llegó bien).' },
                { n: 3, sel: 'div[class^="input-"]:has([name="INVE_OBSERVACIONES"])', nota: 'Anota cualquier novedad.' },
                { n: 4, sel: 'button[name="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
            ojo: 'Solo lo **CONFIRMADO** (o ACTIVO) cuenta en el stock para entregar.',
        },
        {
            quien: 'Bodeguero', titulo: 'Entrega la dotación', corto: 'Entregar', icono: 'fas fa-shirt', usuario: bodega,
            url: '/cnfg-dotacion/salidas/create', ruta: 'Dotación > Entregas de dotación > Crear Nuevo',
            texto: 'Quién la recibe, qué, de qué bodega y en qué talla.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has([name="TERC_ID"])', nota: 'El **empleado** que la recibe.' },
                { n: 2, sel: 'div[class^="input-"]:has([name="PROD_ID"])', nota: 'El **producto**: la bodega muestra solo las que lo tienen.' },
                { n: 3, sel: 'div[class^="input-"]:has([name="TADO_ID"])', nota: 'La **talla** y la **cantidad**.' },
                { n: 4, sel: 'button[name="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
            ojo: 'Si no hay stock confirmado suficiente, OpForce no deja guardar la entrega.',
        },
        {
            quien: 'Bodeguero', titulo: 'Imprime el soporte', corto: 'Soporte', icono: 'fas fa-file-pdf',
            url: '/cnfg-dotacion/salidas', ruta: 'Dotación > Entregas de dotación',
            texto: 'Cada entrega queda registrada con el empleado y su firma en el soporte.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input.form-control.input-sm', nota: 'Busca por **cédula o nombre** del empleado.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'Qué se entregó, talla, cantidad y fecha.' },
                { n: 3, sel: '#tabla tbody a[href*="soportes"]', nota: 'Genera el **soporte en PDF** para firmar.' },
            ],
        },
        {
            quien: 'Compras', titulo: 'Mantén los productos', corto: 'Productos', icono: 'fas fa-tags',
            url: '/cnfg-dotacion/productos', ruta: 'Dotación > Productos',
            texto: 'El catálogo con su código SAP, precio y categoría.',
            marcas: [
                { n: 1, sel: '#tabla tbody tr', nota: '**Código SAP**, descripción, precio y **categoría**.' },
                { n: 2, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** producto.' },
            ],
            tip: 'En **Categorías** se define si la categoría maneja stock y si los supervisores pueden entregarla.',
        },
        {
            quien: 'Administración', titulo: 'Bodegas y bodegueros', corto: 'Bodegas', icono: 'fas fa-warehouse',
            url: '/cnfg-dotacion/bodegas', ruta: 'Dotación > Bodegas',
            texto: 'Cada bodega dice quién la atiende.',
            marcas: [
                { n: 1, sel: '#tabla tbody tr', nota: 'En **Observaciones** van las **cédulas** de los bodegueros, separadas por coma.' },
                { n: 2, sel: '#tabla tbody a[name="edit"]', nota: 'El lápiz edita la bodega.' },
                { n: 3, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** bodega.' },
            ],
            tip: 'Las **subbodegas** (estantes o puntos dentro de una bodega) y las **tallas** se crean igual en su menú.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-hourglass-half', texto: 'Las entradas nuevas quedan **POR CONFIRMAR** hasta que el bodeguero las confirma.' },
        { icono: 'fas fa-boxes-stacked', texto: 'Solo lo **confirmado** se puede entregar.' },
        { icono: 'fas fa-ruler', texto: 'Elige siempre la **talla** correcta: el stock se cuenta por talla.' },
        { icono: 'fas fa-file-signature', texto: 'Imprime el **soporte** de cada entrega y hazlo firmar.' },
    ],
};

// Antes de cada captura: esperar a que carguen las tablas (o al menos a que se quite «Procesando…»)
for (const p of guia.pasos) p.acciones = [(p.marcas || []).some((m) => m.sel.includes('#tabla')) ? esperarTabla : esperarListo, ...(p.acciones || [])];

export default guia;
