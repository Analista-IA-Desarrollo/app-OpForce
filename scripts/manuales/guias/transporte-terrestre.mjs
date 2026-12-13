// Manual de Transporte terrestre (rutas de transporte secundario). Formato de guía: ver guias/_formato.md
// El tablero de control sale vacío para HOY después de las 2 p. m.: se muestra el último día anterior con rutas ya marcadas
// (la base está en UTC: «hoy» se calcula en hora de Colombia).
const fecha = `{{sql: select to_char(max("TRSE_FECHA_CARGUE"), 'YYYY-MM-DD') from "TRANSPORTES_SECUNDARIOS" where "TRSE_FECHA_CARGUE"::date < (now() at time zone 'America/Bogota')::date and "TRSE_FECHA_INICIO" is not null and "TRSE_FECHAELIMINADO" is null}}`;
// «Km Final» y «Hora Fin Ruta» solo aparecen al editar: un preoperacional que aún no tiene km final.
const preoAbierto = `{{sql: select max("PREO_ID") from "PREOPERACIONALES" where "PREO_FECHAELIMINADO" is null and "PREO_KMFINAL" is null}}`;
const campo = (texto) => ({ sel: '[class*="col-"]', texto });

export default {
    slug: 'transporte-terrestre',
    titulo: 'Transporte terrestre',
    proceso: 'operaciones',
    color: '#B8964A',
    icono: 'fas fa-truck',
    subtitulo: 'Carga las rutas del día, controla su salida por andén y lleva el registro de cada vehículo.',
    sirve: [
        { icono: 'fas fa-route', titulo: 'Rutas', texto: 'Las rutas del día **por andén**, desde Excel.' },
        { icono: 'fas fa-stopwatch', titulo: 'Control', texto: 'Marca **entrada y salida** de cada ruta.' },
        { icono: 'fas fa-gas-pump', titulo: 'Vehículos', texto: 'Preoperacional, **tanqueos e incidentes** de cada placa.' },
    ],
    roles: [
        { icono: 'fas fa-user-gear', quien: 'Coordinador de transporte', hace: 'Carga las rutas y vigila el **avance del día**.' },
        { icono: 'fas fa-clipboard-check', quien: 'Controlador de andén', hace: 'Marca **ingreso y salida** de cada ruta.' },
        { icono: 'fas fa-id-card', quien: 'Conductor / auxiliar', hace: 'Reporta preoperacional, **tanqueos** e incidentes.' },
    ],
    donde: 'Menú **Operaciones** › **Transporte Terrestre** › Monitor de rutas / Control de rutas / Rutas / Preoperacional / Tanqueos / Incidentes / Vehículos.',
    pasos: [
        {
            quien: 'Coordinador', titulo: 'Carga las rutas del día', corto: 'Cargar', icono: 'fas fa-file-excel',
            url: '/gestion-operativa/transportessecundarios', ruta: 'Transporte Terrestre > Rutas',
            texto: 'Sube el Excel con la ruta de cada andén; quedan para la fecha de hoy.',
            marcas: [
                { n: 1, sel: '#btns-top button.btn-success', nota: '«Cargar rutas»: sube el **Excel** con andén y ruta.' },
                { n: 2, sel: '#btns-top a[name="create"]', nota: '«Crear Nuevo»: agrega **una sola ruta**.' },
                { n: 3, sel: '.dataTables_filter input, input[placeholder*="Buscar"]', nota: 'Busca una ruta por **código o andén**.' },
                { n: 4, sel: '#tabla', nota: 'Todas las rutas con su **inicio y fin**.' },
            ],
        },
        {
            quien: 'Controlador de andén', titulo: 'Controla las rutas por andén', corto: 'Controlar', icono: 'fas fa-table-cells',
            url: '/gestion-operativa/transportessecundarios/control?fecha=' + fecha, ruta: 'Transporte Terrestre > Control de rutas',
            texto: 'Cada columna es un andén; el color dice cómo va cada ruta.',
            marcas: [
                { n: 1, sel: '#fecha', nota: 'Elige la **fecha de cargue**.' },
                { n: 2, sel: '#colTablaT2', nota: 'Rutas por **andén**, en orden de salida.' },
                { n: 3, sel: '#colMonitorT2 .monitor-header', nota: '**Despachadas, en proceso y sin iniciar**.' },
                { n: 4, sel: '#btnReiniciarOperacion', lado: 'derecha', nota: '«Reiniciar Operación»: solo si hay que **empezar de cero**.' },
            ],
            tip: 'La pantalla se actualiza sola cada minuto.',
        },
        {
            quien: 'Controlador de andén', titulo: 'Marca ingreso y salida', corto: 'Marcar', icono: 'fas fa-clock',
            url: '/gestion-operativa/transportessecundarios/control?fecha=' + fecha, ruta: 'Control de rutas > Ruta',
            acciones: [{ click: '#colTablaT2 button[name="edit"]', pausa: 900 }],
            texto: 'Toca el código de la ruta y anota la hora.',
            recorte: 'marcas', relleno: 60,
            marcas: [
                { n: 1, sel: '#pregModalAction .input-group:has(#TRSE_FECHA_INICIO), #pregModalAction #TRSE_FECHA_INICIO', nota: '**Fecha ingreso**: cuando el vehículo llega al andén.' },
                { n: 2, sel: '#pregModalAction .input-group:has(#TRSE_FECHA_FIN), #pregModalAction #TRSE_FECHA_FIN', nota: '**Fecha salida**: cuando sale con la carga.' },
                { n: 3, sel: '#pregModalAction .modal-footer .btn-submit', nota: 'Guarda. **«Limpiar Ruta»** borra las horas si te equivocaste.' },
            ],
            ojo: 'Una vez guardada la salida, la ruta queda cerrada.',
        },
        {
            quien: 'Coordinador', titulo: 'Mira el avance en el monitor', corto: 'Monitor', icono: 'fas fa-chart-column',
            url: '/dashboard/transporte-secundario', ruta: 'Transporte Terrestre > Monitor de rutas',
            texto: 'Cuántas rutas salieron a tiempo, por andén y por día.',
            marcas: [
                { n: 1, sel: '#table-stats', nota: 'Por **andén**: rutas y tiempos (min, promedio, máximo).' },
                { n: 2, sel: '#table-avances tr.summary', cual: 1, nota: 'Un **día** por fila: rutas cumplidas / total.' },
                { n: 3, sel: '#table-avances tr.summary td:nth-child(2)', cual: 1, nota: 'Verde cumplió, amarillo **casi**, rojo **pendiente**.' },
            ],
            tip: 'Toca la fecha para ver el detalle de cada ruta.',
        },
        {
            quien: 'Conductor', titulo: 'Reporta el preoperacional', corto: 'Preoperacional', icono: 'fas fa-clipboard-list',
            url: '/cnfg-parametrizaciones/preoperacionales', ruta: 'Transporte Terrestre > Preoperacional',
            texto: 'Antes de salir: placa, conductor, hora y kilometraje.',
            marcas: [
                { n: 1, sel: '#btns-top a[name="create"]', nota: '«Crear Nuevo»: un reporte por ruta.' },
                { n: 2, sel: '#btns-top button.btn-success', nota: '«Importar desde Excel» varios a la vez.' },
                { n: 3, sel: '#btns-top a[name="monitor"]', lado: 'derecha', nota: '«Monitor de Rutas»: vehículos **en ruta** ahora.' },
                { n: 4, sel: '#tabla', nota: 'Reportes con **km inicial y final**.' },
            ],
        },
        {
            quien: 'Conductor', titulo: 'Llena el preoperacional', corto: 'Llenar', icono: 'fas fa-pen-to-square', alto: 980,
            url: '/cnfg-parametrizaciones/preoperacionales/' + preoAbierto + '/edit', ruta: 'Preoperacional > Editar',
            texto: 'Al salir llenas el inicio; al volver, la hora y el km final.',
            marcas: [
                { n: 1, ...campo('Vehiculos'), nota: 'La **placa** y el **número de ruta**.' },
                { n: 2, ...campo('Conductor'), nota: 'Quién maneja.' },
                { n: 3, ...campo('Km Inicial'), nota: '**Km inicial** del tablero.' },
                { n: 4, ...campo('Km Final'), nota: 'Al volver: **hora fin** y **km final**.' },
            ],
        },
        {
            quien: 'Conductor', titulo: 'Registra un tanqueo', corto: 'Tanqueo', icono: 'fas fa-gas-pump',
            url: '/cnfg-parametrizaciones/tanqueos/create', ruta: 'Transporte Terrestre > Tanqueos > Crear Nuevo',
            texto: 'Cada vez que tanqueas, con el kilometraje.',
            marcas: [
                { n: 1, ...campo('Vehiculo'), nota: 'El **vehículo** y la fecha y hora.' },
                { n: 2, ...campo('Km Actual'), nota: '**Km actual**: sirve para medir el consumo.' },
                { n: 3, ...campo('Tanqueo Galones'), nota: '**Galones** y **valor** pagado.' },
            ],
        },
        {
            quien: 'Conductor / coordinador', titulo: 'Reporta un incidente', corto: 'Incidente', icono: 'fas fa-triangle-exclamation',
            url: '/cnfg-parametrizaciones/incidentes/create', ruta: 'Transporte Terrestre > Incidentes > Crear Nuevo',
            texto: 'Choques, daños o novedades en la vía.',
            marcas: [
                { n: 1, ...campo('Tipo de Incidente'), nota: '**Tipo** y **gravedad**.' },
                { n: 2, ...campo('Lugar del Incidente'), nota: 'Dónde pasó.' },
                { n: 3, ...campo('Descripción'), nota: 'Qué pasó, en pocas palabras.' },
            ],
            tip: 'Los incidentes quedan en la hoja de vida del vehículo y del conductor.',
        },
        {
            quien: 'Coordinador', titulo: 'Mantén los vehículos al día', corto: 'Vehículos', icono: 'fas fa-van-shuttle',
            url: '/cnfg-parametrizaciones/vehiculos', ruta: 'Transporte Terrestre > Configuración > Vehículos',
            texto: 'Placas, tipo y capacidad de la flota.',
            marcas: [
                { n: 1, sel: '#btns-top a[name="create"]', nota: '«Crear Nuevo»: agrega un **vehículo**.' },
                { n: 2, sel: '#tabla', nota: 'Toca el lápiz de una fila para **editarlo**.' },
            ],
            tip: 'Enlaza cada vehículo con su **equipo de mantenimiento** para que sus km alimenten los mantenimientos.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-file-excel', texto: 'Carga las rutas **antes de empezar** el turno.' },
        { icono: 'fas fa-clock', texto: 'Marca **ingreso y salida** en el momento: el monitor mide los tiempos con eso.' },
        { icono: 'fas fa-gauge', texto: 'Anota siempre el **kilometraje** en preoperacional y tanqueos.' },
        { icono: 'fas fa-triangle-exclamation', texto: 'Reporta los **incidentes** el mismo día.' },
    ],
};
