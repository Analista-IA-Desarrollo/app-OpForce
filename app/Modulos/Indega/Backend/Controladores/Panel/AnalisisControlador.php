<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Servicios\Analisis\AnalisisServicio;
use App\Modulos\Indega\Backend\Servicios\Analisis\IndicadoresOperacion;
use App\Modulos\Indega\Backend\Servicios\Analisis\Reportes;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Datos de Analítica, Indicadores, Desempeño, Historial y Reportes (JSON, solo lectura, PostgreSQL).
 * Todas las rutas van en clientes/indega/n/analisis* (permiso indega-operar|clientes-indega) y
 * trabajan sobre la bodega del contexto. Fechas en milisegundos (epoch); textos en es-CO y cortes
 * de día/hora en America/Bogota. Los nombres de campo son los de analitica-core.ts.
 *
 * Parámetros de periodo (comunes): periodo = turno|hoy|ayer|7d|30d|90d|rango (defecto 7d),
 * desde / hasta = «YYYY-MM-DD» (solo con periodo=rango; sin ellos, los últimos 7 días).
 *
 * ── GET analisis  (indega.n.analisis) ───────────────────────────────────────────────────────────
 * { generado, bodega{id,nombre,logoUrl,jornadaActiva,jornadaStartedAt},
 *   periodo{id,etiqueta,desde,hasta,soloTurno,porHora},
 *   actual: Analisis, anterior: Analisis (mismo formato, periodo anterior),
 *   deltas{<kpi>: {valor,anterior,dif,pct,bueno}}   (bueno: true/false según MAYOR_MEJOR, null si no aplica),
 *   hallazgos[{tono: riesgo|atencion|bien|info, titulo, detalle, accion?}]  (ya ordenados) }
 *
 * Analisis = {
 *   periodo, porHora, metas{metaMin,metaUndHora,costoHoraDefault,reglaActiva},
 *   kpis{creados,terminados,pendientes,cumplimiento,unidades,productos,incidencias,incidenciasAbiertas,tasaIncidencia,
 *        minProm,minMediana,undHora,enMeta,rendimiento,esperadoProm,horasEfectivas,costo,costoPorUnidad,armadoresActivos,
 *        familiasActivas,esperaProm,transicionProm,recogidaProm,resolucionProm,recogidos,revisados,camiones,camionesListos,
 *        indice,fTiempo,fCalidad,fRitmo,puntos},
 *   serie[{key,label,desde,terminados,unidades,incidencias,minProm,undHora}]   (por hora si porHora, si no por día),
 *   calor[7][24]   (0 = lunes; marbetes terminados por día y hora),
 *   porArmador[{armador{id,name,color,cedula},marbetes,tomados,unidades,productos,minutos,undHora,minProm,enMeta,rendimiento,
 *               incidencias,tasaIncidencia,transicionProm,familias[],puntos,score,
 *               ejes{productividad,calidad,tiempo,volumen,constancia},serie[8],ultimoFin}]   (orden: score),
 *   porFamilia[{code,name,sector,creados,terminados,pendientes,unidades,minProm,undHora,metaUndHora,rendimiento,
 *               incidencias,esperaProm,armadores[],topSkus[{codigo,descripcion,unidades}],presion}]   (orden: presión),
 *   skus[{codigo,descripcion,unidades,marbetes,incidencias}],
 *   incidencias[{membreteId,membreteCode,zonaCode,armadorId,armadorName,codigo,descripcion,nota,reportadoAt,resueltoAt,
 *                resueltoPor,resolucion,minutosResolucion}],
 *   camiones[{camion,rutas[],total,terminados,pct(0–1),listo,recogidos,primerInicio,ultimoFin,familias[]}],
 *   muestras{espera[],transicion[],minutos[],recogida[],resolucion[]}   (minutos, para histogramas),
 *   estados{enCola,enCurso,terminados},
 *   hallazgos[]   (en «anterior», sin las reglas de comparación) }
 *
 * ── GET analisis/eventos  (indega.n.analisis.eventos) ── limite (1–3000, defecto 60), excluir=tipo1,tipo2
 * { eventos[{id,type,categoria,message,zoneCode,armadorId,armadorName,quantity,actorName,createdAt}], categorias[] }
 *   (Analítica: limite=60&excluir=membrete_product_completed · Historial → Actividad: limite=300)
 *
 * ── GET analisis/jornadas  (indega.n.analisis.jornadas) ── limite (defecto 60)
 * { total, jornadas[{clave,enCurso,etiqueta,horario,inicio,fin,marbetes,unidades,undHora,minProm,horasEfectivas,
 *                    incidencias,serie[12],equipo[{nombre,marbetes,unidades}],duracionMin,familias}] }
 *
 * ── GET analisis/jornada?clave=…  (indega.n.analisis.jornada) ── 404 si no existe
 * { jornada (misma fila de arriba), analisis: Analisis (todos los marbetes de la jornada) }
 *
 * ── GET analisis/reporte  (indega.n.analisis.reporte) ── tipo=ejecutivo|armador|familia|incidencias,
 *    objetivo = id del armador | código de familia | «__todos__» (defecto para armador/familia) + periodo
 * { tipo, objetivo, empresa, logo, periodo, comparadoCon, generado, archivo,
 *   titulo, subtitulo, titular, estrella{label,valor,pct,estado,detalle}, veredicto{tono,titulo,texto},
 *   claves[{tono,titulo,detalle}], hallazgos[], portada[{label,valor,suf?,dec?,delta{pct,dif,bueno}}],
 *   kpis[{label,valor,suf?,dec?,delta,hint,spark?,meta?{pct,label}}]  (las 6 de kpisBase),
 *   narrativa[] (con **negritas**), comparativo[{label,kpi,actual,anterior,cambio,bueno}] (13 filas),
 *   plan[{prioridad,accion,porque,indicador,plazo,responsable}],
 *   tablas[{id,titulo,columnas[],filas[[]]}]  (columnas exactas para CSV, spec 6.3),
 *   factores[{label,valor,peso,detalle}] (solo ejecutivo), extras (según el tipo, abajo),
 *   analisis{actual,anterior,deltas,hallazgos}  (del objetivo: en individuales, solo sus marbetes),
 *   objetivos{armadores[{id,etiqueta}], familias[{id,etiqueta}]},  resumenTexto }
 *   extras por tipo:
 *     ejecutivo            {factorDebil, mejorTramo{label,unidades}|null, armadoresSobre80}
 *     armador (uno)        {armadorId,nombre,posicion,totalEquipo,score,promedioScore,ejes,valores,promedioEquipo,
 *                           fortalezas,oportunidades,puntos,reconocimientos(siempre 0),transicionProm,transicionEquipo,undHoraEquipo}
 *     armador (__todos__)  {promedioScore, distribucion{alto,medio,bajo}, ejes, promedioEquipo, ejeFuerte, ejeDebil}
 *     familia (una)        {code,nombre,sector,posicion,totalFamilias,presion,undHoraBodega}
 *     familia (__todas__)  {distribucion{altas,medias,sanas}, pendientes, promedioPresion}
 *     incidencias          {causas[{causa,n}], porFamilia[{code,name,n}], camionesPendientes[camion + faltan] (máx. 10)}
 *   Un objetivo que no existe devuelve 200 con el reporte vacío (sin marbetes). Tipo inválido → 422.
 *   archivo: nombre sugerido «reporte-<tipo>[-slug|-todos|-todas]-YYYY-MM-DD.html».
 *
 * ── GET analisis/operacion  (indega.n.analisis.operacion) ── mismo periodo
 * { periodo, citas{…cumplimiento,retrasoProm,sinCita,usoPuerta}, patio{tiempoProm,tiempoMax,tiempoPuertaProm},
 *   cargue{camiones,tiempoProm,pallets,palletsHora,salidasSinManifiesto,parciales}, auditoria{auditados,conError,pctError,porTipo},
 *   devoluciones{lineas,unidades,porMotivo,pctErrorBodega}, envases{salieron,volvieron,tasaRetorno,saldo},
 *   bloqueos{total,activos,horas,porCategoria}, equipos{horasUso,fallas}, planeacion[{jornada,inicio,planeados,reales}] }
 *
 * Sin equivalente en PostgreSQL: badges/«Reconocer» (extras.reconocimientos = 0), incidentResolvedBy
 * (uid: se usa el nombre, resueltoPor), pickings, prioridades de camión y presencia (no los usa el motor).
 */
class AnalisisControlador extends Controller
{
    public function __construct(protected AnalisisServicio $analisis) {}

    private function periodo(Request $r): array
    {
        return $this->analisis->periodo((string) $r->query('periodo', '7d'), $r->query('desde'), $r->query('hasta'), Contexto::bodega());
    }

    public function analisis(Request $r)
    {
        $b = Contexto::bodega();
        $p = $this->periodo($r);

        return response()->json(['generado' => RelojServicio::ahoraMs(), 'bodega' => $this->analisis->bodega($b), 'periodo' => $p]
            + $this->analisis->analizarConComparacion($b, $p));
    }

    public function eventos(Request $r)
    {
        $excluir = array_values(array_filter(array_map('trim', explode(',', (string) $r->query('excluir', '')))));

        return response()->json([
            'eventos' => $this->analisis->eventos(Contexto::bodega(), (int) $r->query('limite', 60), $excluir),
            'categorias' => array_values(array_unique(AnalisisServicio::CATEGORIAS)),
        ]);
    }

    public function jornadas(Request $r)
    {
        return response()->json($this->analisis->jornadas(Contexto::bodega(), (int) $r->query('limite', 60)));
    }

    public function jornada(Request $r)
    {
        $d = $this->analisis->detalleJornada(Contexto::bodega(), (string) $r->query('clave', ''));
        abort_unless($d, 404, 'Jornada no encontrada.');

        return response()->json($d);
    }

    /** Indicadores del día completo (muelles, patio, cargue, auditoría, retornos, bloqueos, equipos, planeación). */
    public function operacion(Request $r, IndicadoresOperacion $ind)
    {
        $p = $this->periodo($r);

        return response()->json(['periodo' => $p] + $ind->calcular(Contexto::bodega(), (int) $p['desde'], (int) $p['hasta']));
    }

    public function reporte(Request $r)
    {
        $tipo = (string) $r->query('tipo', 'ejecutivo');
        abort_unless(in_array($tipo, Reportes::TIPOS, true), 422, 'Tipo de reporte no válido.');
        $objetivo = $r->query('objetivo');

        return response()->json($this->analisis->reporte(Contexto::bodega(), $tipo, $objetivo === null ? null : (string) $objetivo, $this->periodo($r)));
    }
}
