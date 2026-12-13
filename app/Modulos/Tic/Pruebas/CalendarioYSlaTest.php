<?php

namespace App\Modulos\Tic\Pruebas;

use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CostoCasoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\LimitesSlaServicio;
use PHPUnit\Framework\TestCase;

/**
 * Calendario laboral, SLA y costo de los casos (§3.0.1-§3.0.3). Valores calculados a mano con las reglas de
 * horasLab_, sumaLab_, limites_, trigHorario y aplicaCosto_ de codigo.gs (jornada 7:30-12:30 y 13:30-17:30).
 */
class CalendarioYSlaTest extends TestCase
{
    protected function d(string $s): \DateTimeImmutable
    {
        return Fecha::leer($s);
    }

    public function test_horas_laborales_cuentan_solo_la_jornada(): void
    {
        $c = new CalendarioLaboralServicio;
        $this->assertSame(2.67, $c->horasLaborales($this->d('2026-10-05 08:30'), $this->d('2026-10-05 11:10'))); // lunes
        $this->assertSame(1.0, $c->horasLaborales($this->d('2026-10-05 12:00'), $this->d('2026-10-05 14:00')), 'el almuerzo no cuenta');
        $this->assertSame(3.0, $c->horasLaborales($this->d('2026-11-20 16:00'), $this->d('2026-11-23 09:00')), 'viernes a lunes salta el fin de semana');
        $this->assertSame(0.0, $c->horasLaborales($this->d('2026-10-05 11:00'), $this->d('2026-10-05 10:00')));
        $this->assertSame(0.0, $c->horasLaborales(null, $this->d('2026-10-05 10:00')));
        $this->assertSame(0.0, $c->horasLaborales($this->d('2026-11-21 08:00'), $this->d('2026-11-22 18:00')), 'sábado y domingo');
        $this->assertSame(0.25, $c->horasLaborales($this->d('2026-10-05 08:00:00'), $this->d('2026-10-05 08:15:59')), 'los segundos no cuentan');
    }

    public function test_sumar_horas_laborales(): void
    {
        $c = new CalendarioLaboralServicio;
        $this->assertSame('2026-10-05T10:10:00', Fecha::iso($c->sumarHorasLaborales($this->d('2026-10-05 08:10'), 2)));
        $this->assertSame('2026-10-05T14:00:00', Fecha::iso($c->sumarHorasLaborales($this->d('2026-10-05 12:00'), 1)), 'salta el almuerzo');
        $this->assertSame('2026-11-23T08:30:00', Fecha::iso($c->sumarHorasLaborales($this->d('2026-11-20 16:30'), 2)), 'viernes tarde → lunes');
        $this->assertSame('2026-10-06T08:30:00', Fecha::iso($c->sumarHorasLaborales($this->d('2026-10-05 19:00'), 1)), 'de noche arranca al otro día');
        // los festivos solo cuentan si sla_festivos = SI (D3)
        $sinF = new CalendarioLaboralServicio([], ['2026-11-16']);
        $conF = new CalendarioLaboralServicio(['sla_festivos' => 'SI'], ['2026-11-16']);
        $this->assertSame('2026-11-16T08:30:00', Fecha::iso($sinF->sumarHorasLaborales($this->d('2026-11-13 16:30'), 2)));
        $this->assertSame('2026-11-17T08:30:00', Fecha::iso($conF->sumarHorasLaborales($this->d('2026-11-13 16:30'), 2)));
    }

    public function test_dias_habiles_mantenimiento_y_meses(): void
    {
        $c = new CalendarioLaboralServicio([], ['2026-12-08']);
        $this->assertSame('2026-11-30', $c->sumaHabiles('2026-11-27', 1));
        $this->assertSame('2026-12-02', $c->sumaHabiles('2026-11-28', 2), 'si arranca en fin de semana pasa al lunes');
        $this->assertSame('2026-12-09', $c->diaHabilMantenimiento('2026-12-08'), 'mantenimiento salta festivos');
        $this->assertSame('2026-12-07', $c->diaHabilMantenimiento('2026-12-05'));
        $this->assertSame('2026-02-28', CalendarioLaboralServicio::sumaMeses('2026-01-31', 1));
        $this->assertSame('2027-11-10', CalendarioLaboralServicio::sumaMeses('2026-11-10', 12));
        $this->assertTrue($c->enHorarioLaboral($this->d('2026-11-23 12:45')), 'el almuerzo cuenta como horario');
        $this->assertFalse($c->enHorarioLaboral($this->d('2026-11-23 17:30')));
        $this->assertFalse($c->enHorarioLaboral($this->d('2026-11-21 10:00')));
    }

    public function test_limites_un_solo_tiempo_para_todas_las_prioridades(): void
    {
        $sla = new LimitesSlaServicio(new CalendarioLaboralServicio);
        foreach (['Crítica', 'Baja'] as $p) {
            $l = $sla->limites($p, $this->d('2026-10-05 08:10'));
            $this->assertSame('2026-10-05T10:10:00', Fecha::iso($l['respuesta']));
            $this->assertSame('2026-10-05T10:10:00', Fecha::iso($l['resolucion']));
        }
        $porPrio = new LimitesSlaServicio(new CalendarioLaboralServicio, ['sla_por_prioridad' => 'SI']);
        $this->assertSame(['respuesta' => 1.0, 'resolucion' => 4.0], $porPrio->horas('Crítica'));
        $base = LimitesSlaServicio::baseAlCrear($this->d('2026-10-05 08:00'), $this->d('2026-10-05 09:00'));
        $this->assertSame('2026-10-05T08:00:00', Fecha::iso($base));
    }

    public function test_dos_definiciones_de_a_tiempo(): void
    {
        $this->assertTrue(LimitesSlaServicio::dentroSinLimiteCuenta('2026-10-05T10:00:00', ''), 'KPI: sin límite cuenta dentro');
        $this->assertFalse(LimitesSlaServicio::dentroSinLimiteFuera('2026-10-05T10:00:00', ''), 'Resumen: sin límite cuenta fuera');
        $this->assertTrue(LimitesSlaServicio::dentroSinLimiteCuenta('2026-10-05T10:00:00', '2026-10-05T10:00:00'));
        $this->assertFalse(LimitesSlaServicio::dentroSinLimiteCuenta('2026-10-05T10:01:00', '2026-10-05T10:00:00'));
    }

    public function test_alertas_de_sla(): void
    {
        $sla = new LimitesSlaServicio(new CalendarioLaboralServicio);
        $caso = ['Estado' => 'Nuevo', 'Creado' => '2026-10-05T08:00:00', 'LimiteRespuesta' => '2026-10-05T10:00:00', 'LimiteResolucion' => '2026-10-05T10:00:00'];
        // 09:40 = 1,67 de 2 h (83 %) ≥ 75 %: las dos preventivas, faltan 0,3 h
        $a = $sla->alertasPendientes($caso, $this->d('2026-10-05 09:40'));
        $this->assertSame(['respuesta-por-vencer', 'solucion-por-vencer'], array_column($a, 'tipo'));
        $this->assertSame(0.3, $a[0]['faltanHoras']);
        $this->assertSame([], $sla->alertasPendientes($caso, $this->d('2026-10-05 09:00')), '50 %: todavía no');
        $this->assertSame(['respuesta-vencida', 'solucion-vencida'], array_column($sla->alertasPendientes($caso, $this->d('2026-10-05 10:30')), 'tipo'));
        $conResp = $caso + ['PrimeraRespuesta' => '2026-10-05T08:05:00', 'AlertaSLA' => '2026-10-05T10:30:00'];
        $this->assertSame([], $sla->alertasPendientes($conResp, $this->d('2026-10-05 11:00')), 'cada alerta se envía una vez');
        $this->assertSame([], $sla->alertasPendientes(['Estado' => 'Resuelto'] + $caso, $this->d('2026-10-05 11:00')));
    }

    public function test_semaforo_de_la_lista(): void
    {
        $ahora = $this->d('2026-10-05 12:00');
        $this->assertSame('Vencido hace 2 h', LimitesSlaServicio::semaforo(['Estado' => 'Asignado', 'LimiteResolucion' => '2026-10-05T10:00:00'], $ahora)['texto']);
        $this->assertSame(['texto' => 'Faltan 30 min', 'color' => 'warn'], LimitesSlaServicio::semaforo(['Estado' => 'Asignado', 'LimiteResolucion' => '2026-10-05T12:30:00'], $ahora));
        $this->assertSame('Faltan 3 d', LimitesSlaServicio::semaforo(['Estado' => 'Asignado', 'LimiteResolucion' => '2026-10-08T12:00:00'], $ahora)['texto']);
        $this->assertSame('Resuelto tarde', LimitesSlaServicio::semaforo(['Estado' => 'Cerrado', 'Resuelto' => '2026-10-05T11:00:00', 'LimiteResolucion' => '2026-10-05T10:00:00'], $ahora)['texto']);
    }

    public function test_costo_del_caso_y_del_mantenimiento(): void
    {
        $cc = new CostoCasoServicio(new CalendarioLaboralServicio);
        $caso = ['Creado' => '2026-10-05T08:10:00', 'Asignado' => '2026-10-05T08:20:00', 'Inicio' => '2026-10-05T08:30:00', 'Resuelto' => '2026-10-05T11:10:00', 'Responsable' => 'ana@ejemplo.test'];
        $this->assertSame(['Horas' => 2.67, 'CostoHora' => 45000.0, 'Costo' => 120150.0], $cc->costo($caso, 45000));
        unset($caso['Inicio']);
        $this->assertSame(2.83, $cc->costo($caso, 45000)['Horas'], 'sin Inicio cuenta desde la asignación');
        $this->assertSame(['Horas' => 0.0, 'CostoHora' => 0.0, 'Costo' => 0.0], $cc->costo(['Creado' => '2026-10-05T08:10:00'], 45000));
        $this->assertNull($cc->costo(['Resuelto' => '2026-10-05T11:10:00', 'Responsable' => ''], 45000), 'resuelto sin responsable: no se toca');
        $this->assertSame(['Minutos' => 45, 'CostoHora' => 45000.0, 'Costo' => 33750.0], $cc->costoMantenimiento(0, 45000));
        $this->assertSame(600, $cc->costoMantenimiento(900, 1)['Minutos']);
        $this->assertSame(5, $cc->costoMantenimiento(2, 1)['Minutos']);
    }

    public function test_costo_hora_desde_el_presupuesto_por_nombre(): void
    {
        $this->assertTrue(CostoCasoServicio::mismoNombre('Ana Rojas', 'ANA MARÍA ROJAS PÉREZ'));
        $this->assertFalse(CostoCasoServicio::mismoNombre('Ana', 'Ana Rojas'), 'la lista corta necesita 2 palabras');
        $this->assertFalse(CostoCasoServicio::mismoNombre('Ana Rojas', 'Ana Ruiz'));
        $cc = new CostoCasoServicio(new CalendarioLaboralServicio, ['horas_mes' => 182]);
        $r = $cc->costoHoraDesdePresupuesto(
            [['nombre' => 'Ana Rojas', 'rol' => 'Admin'], ['nombre' => 'Luis Mora', 'rol' => 'Equipo'], ['nombre' => 'Martha Gerente', 'rol' => 'Gerencia']],
            [['nombre' => 'ANA ROJAS', 'costoMensual' => 8190000], ['nombre' => 'Ana Rojas (Siamo)', 'costoMensual' => 910000]]
        );
        $this->assertSame([['nombre' => 'Ana Rojas', 'costoHora' => 50000.0]], $r['actualizados'], '(8.190.000 + 910.000) / 182');
        $this->assertSame(['Luis Mora'], $r['sinCoincidencia']);
    }
}
