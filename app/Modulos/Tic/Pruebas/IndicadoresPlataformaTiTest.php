<?php

namespace App\Modulos\Tic\Pruebas;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Ejecutivo\EjecutivoServicio;
use App\Modulos\Tic\Backend\Servicios\Ejecutivo\GraficasSvg;
use App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio;
use App\Modulos\Tic\Backend\Servicios\Indicadores\ResumenServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use PHPUnit\Framework\TestCase;

/**
 * Frente D (indicadores, resumen y resumen ejecutivo) sobre el motor de la fase 1, con datos armados a mano.
 * Sin base de datos: KpiServicio y ResumenServicio reciben los datos con la forma de DatosPlataformaServicio.
 */
class IndicadoresPlataformaTiTest extends TestCase
{
    protected function datos(array $fotos = []): array
    {
        $ahora = Fecha::leer('2026-11-27T10:00:00');

        return [
            'casos' => [
                // a tiempo en respuesta y en solución
                ['ID' => 'C-1', '_id' => 1, 'Empresa' => 'Affine', 'Linea' => 'Soporte aplicativo FFINE', 'Asunto' => 'Clave de correo', 'Prioridad' => 'Media', 'Estado' => 'Cerrado',
                    'Creado' => '2026-10-05T08:00:00', 'PrimeraRespuesta' => '2026-10-05T09:00:00', 'LimiteRespuesta' => '2026-10-05T10:00:00',
                    'Resuelto' => '2026-10-05T09:30:00', 'LimiteResolucion' => '2026-10-05T10:00:00', 'Responsable' => 'ana@e.test', 'Calificacion' => 5, 'Cerrado' => '2026-10-05T11:00:00'],
                // respuesta tarde; resuelto sin límite registrado
                ['ID' => 'C-2', '_id' => 2, 'Empresa' => 'Siamo Servicios', 'Linea' => 'Soporte aplicativo FFINE', 'Asunto' => 'Error en FFINE', 'Prioridad' => 'Alta', 'Estado' => 'Resuelto',
                    'Creado' => '2026-10-06T08:00:00', 'PrimeraRespuesta' => '2026-10-06T12:00:00', 'LimiteRespuesta' => '2026-10-06T10:00:00',
                    'Resuelto' => '2026-10-07T08:00:00', 'LimiteResolucion' => '', 'Responsable' => 'ana@e.test'],
            ],
            'proyectos' => [], 'tareas' => [], 'mant' => [], 'inv' => [], 'rondas' => [], 'respuestas' => [], 'reabiertos' => [], 'presupuesto' => null,
            'usuarios' => ['ana@e.test' => ['Nombre' => 'Ana Rojas', 'Rol' => 'Equipo', 'CostoHora' => 0]],
            'fotos' => $fotos, 'ahora' => $ahora, 'hoy' => '2026-11-27',
        ];
    }

    protected function kpi(array $cfg = [], array $fotos = []): KpiServicio
    {
        return new KpiServicio($this->datos($fotos), $cfg + ConfiguracionPorDefecto::VALORES);
    }

    public function test_tarjeta_y_registros_que_no_cumplieron(): void
    {
        $k = $this->kpi();
        $i = $k->item(KpiCatalogo::def('respuesta'), '2026-10', 'consolidado');
        $this->assertSame(50.0, $i['valor'], '1 de 2 casos con primera respuesta a tiempo');
        $this->assertSame('50,0 %', $i['valorTxt']);
        $this->assertSame('bad', $i['estado'], 'meta 90 con tolerancia 5');
        $this->assertCount(6, $i['serie']);
        $this->assertSame(1, $i['fallasTotal']);
        $this->assertSame('C-2', $i['fallas'][0]['ID']);
        $this->assertSame('Primera respuesta 06/10 12:00; el límite era 06/10 10:00', $i['fallas'][0]['motivo']);
        $this->assertSame('Siamo Servicios', $i['fallas'][0]['Empresa']);
    }

    public function test_no_aplica_sale_en_tarjeta_y_csv(): void
    {
        $k = $this->kpi(['kpi_noaplica' => 'respuesta:Affine']);
        $todos = $k->todos('2026-10');
        $this->assertSame('na', $todos['porEmpresa']['Affine']['items'][0]['estado']);
        $this->assertSame('bad', $todos['porEmpresa']['consolidado']['items'][0]['estado'], 'nunca en el consolidado');
        $csv = $k->csv('2026-10');
        $this->assertStringStartsWith("\u{FEFF}N°;Indicador;", $csv['csv']);
        $this->assertSame('Indicadores_TI_2026-10.csv', $csv['nombre']);
        $filaAffine = array_values(array_filter(explode("\r\n", $csv['csv']), fn ($l) => str_starts_with($l, '1;') && str_contains($l, ';Affine;')))[0];
        $this->assertStringContainsString(';—;', $filaAffine);
        $this->assertStringContainsString(';No aplica;', $filaAffine, 'el original no exportaba «no aplica»');
        $this->assertSame(14 * 4, $csv['filas']);
    }

    public function test_foto_guardada_manda_en_periodo_cerrado(): void
    {
        $k = $this->kpi([], ['respuesta|consolidado|2026-10' => ['Resultado' => 75, 'Numerador' => 3, 'Denominador' => 4]]);
        $r = $k->calcular('respuesta', '2026-10');
        $this->assertSame(75.0, $r['valor']);
        $this->assertSame(50.0, $r['extra']['recalculo']);
        $this->assertSame('bad', $r['estado']);
        $this->assertStringContainsString('daría 50,0 %', implode(' ', $r['notas']));
        // las fotos de un mes se arman con lo que dan los datos de hoy, sin «no aplica»
        $fotos = $this->kpi(['kpi_noaplica' => 'respuesta:Affine'])->valoresParaFoto('2026-10');
        $resp = array_values(array_filter($fotos, fn ($f) => $f['indicador'] === 'respuesta'));
        $this->assertSame(['consolidado', 'Siamo Servicios'], array_column($resp, 'alcance'));
        $this->assertSame(50.0, $resp[0]['resultado']);
    }

    public function test_hallazgos_y_analisis_automatico(): void
    {
        $k = $this->kpi();
        $porEmp = array_map(fn ($x) => $x['items'], $k->todos('2026-10')['porEmpresa']);
        $h = KpiServicio::hallazgos($porEmp);
        $resp = array_values(array_filter($h['items'], fn ($x) => $x['id'] === 'respuesta'))[0];
        $this->assertStringStartsWith('1. Cumplimiento del tiempo de respuesta: 50,0 % frente a la meta de ≥ 90.', $resp['texto']);
        $this->assertStringContainsString('Faltan 40,0 puntos.', $resp['texto']);
        $this->assertStringContainsString('El resultado más bajo es el de Siamo (0,0 %).', $resp['texto']);
        $det = $k->detalle('respuesta', '2026-10', 'consolidado');
        $this->assertStringContainsString('Revisar primero: C-2.', $det['auto']['causas']);
        $this->assertStringContainsString('Plan de acción: ', $det['auto']['borrador']);
        $this->assertSame(['consolidado', 'Proservis Temporales', 'Siamo Servicios', 'Affine'], array_keys($det['scopes']));
        $this->assertCount(12, $det['serie']);
    }

    public function test_resumen_unificado_en_horas_laborales(): void
    {
        $cfg = ConfiguracionPorDefecto::VALORES;
        $cal = new CalendarioLaboralServicio($cfg, []);
        $unificado = (new ResumenServicio($cal, $this->datos()))->calcular(2026)['scopes']['consolidado']['soporte'];
        $this->assertSame(100.0, $unificado['pctSLA'], 'sin límite cuenta a tiempo, como en los indicadores');
        // C-1: 1,5 h; C-2: martes 08:00 → miércoles 08:00 = 4,5 + 4 + 0,5 = 9 h laborales
        $this->assertSame(5.3, $unificado['tResolucion']);
        $this->assertSame(50.0, $unificado['pctRespSLA']);
        $original = (new ResumenServicio($cal, $this->datos(), [], false))->calcular(2026)['scopes']['consolidado']['soporte'];
        $this->assertSame(50.0, $original['pctSLA'], 'regla del original: sin límite cuenta fuera');
        $this->assertSame(12.8, $original['tResolucion'], 'horas de reloj: (1,5 + 24) / 2');
        $resp = (new ResumenServicio($cal, $this->datos()))->calcular(2026, 'ana@e.test')['scopes']['Affine']['responsables'];
        $this->assertSame('Ana Rojas', $resp[0]['nombre']);
    }

    public function test_salud_del_ejecutivo_y_niveles(): void
    {
        $e = new EjecutivoServicio($this->kpi());
        $s = $e->saludAlcance('2026-10', 'consolidado');
        $soporte = $s['componentes'][0];
        $this->assertSame('soporte', $soporte['id']);
        // respuesta bad (25); solución bad (25: promedio de 133 % y 22 % = 78 %); satisfacción, reincidencia y reapertura ok (100)
        $this->assertSame(5, $soporte['medidos']);
        $this->assertSame(70, $soporte['indice'], 'round((25 + 25 + 100 × 3) / 5)');
        $this->assertSame(['txt' => 'Saludable', 'est' => 'ok'], EjecutivoServicio::nivel(80));
        $this->assertSame('Requiere atención', EjecutivoServicio::nivel(60)['txt']);
        $this->assertSame('Crítico', EjecutivoServicio::nivel(59)['txt']);
        $this->assertSame('Sin datos suficientes', EjecutivoServicio::nivel(null)['txt']);
    }

    public function test_recurrentes_agrupa_casos_parecidos(): void
    {
        $base = ['Linea' => 'Soporte a usuario final e infraestructura', 'Estado' => 'Resuelto', 'Empresa' => 'Affine', 'Horas' => 1, 'Costo' => 0];
        $casos = [
            $base + ['ID' => 'C-1', 'Asunto' => 'Impresora bodega atascada', 'Creado' => '2026-11-01T08:00:00', 'Solicitante' => 'Uno', 'EmailSolicitante' => 'uno@e.test'],
            $base + ['ID' => 'C-2', 'Asunto' => 'Impresora de bodega atascada otra vez', 'Creado' => '2026-11-10T08:00:00', 'Solicitante' => 'Dos', 'EmailSolicitante' => 'dos@e.test'],
            $base + ['ID' => 'C-3', 'Asunto' => 'La impresora bodega no imprime, atascada', 'Creado' => '2026-11-20T08:00:00', 'Solicitante' => 'Tres', 'EmailSolicitante' => 'tres@e.test'],
            $base + ['ID' => 'C-4', 'Asunto' => 'Instalar Office', 'Creado' => '2026-11-21T08:00:00', 'Solicitante' => 'Uno', 'EmailSolicitante' => 'uno@e.test'],
        ];
        $r = EjecutivoServicio::recurrentes(['casos' => $casos, 'inv' => [], 'hoy' => '2026-11-27'], ConfiguracionPorDefecto::VALORES);
        $this->assertCount(1, $r['temas']);
        $this->assertSame(3, $r['temas'][0]['casos']);
        $this->assertSame('Sistema o proceso', $r['temas'][0]['tipo'], 'tres personas distintas');
        $this->assertSame(75, $r['pctRepetidos']);
    }

    public function test_graficas_svg(): void
    {
        $this->assertStringContainsString('<path d="M 75 8 A 67 67 0 1 1', GraficasSvg::anillo(150, 65, '#c77d00', 16));
        $this->assertStringNotContainsString('<path', GraficasSvg::anillo(150, null, '#c77d00'));
        $this->assertStringStartsWith('<img src="data:image/svg+xml;base64,', GraficasSvg::html(GraficasSvg::barra(90, 8, 50, '#17894c'), true));
    }
}
