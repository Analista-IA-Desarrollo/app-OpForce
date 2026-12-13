<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

/**
 * Textos de la ficha de cada indicador (arreglo KPI gs:3778-3863: «que», «para», «formula», «fuente», «companias»,
 * «calidad»), el título de «qué no cumplió» (KPI_FALLA_TIT_ gs:4220) y la acción sugerida (KPI_ACCION_ gs:5964).
 * Copiados del original; solo cambian las menciones a Google (hoja de presupuesto, facturas del correo, Panorama),
 * que en OpForce son el presupuesto cargado y las facturas registradas en el módulo.
 * Los datos de cálculo (meta, sentido, periodo) están en Catalogos/KpiCatalogo.
 */
final class KpiFichas
{
    public const TEXTOS = [
        'respuesta' => [
            'que' => 'De todos los casos que llegan, cuántos recibieron una primera respuesta dentro del tiempo máximo. Responder no significa resolver: basta con que alguien del equipo tome el caso y le dé una primera respuesta al usuario.',
            'para' => 'Saber si el usuario se queda esperando de más antes de que alguien lo atienda.',
            'formula' => 'Casos con primera respuesta dentro del tiempo ÷ casos con primera respuesta en el mes × 100',
            'fuente' => 'Casos: Creado, PrimeraRespuesta y LimiteRespuesta (el límite sale de la jornada laboral y del tiempo de respuesta configurado).',
            'companias' => 'Las tres, según la compañía del caso.',
            'calidad' => ['Cuenta los casos creados en el mes que ya tienen primera respuesta; los que siguen sin respuesta se avisan aparte.', 'El tiempo máximo de respuesta se cambia en Administración → Configuración.', 'Un caso sin límite registrado cuenta como respondido a tiempo.'],
        ],
        'solucion' => [
            'que' => 'Se fija un solo tiempo objetivo para todos los casos (2 horas laborales por defecto) y cada caso resuelto se compara contra él: si se resolvió en la mitad del tiempo cumplió 200 %, justo en el objetivo 100 %, y si tardó el doble 50 %. Un caso muy rápido puede pasar de 100 % y compensar casos lentos. El indicador es el promedio de esos porcentajes. El reloj se detiene cuando el técnico marca el caso como Resuelto, no cuando el usuario lo cierra.',
            'para' => 'Medir qué tan rápido se resuelve en la práctica, sin depender de la prioridad con la que se creó el caso, y poder ver el desempeño de cada técnico.',
            'formula' => 'Por cada caso: tiempo objetivo ÷ tiempo real × 100. Indicador: promedio de los casos resueltos en el mes',
            'fuente' => 'Casos: Inicio (o asignación, o creación), Resuelto y Responsable. El tiempo se cuenta solo dentro de la jornada laboral. El tiempo objetivo se cambia en Administración → Configuración.',
            'companias' => 'Las tres, según la compañía del caso; el detalle muestra cada técnico.',
            'calidad' => ['Un caso se cuenta en el mes en que quedó Resuelto.', 'Un caso resuelto en menos del tiempo mínimo (15 minutos por defecto) se cuenta con ese mínimo; fuera de la jornada laboral no corre el reloj.', 'Los casos abiertos que ya pasaron el tiempo objetivo se avisan aparte.'],
        ],
        'satisfaccion' => [
            'que' => 'Qué tan conforme quedó la persona que pidió el caso. Al cerrar el caso se le pide una calificación de 1 a 5 y el indicador es el promedio.',
            'para' => 'Los tiempos pueden estar perfectos y aun así el usuario quedar inconforme. Este indicador muestra esa parte que los otros no ven.',
            'formula' => 'Suma de las calificaciones ÷ cantidad de calificaciones recibidas',
            'fuente' => 'Casos: Calificacion (1 a 5) y la fecha de cierre.',
            'companias' => 'Las tres, según la compañía del caso.',
            'calidad' => ['Si responde menos de la mitad de quienes cierran un caso, el promedio dice poco: por eso se muestra también la participación.'],
        ],
        'reincidencia' => [
            'que' => 'Qué porcentaje de los casos son un problema que ya habíamos resuelto y volvió a aparecer. Regla: es el mismo problema y aparece de nuevo dentro de los 30 días siguientes a haberlo resuelto (el equipo lo liga con el campo «Caso relacionado» o lo marca como reincidente).',
            'para' => 'Si un problema se repite, es probable que solo apagamos el síntoma y no la causa. Este número nos obliga a buscar la causa.',
            'formula' => 'Casos reincidentes ÷ casos resueltos en el mes × 100',
            'fuente' => 'Casos: Reincidente, CasoRelacionado, Resuelto. Un caso ligado a otro resuelto hace menos de 30 días cuenta como reincidente.',
            'companias' => 'Las tres, según la compañía del caso.',
            'calidad' => ['Los días de la ventana se cambian en Administración → Configuración.'],
        ],
        'sistemas' => [
            'que' => 'Qué tan conformes están las personas con los sistemas que usan en las compañías. Cada trimestre se les envía una encuesta con todos los sistemas en una sola lista: califican de 1 a 5 o marcan «No aplica» si no lo usan. El indicador es el promedio ponderado de todas las calificaciones y se muestra junto con la cantidad de personas que respondieron.',
            'para' => 'Saber de parte de quien usa los sistemas, y no solo de quien los administra, cuáles están funcionando y cuáles hay que mejorar, y compararlo trimestre a trimestre.',
            'formula' => 'Suma de todas las calificaciones (1 a 5) ÷ cantidad de calificaciones. Cada calificación pesa igual, así que un sistema que más personas usan pesa más; «No aplica» no cuenta.',
            'fuente' => 'Encuesta de sistemas: una respuesta por persona y trimestre, con enlace personal enviado al correo. Las encuestas de prueba no cuentan.',
            'companias' => 'Las tres y el consolidado, según la compañía de la persona que respondió.',
            'calidad' => ['Si responde menos de la mitad de las personas invitadas, el promedio dice poco: por eso se muestra también la participación.', 'Sin encuesta enviada en el trimestre, el indicador queda sin dato.', 'Cuenta cualquier ronda normal del trimestre (el original solo encontraba la del primer mes).'],
        ],
        'proyectos_fecha' => [
            'que' => 'De los proyectos que terminamos en el periodo, cuántos se entregaron en o antes de la fecha compromiso.',
            'para' => 'Ver si somos capaces de cumplir los plazos que damos para desarrollos y automatizaciones.',
            'formula' => 'Proyectos completados en fecha ÷ proyectos completados en el trimestre × 100',
            'fuente' => 'Proyectos: Cierre y la fecha compromiso ORIGINAL (se guarda la primera que se puso; si se mueve, queda el motivo en el proyecto).',
            'companias' => 'Las tres, según la compañía del proyecto.',
            'calidad' => ['Mover la fecha compromiso exige escribir el motivo y no cambia la fecha original con la que se mide.', 'Los proyectos sin fecha compromiso no se pueden medir.'],
        ],
        'desviacion' => [
            'que' => 'Qué tanto se aparta lo que realmente trabajamos de lo que estimamos al empezar el proyecto. Como el costo sale de las horas por el valor de la hora de cada técnico, la desviación en horas es también la desviación en costo.',
            'para' => 'Saber si estimamos bien. Si siempre nos pasamos, estamos subestimando los proyectos. Un resultado muy negativo tampoco es bueno: quiere decir que estimamos de más.',
            'formula' => '(Horas reales − horas estimadas) ÷ horas estimadas × 100',
            'fuente' => 'Proyectos terminados en el trimestre: horas estimadas de sus tareas (HorasEst) y horas reales que la plataforma calcula sola con el estado de las tareas y el tiempo de soporte.',
            'companias' => 'Las tres, según la compañía del proyecto.',
            'calidad' => ['Cada tarea debe tener sus horas estimadas y el estado debe moverse a tiempo; los proyectos sin horas estimadas no se cuentan.'],
        ],
        'reapertura' => [
            'que' => 'Cuántos casos el usuario devolvió porque dijo que no quedaron resueltos. No es lo mismo que la reincidencia: la reapertura es el mismo caso que se devuelve; la reincidencia es un problema que reaparece más adelante como un caso nuevo.',
            'para' => 'Saber si cuando marcamos Resuelto de verdad queda resuelto.',
            'formula' => 'Casos que el solicitante reabrió ÷ casos resueltos en el mes × 100',
            'fuente' => 'Casos: Reaperturas (se suma sola cada vez que el solicitante pulsa «No quedó resuelto») y Resuelto.',
            'companias' => 'Las tres, según la compañía del caso.',
            'calidad' => ['Cuenta el caso en el mes en que quedó resuelto por última vez, aunque haya sido reabierto antes.'],
        ],
        'tareas' => [
            'que' => 'Cuántas tareas pasaron a Hecha en el mes y qué porcentaje de ellas se cerró antes de su fecha compromiso.',
            'para' => 'Como todavía no trabajamos con sprints formales, este indicador nos muestra el ritmo de entrega de cada línea.',
            'formula' => 'Tareas hechas antes de su fecha compromiso ÷ tareas hechas con fecha compromiso × 100 (y el número de tareas hechas en el mes)',
            'fuente' => 'Tareas: Estado, Cierre y Compromiso (tablero de tareas).',
            'companias' => 'Las tres y por línea.',
            'calidad' => ['Solo las tareas con fecha compromiso entran al porcentaje; el total de tareas hechas se muestra siempre.'],
        ],
        'retorno' => [
            'que' => 'Cuánto cuesta un proyecto y en cuántos meses se recupera ese costo con lo que ahorra o evita.',
            'para' => 'Decidir si un proyecto se implementa o no. Hasta 12 meses se implementa, entre 12 y 24 se evalúa y más de 24 no, salvo que sea obligatorio.',
            'formula' => '(Costo de las horas del equipo + costo directo único) ÷ (beneficio mensual − costo recurrente mensual) = meses para recuperar la inversión',
            'fuente' => 'Proyectos: costo (horas × valor de la hora de cada técnico; reales si ya terminó, estimadas si no) más CostoDirecto, menos CostoMensual del beneficio; BeneficioMensual, MinutosTarea × VecesMes (tiempo manual que se evita) y Obligatorio.',
            'companias' => 'La compañía dueña del proyecto.',
            'calidad' => ['Los proyectos obligatorios (norma o ley) no se juzgan por su retorno.', 'A los 3 meses de entregado conviene comparar el beneficio esperado con el real.'],
        ],
        'horas_ahorradas' => [
            'que' => 'El tiempo de trabajo manual que se evita gracias a las automatizaciones ya entregadas.',
            'para' => 'Demostrar con números el valor de cada automatización.',
            'formula' => 'Minutos que tomaba la tarea a mano × veces que se ejecuta al mes ÷ 60. Para ponerle valor en pesos se multiplica por el costo de la hora',
            'fuente' => 'Proyectos completados: MinutosTarea y VecesMes. El valor en pesos usa el costo promedio de la hora del equipo.',
            'companias' => 'La compañía donde se ahorra el tiempo.',
            'calidad' => ['Se cuenta desde el mes en que el proyecto quedó completado.', 'Solo suman los proyectos que tienen llenos los minutos de la tarea manual y las veces al mes.', 'La meta es que sea mayor que 0: si no hay ninguna automatización con horas registradas, queda en rojo.'],
        ],
        'mantenimiento' => [
            'que' => 'De los mantenimientos que programamos (limpieza de equipos, revisión de servidores, actualizaciones), cuántos se hicieron realmente dentro del mes programado.',
            'para' => 'Prevenir las fallas en lugar de atenderlas cuando ya ocurrieron.',
            'formula' => 'Mantenimientos hechos dentro del mes programado ÷ mantenimientos programados para el mes × 100',
            'fuente' => 'Mantenimientos (Inventario → Mantenimientos): fecha programada y fecha en que se hizo.',
            'companias' => 'Las tres, según de quién sea el equipo.',
            'calidad' => ['Cada equipo activo debe tener su mantenimiento programado; los que no lo tienen se avisan aparte.'],
        ],
        'vida_util' => [
            'que' => 'Qué porcentaje de los equipos de usuario activos ya pasó su edad útil (por defecto 5 años; se cambia en Configuración).',
            'para' => 'Planear la renovación y reservar el dinero en el presupuesto con tiempo.',
            'formula' => 'Equipos de usuario activos con más años que la vida útil ÷ equipos de usuario activos con fecha de compra × 100',
            'fuente' => 'Inventario: Tipo (portátiles y de mesa), Estado Activo y FechaFactura (o FechaIngreso si no hay factura).',
            'companias' => 'Las tres, según de quién sea el equipo.',
            'calidad' => ['Es una foto del inventario de hoy; los periodos pasados se leen del histórico de fotos.', 'Los equipos sin fecha de compra ni de ingreso no se pueden medir y se avisan aparte.'],
        ],
        'presupuesto' => [
            'que' => 'Cuánto se ha gastado del presupuesto anual del área frente a cuánto del año ha pasado (el gasto real sale de las facturas de proveedores registradas). La ficha trae el balance por compañía y mes a mes.',
            'para' => 'Controlar que no nos pasemos y detectar a tiempo los rubros que van más rápido de lo previsto.',
            'formula' => 'Gasto acumulado hasta el mes ÷ presupuesto anual × 100, comparado con el porcentaje del año transcurrido. Saldo = presupuesto anual − gasto acumulado',
            'fuente' => 'Presupuesto del año cargado en OpForce (lo presupuestado) y facturas de proveedores procesadas (gasto real).',
            'companias' => 'Las tres y el consolidado. Solo lo ven el administrador y gerencia.',
            'calidad' => ['Si aún no hay facturas, el indicador muestra el avance del presupuesto y no el gasto real.', 'La nómina se toma como ejecutada según lo presupuestado.'],
        ],
    ];

    public const FALLA_TITULO = [
        'respuesta' => 'Casos que no se respondieron a tiempo', 'solucion' => 'Casos que tardaron más del tiempo objetivo', 'satisfaccion' => 'Casos con calificación baja (menos de 4)',
        'reincidencia' => 'Casos que volvieron a aparecer', 'sistemas' => 'Sistemas con promedio por debajo de la meta', 'proyectos_fecha' => 'Proyectos que no se entregaron en fecha',
        'desviacion' => 'Proyectos con desviación fuera de la meta', 'reapertura' => 'Casos que el usuario reabrió', 'tareas' => 'Tareas que no se entregaron a tiempo',
        'retorno' => 'Proyectos que no cumplen o no se pueden medir', 'mantenimiento' => 'Mantenimientos sin hacer a tiempo', 'vida_util' => 'Equipos con la vida útil vencida',
        'presupuesto' => 'Compañías que gastan más rápido que el año',
    ];

    public const ACCION = [
        'respuesta' => 'Revisar la asignación: cada caso nuevo debe tener responsable en el mismo turno. Evaluar activar la asignación automática por línea.',
        'solucion' => 'Revisar con cada técnico los casos que tardaron más del tiempo objetivo y qué los frenó (falta de acceso, dependencia de terceros, descripción incompleta); atender primero los abiertos que ya pasaron ese tiempo.',
        'satisfaccion' => 'Leer las calificaciones bajas y contactar a esos usuarios; recordar calificar al cerrar para subir la participación.',
        'reincidencia' => 'Revisar los problemas recurrentes (Resumen ejecutivo → Qué se repite) y atacar la causa del equipo o aplicativo que más se repite.',
        'sistemas' => 'Leer los comentarios de la encuesta, empezar por el sistema con peor promedio y contarle a los usuarios qué se va a mejorar.',
        'proyectos_fecha' => 'Renegociar fechas o alcance de los proyectos atrasados y registrar la causa de cada reprogramación.',
        'desviacion' => 'Comparar horas y costo estimados con los reales de cada proyecto y ajustar las estimaciones de los siguientes.',
        'reapertura' => 'Confirmar con el solicitante antes de pasar un caso a «Resuelto» y dejar documentada la solución.',
        'tareas' => 'Revisar las tareas vencidas con sus responsables; reasignar o replanificar las que no tienen avance.',
        'retorno' => 'Completar el beneficio mensual y el costo de cada proyecto para poder medir el retorno.',
        'mantenimiento' => 'Reprogramar los mantenimientos vencidos y asignar responsable a cada equipo pendiente.',
        'vida_util' => 'Incluir los equipos con vida útil vencida en el plan de renovación del presupuesto del próximo año.',
        'horas_ahorradas' => 'Registrar en cada automatización entregada los minutos de la tarea manual y las veces al mes para poder medir las horas ahorradas.',
        'presupuesto' => 'Revisar los rubros que van por encima del avance del año y decidir si se ajusta el gasto o se pide ampliación.',
    ];

    public static function de(string $id): array
    {
        return self::TEXTOS[$id] ?? ['que' => '', 'para' => '', 'formula' => '', 'fuente' => '', 'companias' => '', 'calidad' => []];
    }
}
